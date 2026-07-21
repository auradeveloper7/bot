<?php

namespace App\Telegram\MiniApp;

use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\TelegramMiniAppSession;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Trusted Mini App bootstrap: validate initData with the store bot and open a store-scoped session.
 * No public controllers; never stores bot tokens on sessions.
 */
final class TelegramMiniAppSessionService
{
    /** Session lifetime after successful open (aligned with initData max age). */
    public const SESSION_TTL_SECONDS = 86400;

    public function __construct(
        private readonly TelegramWebAppDataValidator $validator,
    ) {}

    public function open(Store $store, string $initData): TelegramMiniAppSession
    {
        $this->assertStoreAllowsMiniApp($store);

        $bot = TelegramBot::query()->where('store_id', $store->id)->first();
        if ($bot === null || $bot->connection_status !== TelegramBotConnectionStatus::Connected) {
            throw new RuntimeException('Store has no connected Telegram bot.');
        }

        if (! $bot->hasStoredToken()) {
            throw new RuntimeException('Store has no connected Telegram bot.');
        }

        $token = $bot->plaintextToken();
        if ($token === null || $token === '') {
            throw new RuntimeException('Store has no connected Telegram bot.');
        }

        $validated = $this->validator->validate($initData, $token);

        return DB::transaction(function () use ($store, $validated): TelegramMiniAppSession {
            Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();

            $session = TelegramMiniAppSession::query()
                ->where('store_id', $store->id)
                ->where('telegram_user_id', $validated->user->id)
                ->lockForUpdate()
                ->first();

            if ($session === null) {
                $session = new TelegramMiniAppSession([
                    'store_id' => $store->id,
                    'telegram_user_id' => $validated->user->id,
                ]);
            }

            $session->telegram_username = $validated->user->username;
            $session->first_name = $validated->user->firstName;
            $session->last_name = $validated->user->lastName;
            $session->language_code = $validated->user->languageCode;
            $session->is_premium = $validated->user->isPremium;
            $session->auth_date = $validated->authDate;
            $session->query_id = $validated->queryId;
            $session->opened_at = now();
            $session->expires_at = now()->addSeconds(self::SESSION_TTL_SECONDS);
            $session->last_seen_at = now();
            $session->save();

            return $session->refresh();
        });
    }

    public function touch(TelegramMiniAppSession $session): TelegramMiniAppSession
    {
        if ($session->isExpired()) {
            throw new RuntimeException('Mini App session has expired.');
        }

        $session->last_seen_at = now();
        $session->save();

        return $session->refresh();
    }

    public function findActive(Store $store, int $telegramUserId): ?TelegramMiniAppSession
    {
        $session = TelegramMiniAppSession::query()
            ->where('store_id', $store->id)
            ->where('telegram_user_id', $telegramUserId)
            ->first();

        if ($session === null || $session->isExpired()) {
            return null;
        }

        return $session;
    }

    private function assertStoreAllowsMiniApp(Store $store): void
    {
        if ($store->status !== StoreStatus::Active) {
            throw new RuntimeException('Store is not available for Mini App.');
        }
    }
}
