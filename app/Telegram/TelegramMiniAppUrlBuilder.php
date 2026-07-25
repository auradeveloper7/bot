<?php

namespace App\Telegram;

use App\Models\Store;
use Illuminate\Support\Facades\URL;

/**
 * Builds the absolute Mini App boot URL for a store (server-side only).
 */
final class TelegramMiniAppUrlBuilder
{
    public function forStore(Store $store): string
    {
        $slug = is_string($store->slug) ? trim($store->slug) : '';
        if ($slug === '') {
            throw new \RuntimeException('Store slug is required for Mini App URL.');
        }

        $url = URL::route('miniapp.boot', ['store' => $slug], absolute: true);

        if (! app()->environment('local', 'testing') && str_starts_with($url, 'http://')) {
            $url = 'https://'.substr($url, strlen('http://'));
        }

        return $url;
    }
}
