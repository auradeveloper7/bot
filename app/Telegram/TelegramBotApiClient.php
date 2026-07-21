<?php

namespace App\Telegram;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal Telegram Bot API client (getMe only). No package; no URL logging of tokens.
 */
final class TelegramBotApiClient
{
    private const BASE = 'https://api.telegram.org';

    private const TIMEOUT_SECONDS = 10;

    private const RETRIES = 2;

    private const RETRY_SLEEP_MS = 200;

    public function getMe(string $token): TelegramBotIdentity
    {
        $token = trim($token);
        $this->assertTokenShape($token);

        try {
            $response = Http::baseUrl(self::BASE)
                ->acceptJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->retry(
                    self::RETRIES,
                    self::RETRY_SLEEP_MS,
                    when: fn ($exception) => $exception instanceof ConnectionException,
                    throw: false,
                )
                ->get($this->methodPath($token, 'getMe'));
        } catch (ConnectionException $e) {
            throw new RuntimeException('Telegram API is unreachable.', 0, $this->redactPrevious($e, $token));
        } catch (RequestException $e) {
            throw new RuntimeException('Telegram API request failed.', 0, $this->redactPrevious($e, $token));
        }

        if (! $response->successful()) {
            throw new RuntimeException('Telegram rejected the bot token.');
        }

        $payload = $response->json();
        if (! is_array($payload) || ($payload['ok'] ?? false) !== true) {
            throw new RuntimeException('Telegram rejected the bot token.');
        }

        $result = $payload['result'] ?? null;
        if (! is_array($result) || ! isset($result['id'])) {
            throw new RuntimeException('Telegram returned an unexpected response.');
        }

        $username = isset($result['username']) && is_string($result['username'])
            ? $result['username']
            : '';
        $displayName = isset($result['first_name']) && is_string($result['first_name'])
            ? $result['first_name']
            : $username;

        return new TelegramBotIdentity(
            telegramBotId: (int) $result['id'],
            username: $username,
            displayName: $displayName,
        );
    }

    private function methodPath(string $token, string $method): string
    {
        // Path-only relative to baseUrl — callers must never log this string.
        return '/bot'.$token.'/'.$method;
    }

    private function assertTokenShape(string $token): void
    {
        if ($token === '' || ! preg_match('/^\d+:[A-Za-z0-9_-]+$/', $token)) {
            throw new RuntimeException('Invalid bot token format.');
        }
    }

    private function redactPrevious(\Throwable $e, string $token): ?\Throwable
    {
        // Do not chain originals that may embed the token in the message/URI.
        return null;
    }
}
