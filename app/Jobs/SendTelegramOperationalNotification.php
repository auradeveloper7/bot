<?php

namespace App\Jobs;

use App\Enums\TelegramBotConnectionStatus;
use App\Models\TelegramBot;
use App\Models\TelegramChatLink;
use App\Models\TelegramNotificationDelivery;
use App\Telegram\TelegramBotApiClient;
use App\Telegram\TelegramOperationalNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Queue worker for a single Telegram operational delivery (Phase 9.4).
 */
class SendTelegramOperationalNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 30, 60, 120, 300];

    public function __construct(
        public int $deliveryId,
        public string $message,
    ) {
        $this->afterCommit = true;
    }

    public function handle(TelegramBotApiClient $client): void
    {
        $lock = Cache::lock('telegram:delivery:'.$this->deliveryId, 60);
        if (! $lock->get()) {
            return;
        }

        try {
            $context = $this->claimDelivery();
            if ($context === null) {
                return;
            }

            try {
                $client->sendMessage($context['token'], $context['chat_id'], $this->message);
            } catch (Throwable $e) {
                $safe = TelegramOperationalNotifier::sanitizeErrorStatic($e->getMessage());
                Log::warning('telegram.operational_send_failed', [
                    'delivery_id' => $this->deliveryId,
                    'store_id' => $context['store_id'],
                    'error' => $safe,
                ]);

                throw $e;
            }

            $this->markSent();
        } finally {
            $lock->release();
        }
    }

    /**
     * @return array{token: string, chat_id: int, store_id: int}|null
     */
    private function claimDelivery(): ?array
    {
        return DB::transaction(function (): ?array {
            $delivery = TelegramNotificationDelivery::query()
                ->whereKey($this->deliveryId)
                ->lockForUpdate()
                ->first();

            if ($delivery === null) {
                return null;
            }

            if (in_array($delivery->status, ['sent', 'skipped', 'failed'], true)) {
                return null;
            }

            if (! in_array($delivery->status, ['pending', 'sending'], true)) {
                return null;
            }

            $storeId = (int) $delivery->store_id;
            $userId = (int) $delivery->user_id;
            $botId = $delivery->telegram_bot_id !== null ? (int) $delivery->telegram_bot_id : 0;
            $expectedChatId = $delivery->telegram_chat_id !== null ? (int) $delivery->telegram_chat_id : 0;

            $bot = $botId > 0
                ? TelegramBot::query()->whereKey($botId)->lockForUpdate()->first()
                : null;

            if (
                $bot === null
                || (int) $bot->store_id !== $storeId
                || $bot->connection_status !== TelegramBotConnectionStatus::Connected
                || ! $bot->hasStoredToken()
            ) {
                $delivery->status = 'skipped';
                $delivery->last_error = 'bot_not_available';
                $delivery->save();

                return null;
            }

            $link = TelegramChatLink::query()
                ->where('store_id', $storeId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (
                $link === null
                || (int) $link->store_id !== $storeId
                || (int) $link->user_id !== $userId
                || (int) $link->telegram_chat_id !== $expectedChatId
            ) {
                $delivery->status = 'skipped';
                $delivery->last_error = 'chat_link_not_available';
                $delivery->save();

                return null;
            }

            $token = $bot->plaintextToken();
            if (! is_string($token) || $token === '') {
                $delivery->status = 'skipped';
                $delivery->last_error = 'bot_not_available';
                $delivery->save();

                return null;
            }

            $delivery->status = 'sending';
            $delivery->attempts = (int) $delivery->attempts + 1;
            $delivery->save();

            return [
                'token' => $token,
                'chat_id' => (int) $link->telegram_chat_id,
                'store_id' => $storeId,
            ];
        });
    }

    private function markSent(): void
    {
        DB::transaction(function (): void {
            $delivery = TelegramNotificationDelivery::query()
                ->whereKey($this->deliveryId)
                ->lockForUpdate()
                ->first();

            if ($delivery === null || $delivery->status === 'sent') {
                return;
            }

            $delivery->status = 'sent';
            $delivery->last_error = null;
            $delivery->sent_at = now();
            $delivery->save();
        });
    }

    public function failed(?Throwable $exception): void
    {
        $safe = TelegramOperationalNotifier::sanitizeErrorStatic(
            $exception?->getMessage() ?? 'send_failed',
        );

        try {
            DB::transaction(function () use ($safe): void {
                $delivery = TelegramNotificationDelivery::query()
                    ->whereKey($this->deliveryId)
                    ->lockForUpdate()
                    ->first();

                if ($delivery === null || in_array($delivery->status, ['sent', 'skipped'], true)) {
                    return;
                }

                $delivery->status = 'failed';
                $delivery->last_error = $safe;
                $delivery->save();
            });
        } catch (Throwable $e) {
            Log::warning('telegram.operational_mark_failed_error', [
                'delivery_id' => $this->deliveryId,
                'error' => TelegramOperationalNotifier::sanitizeErrorStatic($e->getMessage()),
            ]);
        }
    }
}
