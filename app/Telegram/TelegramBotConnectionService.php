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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Trusted Telegram bot connection lifecycle + Mini App menu/webhook sync.
 */
final class TelegramBotConnectionService
{
    public const MENU_BUTTON_TEXT = 'باز کردن فروشگاه';

    public function __construct(
        private readonly TelegramBotApiClient $client,
        private readonly TelegramMiniAppUrlBuilder $miniAppUrls,
    ) {}

    /**
     * Validate via getMe, then atomically connect/replace. Failed tokens are never persisted.
     */
    public function connect(User $actor, Store $store, string $token): TelegramBot
    {
        $this->authorizeManage($actor, $store);

        $identity = $this->client->getMe($token);

        try {
            $bot = DB::transaction(function () use ($store, $token, $identity): TelegramBot {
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
                $this->ensureWebhookCredentials($bot);
                $bot->save();

                return $bot->refresh();
            });
        } catch (QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                throw new RuntimeException('This Telegram bot is already connected to another store.');
            }

            throw $e;
        }

        $this->syncIntegrations($bot->fresh(), $store->fresh());

        return $bot->fresh();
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

        $bot = DB::transaction(function () use ($store, $identity): TelegramBot {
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
            $this->ensureWebhookCredentials($locked);
            $locked->save();

            return $locked->refresh();
        });

        $this->syncIntegrations($bot->fresh(), $store->fresh());

        return $bot->fresh();
    }

    public function disconnect(User $actor, Store $store): TelegramBot
    {
        $this->authorizeManage($actor, $store);

        $bot = TelegramBot::query()->where('store_id', $store->id)->first();
        if ($bot === null) {
            throw new RuntimeException('No Telegram bot connection found for this store.');
        }

        $token = $bot->plaintextToken();
        if (is_string($token) && $token !== '') {
            try {
                $this->client->deleteWebhook($token, false);
            } catch (Throwable) {
                Log::warning('telegram.webhook_delete_failed', [
                    'store_id' => $store->id,
                ]);
            }
        }

        return DB::transaction(function () use ($store): TelegramBot {
            $locked = TelegramBot::query()
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                throw new RuntimeException('No Telegram bot connection found for this store.');
            }

            $locked->setRawToken(null);
            $locked->setWebhookSecret(null);
            $locked->webhook_public_id = null;
            $locked->telegram_bot_id = null;
            $locked->connection_status = TelegramBotConnectionStatus::Disconnected;
            $locked->verified_at = null;
            $locked->webhook_synced_at = null;
            $locked->menu_button_synced_at = null;
            $locked->last_checked_at = now();
            $locked->save();

            return $locked->refresh();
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
        if ($bot === null) {
            return null;
        }

        $status = $bot->safeStatus();
        $status['mini_app_url'] = $this->miniAppUrls->forStore($store);
        $status['can_manage'] = Gate::forUser($actor)->allows('manageBot', $store);

        return $status;
    }

    public function miniAppUrlForStore(Store $store): string
    {
        return $this->miniAppUrls->forStore($store);
    }

    public function syncIntegrations(TelegramBot $bot, Store $store): void
    {
        if ($bot->connection_status !== TelegramBotConnectionStatus::Connected || ! $bot->hasStoredToken()) {
            return;
        }

        $token = $bot->plaintextToken();
        if ($token === null || $token === '') {
            return;
        }

        $this->ensureWebhookCredentials($bot);
        if ($bot->isDirty()) {
            $bot->save();
        }

        $miniAppUrl = $this->miniAppUrls->forStore($store);
        $secret = $bot->plaintextWebhookSecret();
        $publicId = $bot->webhook_public_id;

        if (! is_string($secret) || $secret === '' || ! is_string($publicId) || $publicId === '') {
            return;
        }

        $webhookUrl = route('telegram.webhook', ['webhookPublicId' => $publicId], absolute: true);
        if (! app()->environment('local', 'testing') && str_starts_with($webhookUrl, 'http://')) {
            $webhookUrl = 'https://'.substr($webhookUrl, strlen('http://'));
        }

        try {
            $this->client->setWebhook($token, $webhookUrl, $secret, ['message']);
            $bot->webhook_synced_at = now();
        } catch (Throwable) {
            Log::warning('telegram.webhook_sync_failed', ['store_id' => $store->id]);
            $bot->webhook_synced_at = null;
        }

        try {
            $this->client->setChatMenuButton($token, [
                'type' => 'web_app',
                'text' => self::MENU_BUTTON_TEXT,
                'web_app' => ['url' => $miniAppUrl],
            ]);
            $bot->menu_button_synced_at = now();
        } catch (Throwable) {
            Log::warning('telegram.menu_button_sync_failed', ['store_id' => $store->id]);
            $bot->menu_button_synced_at = null;
        }

        $bot->save();
    }

    private function ensureWebhookCredentials(TelegramBot $bot): void
    {
        if (! is_string($bot->webhook_public_id) || $bot->webhook_public_id === '') {
            $bot->webhook_public_id = (string) Str::uuid();
        }

        if (! $bot->hasWebhookSecret()) {
            $bot->setWebhookSecret($this->generateWebhookSecret());
        }
    }

    private function generateWebhookSecret(): string
    {
        // Telegram secret_token: 1–256 chars of A-Za-z0-9_-
        return Str::random(48);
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
