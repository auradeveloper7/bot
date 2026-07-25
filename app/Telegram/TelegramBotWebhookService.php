<?php

namespace App\Telegram;

use App\Enums\TelegramBotConnectionStatus;
use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\TelegramChatLink;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Processes inbound Telegram webhook updates for a connected store bot.
 * Does not create Mini App sessions or customer identities.
 */
final class TelegramBotWebhookService
{
    private const UPDATE_CACHE_TTL_SECONDS = 172800; // 48h

    private const ALLOWED_START_PAYLOADS = ['', 'shop'];

    public function __construct(
        private readonly TelegramBotApiClient $client,
        private readonly TelegramMiniAppUrlBuilder $miniAppUrls,
        private readonly OwnerTelegramNotifyLinkService $ownerNotifyLinks,
    ) {}

    /**
     * @param  array<string, mixed>  $update
     */
    public function handle(TelegramBot $bot, Store $store, array $update): void
    {
        if ($bot->connection_status !== TelegramBotConnectionStatus::Connected || ! $bot->hasStoredToken()) {
            return;
        }

        $updateId = isset($update['update_id']) ? (int) $update['update_id'] : 0;
        if ($updateId <= 0) {
            return;
        }

        $cacheKey = 'telegram:update:'.$bot->id.':'.$updateId;
        if (! Cache::add($cacheKey, 1, self::UPDATE_CACHE_TTL_SECONDS)) {
            return;
        }

        $message = $update['message'] ?? null;
        if (! is_array($message)) {
            return;
        }

        $text = isset($message['text']) && is_string($message['text'])
            ? trim($message['text'])
            : '';

        if ($text === '' || ! str_starts_with($text, '/start')) {
            return;
        }

        $chat = $message['chat'] ?? null;
        if (! is_array($chat) || ! isset($chat['id'])) {
            return;
        }

        $chatId = $chat['id'];
        $from = $message['from'] ?? null;
        $telegramUserId = is_array($from) && isset($from['id']) ? (int) $from['id'] : null;

        $payload = $this->parseStartPayload($text);
        if (str_starts_with($payload, 'notify_')) {
            $this->handleOwnerNotifyLink($bot, $store, $payload, $chatId, $telegramUserId);

            return;
        }

        if (! in_array($payload, self::ALLOWED_START_PAYLOADS, true)) {
            $payload = '';
        }

        $this->captureCustomerChatLink($store, $chatId, $telegramUserId);
        $this->sendStartReply($bot, $store, $chatId);
    }

    /**
     * Link known Mini App customer (users.telegram_user_id) to this store bot chat on /start.
     * Never throws; unknown users leave the normal start reply untouched.
     */
    private function captureCustomerChatLink(Store $store, int|string $chatId, ?int $telegramUserId): void
    {
        if ($telegramUserId === null || $telegramUserId <= 0) {
            return;
        }

        $user = User::query()
            ->where('telegram_user_id', $telegramUserId)
            ->first();

        if ($user === null) {
            return;
        }

        $userId = (int) $user->id;

        TelegramChatLink::query()
            ->where('store_id', $store->id)
            ->where('telegram_chat_id', (int) $chatId)
            ->where('user_id', '!=', $userId)
            ->delete();

        TelegramChatLink::query()->updateOrCreate(
            [
                'store_id' => (int) $store->id,
                'user_id' => $userId,
            ],
            [
                'telegram_chat_id' => (int) $chatId,
                'telegram_user_id' => $telegramUserId,
                'linked_at' => now(),
            ],
        );
    }

    private function handleOwnerNotifyLink(
        TelegramBot $bot,
        Store $store,
        string $payload,
        int|string $chatId,
        ?int $telegramUserId,
    ): void {
        $code = substr($payload, strlen('notify_'));
        $resolved = $this->ownerNotifyLinks->consume($code);

        if ($resolved === null) {
            Log::info('telegram.owner_notify_link_rejected', [
                'store_id' => $store->id,
                'reason' => 'invalid_or_expired',
            ]);
            $this->sendPlainReply($bot, $chatId, 'لینک اتصال نامعتبر یا منقضی است.');

            return;
        }

        if ((int) $resolved['store_id'] !== (int) $store->id) {
            Log::warning('telegram.owner_notify_link_rejected', [
                'store_id' => $store->id,
                'reason' => 'tenant_mismatch',
            ]);
            $this->sendPlainReply($bot, $chatId, 'لینک اتصال نامعتبر یا منقضی است.');

            return;
        }

        if ((int) $resolved['user_id'] !== (int) $store->owner_user_id) {
            Log::warning('telegram.owner_notify_link_rejected', [
                'store_id' => $store->id,
                'reason' => 'owner_mismatch',
            ]);
            $this->sendPlainReply($bot, $chatId, 'لینک اتصال نامعتبر یا منقضی است.');

            return;
        }

        $ownerId = (int) $resolved['user_id'];

        TelegramChatLink::query()
            ->where('store_id', $store->id)
            ->where('telegram_chat_id', (int) $chatId)
            ->where('user_id', '!=', $ownerId)
            ->delete();

        TelegramChatLink::query()->updateOrCreate(
            [
                'store_id' => $store->id,
                'user_id' => $ownerId,
            ],
            [
                'telegram_chat_id' => (int) $chatId,
                'telegram_user_id' => $telegramUserId,
                'linked_at' => now(),
            ],
        );

        $this->sendPlainReply($bot, $chatId, 'اتصال اعلان‌های فروشگاه برقرار شد.');
    }

    private function sendPlainReply(TelegramBot $bot, int|string $chatId, string $text): void
    {
        $token = $bot->plaintextToken();
        if ($token === null || $token === '') {
            return;
        }

        try {
            $this->client->sendMessage($token, $chatId, $text);
        } catch (Throwable) {
            Log::warning('telegram.owner_notify_reply_failed', [
                'store_id' => $bot->store_id,
            ]);
        }
    }

    private function parseStartPayload(string $text): string
    {
        $parts = preg_split('/\s+/', $text, 2);
        if (! is_array($parts) || count($parts) < 2) {
            return '';
        }

        $raw = trim((string) $parts[1]);
        if ($raw === '' || strlen($raw) > 64 || ! preg_match('/^[A-Za-z0-9_-]+$/', $raw)) {
            return '__invalid__';
        }

        return strtolower($raw);
    }

    private function sendStartReply(TelegramBot $bot, Store $store, int|string $chatId): void
    {
        $token = $bot->plaintextToken();
        if ($token === null || $token === '') {
            return;
        }

        try {
            $url = $this->miniAppUrls->forStore($store);
            $storeName = $this->plainText($store->name !== '' ? $store->name : 'فروشگاه');
            $text = "به {$storeName} خوش آمدید.\nبرای مشاهده محصولات، دکمه زیر را بزنید.";

            $this->client->sendMessage($token, $chatId, $text, [
                'reply_markup' => [
                    'inline_keyboard' => [[
                        [
                            'text' => 'باز کردن فروشگاه',
                            'web_app' => ['url' => $url],
                        ],
                    ]],
                ],
            ]);
        } catch (Throwable) {
            Log::warning('telegram.start_reply_failed', [
                'store_id' => $store->id,
            ]);
        }
    }

    private function plainText(string $value): string
    {
        return str_replace(["\r", "\n"], ' ', trim($value));
    }
}
