<?php

namespace App\Telegram;

use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * One-time Owner Telegram notify-link codes (Phase 9.2). No outbound notification delivery.
 */
final class OwnerTelegramNotifyLinkService
{
    public const TTL_SECONDS = 600;

    private const CODE_BYTES = 16;

    private const CACHE_PREFIX = 'telegram:owner_notify_link:';

    /**
     * @return array{start_payload: string, deep_link: string, expires_in: int}
     */
    public function issueForOwner(User $actor, Store $store, string $botUsername): array
    {
        if ((int) $store->owner_user_id !== (int) $actor->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $username = ltrim(trim($botUsername), '@');
        if ($username === '' || ! preg_match('/^[A-Za-z0-9_]{5,32}$/', $username)) {
            throw new RuntimeException('Bot username is required to create a notify link.');
        }

        $code = bin2hex(random_bytes(self::CODE_BYTES));
        $startPayload = 'notify_'.$code;

        Cache::put($this->cacheKey($code), [
            'store_id' => (int) $store->id,
            'user_id' => (int) $actor->id,
        ], self::TTL_SECONDS);

        return [
            'start_payload' => $startPayload,
            'deep_link' => 'https://t.me/'.$username.'?start='.$startPayload,
            'expires_in' => self::TTL_SECONDS,
        ];
    }

    /**
     * Atomically consume a one-time code. Returns null when missing, expired, or invalid shape.
     *
     * @return array{store_id: int, user_id: int}|null
     */
    public function consume(string $code): ?array
    {
        if (! preg_match('/^[a-f0-9]{32}$/', $code)) {
            return null;
        }

        $payload = Cache::pull($this->cacheKey($code));
        if (! is_array($payload)) {
            return null;
        }

        $storeId = isset($payload['store_id']) ? (int) $payload['store_id'] : 0;
        $userId = isset($payload['user_id']) ? (int) $payload['user_id'] : 0;
        if ($storeId <= 0 || $userId <= 0) {
            return null;
        }

        return [
            'store_id' => $storeId,
            'user_id' => $userId,
        ];
    }

    public function cacheKey(string $code): string
    {
        return self::CACHE_PREFIX.$code;
    }
}
