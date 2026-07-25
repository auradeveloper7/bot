<?php

namespace App\Telegram;

use App\Enums\TelegramBotConnectionStatus;
use App\Jobs\SendTelegramOperationalNotification;
use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\TelegramChatLink;
use App\Models\TelegramNotificationDelivery;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * Trusted enqueue API for Telegram operational deliveries (Phase 9.4).
 * Does not send HTTP itself; never mutates business entities.
 */
final class TelegramOperationalNotifier
{
    private const MAX_MESSAGE_LENGTH = 4096;

    private const MAX_IDEMPOTENCY_KEY_LENGTH = 191;

    public function __construct(
        private readonly TelegramNotificationPreferenceService $preferences,
    ) {}

    /**
     * @return TelegramNotificationDelivery|null Created/existing delivery row (may be skipped or pending)
     */
    public function enqueue(
        Store $store,
        User $recipient,
        string $eventType,
        string $idempotencyKey,
        string $message,
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): ?TelegramNotificationDelivery {
        try {
            return $this->enqueueInternal(
                $store,
                $recipient,
                $eventType,
                $idempotencyKey,
                $message,
                $referenceType,
                $referenceId,
            );
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::warning('telegram.operational_enqueue_failed', [
                'store_id' => $store->id,
                'user_id' => $recipient->id,
                'event_type' => $eventType,
                'error' => $this->safeErrorMessage($e->getMessage()),
            ]);

            return null;
        }
    }

    private function enqueueInternal(
        Store $store,
        User $recipient,
        string $eventType,
        string $idempotencyKey,
        string $message,
        ?string $referenceType,
        ?int $referenceId,
    ): TelegramNotificationDelivery {
        if (! TelegramOperationalEventType::isValid($eventType)) {
            throw new InvalidArgumentException('Invalid Telegram operational event type.');
        }

        $idempotencyKey = trim($idempotencyKey);
        if ($idempotencyKey === '' || strlen($idempotencyKey) > self::MAX_IDEMPOTENCY_KEY_LENGTH) {
            throw new InvalidArgumentException('Invalid Telegram operational idempotency key.');
        }

        $message = trim($message);
        if ($message === '' || mb_strlen($message) > self::MAX_MESSAGE_LENGTH) {
            throw new InvalidArgumentException('Invalid Telegram operational message.');
        }

        if ($referenceType !== null) {
            $referenceType = trim($referenceType);
            if ($referenceType === '' || strlen($referenceType) > 64 || ! preg_match('/^[a-z_]+$/', $referenceType)) {
                throw new InvalidArgumentException('Invalid Telegram operational reference type.');
            }
        }

        $existing = TelegramNotificationDelivery::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();
        if ($existing !== null) {
            return $existing;
        }

        $bot = TelegramBot::query()
            ->where('store_id', $store->id)
            ->first();

        if ($bot === null || $bot->connection_status !== TelegramBotConnectionStatus::Connected || ! $bot->hasStoredToken()) {
            return $this->insertSkipped(
                $idempotencyKey,
                $store,
                $recipient,
                $bot?->id,
                null,
                $eventType,
                $referenceType,
                $referenceId,
                $bot === null ? 'missing_bot' : 'bot_not_connected',
            );
        }

        $link = TelegramChatLink::query()
            ->where('store_id', $store->id)
            ->where('user_id', $recipient->id)
            ->first();

        if ($link === null || (int) $link->store_id !== (int) $store->id || (int) $link->user_id !== (int) $recipient->id) {
            return $this->insertSkipped(
                $idempotencyKey,
                $store,
                $recipient,
                $bot->id,
                null,
                $eventType,
                $referenceType,
                $referenceId,
                'missing_chat_link',
            );
        }

        if (! $this->isPreferenceEnabled($store, $recipient, $eventType)) {
            return $this->insertSkipped(
                $idempotencyKey,
                $store,
                $recipient,
                $bot->id,
                (int) $link->telegram_chat_id,
                $eventType,
                $referenceType,
                $referenceId,
                'preference_disabled',
            );
        }

        $delivery = $this->insertPending(
            $idempotencyKey,
            $store,
            $recipient,
            $bot->id,
            (int) $link->telegram_chat_id,
            $eventType,
            $referenceType,
            $referenceId,
        );

        if ($delivery->status !== 'pending') {
            return $delivery;
        }

        $this->dispatchAfterCommit($delivery->id, $message);

        return $delivery;
    }

    private function isPreferenceEnabled(Store $store, User $recipient, string $eventType): bool
    {
        return $this->preferences->isEnabled($store, $recipient, $eventType);
    }

    private function insertSkipped(
        string $idempotencyKey,
        Store $store,
        User $recipient,
        ?int $telegramBotId,
        ?int $chatId,
        string $eventType,
        ?string $referenceType,
        ?int $referenceId,
        string $reason,
    ): TelegramNotificationDelivery {
        return $this->insertDelivery([
            'idempotency_key' => $idempotencyKey,
            'store_id' => $store->id,
            'user_id' => $recipient->id,
            'telegram_bot_id' => $telegramBotId,
            'telegram_chat_id' => $chatId,
            'event_type' => $eventType,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'status' => 'skipped',
            'attempts' => 0,
            'last_error' => $reason,
            'sent_at' => null,
        ]);
    }

    private function insertPending(
        string $idempotencyKey,
        Store $store,
        User $recipient,
        int $telegramBotId,
        int $chatId,
        string $eventType,
        ?string $referenceType,
        ?int $referenceId,
    ): TelegramNotificationDelivery {
        return $this->insertDelivery([
            'idempotency_key' => $idempotencyKey,
            'store_id' => $store->id,
            'user_id' => $recipient->id,
            'telegram_bot_id' => $telegramBotId,
            'telegram_chat_id' => $chatId,
            'event_type' => $eventType,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'status' => 'pending',
            'attempts' => 0,
            'last_error' => null,
            'sent_at' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function insertDelivery(array $attributes): TelegramNotificationDelivery
    {
        try {
            return TelegramNotificationDelivery::query()->create($attributes);
        } catch (QueryException $e) {
            if (! $this->isUniqueViolation($e)) {
                throw $e;
            }

            $existing = TelegramNotificationDelivery::query()
                ->where('idempotency_key', $attributes['idempotency_key'])
                ->first();

            if ($existing === null) {
                throw $e;
            }

            return $existing;
        }
    }

    private function dispatchAfterCommit(int $deliveryId, string $message): void
    {
        $dispatch = static function () use ($deliveryId, $message): void {
            try {
                SendTelegramOperationalNotification::dispatch($deliveryId, $message);
            } catch (Throwable $e) {
                Log::warning('telegram.operational_job_dispatch_failed', [
                    'delivery_id' => $deliveryId,
                    'error' => self::sanitizeErrorStatic($e->getMessage()),
                ]);
            }
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($dispatch);
        } else {
            $dispatch();
        }
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? '';
        $message = $e->getMessage();

        return $sqlState === '23000'
            || str_contains($message, 'UNIQUE constraint failed')
            || str_contains($message, 'Duplicate entry');
    }

    private function safeErrorMessage(string $message): string
    {
        return self::sanitizeErrorStatic($message);
    }

    public static function sanitizeErrorStatic(string $message): string
    {
        $clean = preg_replace('/\d+:[A-Za-z0-9_-]+/', '[redacted]', $message) ?? 'error';
        $clean = preg_replace('#https?://api\.telegram\.org/bot[^\s]+#i', '[redacted-url]', $clean) ?? $clean;
        $clean = trim($clean);

        return mb_substr($clean !== '' ? $clean : 'error', 0, 500);
    }
}
