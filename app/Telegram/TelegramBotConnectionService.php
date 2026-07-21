<?php

namespace App\Telegram;

use App\Enums\TelegramBotConnectionStatus;
use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/**
 * Trusted Telegram bot connection lifecycle. No public controllers.
 */
final class TelegramBotConnectionService
{
    public function __construct(
        private readonly TelegramBotApiClient $client,
    ) {}

    /**
     * Validate via getMe, then atomically connect/replace. Failed tokens are never persisted.
     */
    public function connect(User $actor, Store $store, string $token): TelegramBot
    {
        $this->authorizeManage($actor, $store);

        $identity = $this->client->getMe($token);

        try {
            return DB::transaction(function () use ($store, $token, $identity): TelegramBot {
                Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();

                $this->assertBotIdentityAvailable($identity->telegramBotId, $store->id);

                $bot = TelegramBot::query()
                    ->where('store_id', $store->id)
                    ->lockForUpdate()
                    ->first();

                if ($bot === null) {
                    $bot = new TelegramBot(['store_id' => $store->id]);
                }

                $bot->setRawToken($token);
                $bot->telegram_bot_id = $identity->telegramBotId;
                $bot->username = $identity->username;
                $bot->display_name = $identity->displayName;
                $bot->connection_status = TelegramBotConnectionStatus::Connected;
                $bot->verified_at = now();
                $bot->last_checked_at = now();
                $bot->save();

                return $bot->refresh();
            });
        } catch (QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                throw new RuntimeException('This Telegram bot is already connected to another store.');
            }

            throw $e;
        }
    }

    public function revalidate(User $actor, Store $store): TelegramBot
    {
        $this->authorizeManage($actor, $store);

        $bot = TelegramBot::query()->where('store_id', $store->id)->first();
        if ($bot === null || ! $bot->hasStoredToken()) {
            throw new RuntimeException('No Telegram bot connection found for this store.');
        }

        $token = $bot->plaintextToken();
        if ($token === null || $token === '') {
            throw new RuntimeException('No Telegram bot connection found for this store.');
        }

        try {
            $identity = $this->client->getMe($token);
        } catch (RuntimeException $e) {
            $bot->connection_status = TelegramBotConnectionStatus::Invalid;
            $bot->last_checked_at = now();
            $bot->save();

            throw $e;
        }

        return DB::transaction(function () use ($store, $bot, $identity): TelegramBot {
            $locked = TelegramBot::query()
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertBotIdentityAvailable($identity->telegramBotId, $store->id);

            $locked->telegram_bot_id = $identity->telegramBotId;
            $locked->username = $identity->username;
            $locked->display_name = $identity->displayName;
            $locked->connection_status = TelegramBotConnectionStatus::Connected;
            $locked->verified_at = now();
            $locked->last_checked_at = now();
            $locked->save();

            return $locked->refresh();
        });
    }

    public function disconnect(User $actor, Store $store): TelegramBot
    {
        $this->authorizeManage($actor, $store);

        return DB::transaction(function () use ($store): TelegramBot {
            $bot = TelegramBot::query()
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->first();

            if ($bot === null) {
                throw new RuntimeException('No Telegram bot connection found for this store.');
            }

            $bot->setRawToken(null);
            $bot->telegram_bot_id = null;
            $bot->connection_status = TelegramBotConnectionStatus::Disconnected;
            $bot->verified_at = null;
            $bot->last_checked_at = now();
            $bot->save();

            return $bot->refresh();
        });
    }

    /**
     * Safe status for store_owner / store_admin / platform admin.
     *
     * @return array<string, mixed>|null
     */
    public function safeStatusFor(User $actor, Store $store): ?array
    {
        if (! Gate::forUser($actor)->allows('viewBotStatus', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $bot = TelegramBot::query()->where('store_id', $store->id)->first();

        return $bot?->safeStatus();
    }

    private function authorizeManage(User $actor, Store $store): void
    {
        if (! Gate::forUser($actor)->allows('manageBot', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    private function assertBotIdentityAvailable(int $telegramBotId, int $storeId): void
    {
        $taken = TelegramBot::query()
            ->where('telegram_bot_id', $telegramBotId)
            ->where('store_id', '!=', $storeId)
            ->exists();

        if ($taken) {
            throw new RuntimeException('This Telegram bot is already connected to another store.');
        }
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? '';
        $driverCode = (string) ($e->errorInfo[1] ?? '');

        return $sqlState === '23000'
            || $driverCode === '1062'
            || str_contains(strtolower($e->getMessage()), 'unique');
    }
}
