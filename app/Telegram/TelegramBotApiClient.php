<?php

namespace App\Telegram;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Telegram Bot API client. Never logs tokens or raw request URLs containing tokens.
 */
final class TelegramBotApiClient
{
    private const BASE = 'https://api.telegram.org';

    private const TIMEOUT_SECONDS = 10;

    private const RETRIES = 2;

    private const RETRY_SLEEP_MS = 200;

    public function getMe(string $token): TelegramBotIdentity
    {
        try {
            $result = $this->call($token, 'getMe');
        } catch (RuntimeException) {
            throw new RuntimeException('Telegram rejected the bot token.');
        }

        if (! is_array($result) || ! isset($result['id'])) {
            throw new RuntimeException('Telegram rejected the bot token.');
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

    /**
     * @param  array{type: string, text?: string, web_app?: array{url: string}}  $menuButton
     */
    public function setChatMenuButton(string $token, array $menuButton, ?int $chatId = null): void
    {
        $payload = ['menu_button' => $menuButton];
        if ($chatId !== null) {
            $payload['chat_id'] = $chatId;
        }

        $this->call($token, 'setChatMenuButton', $payload);
    }

    /**
     * @param  list<string>|null  $allowedUpdates
     */
    public function setWebhook(
        string $token,
        string $url,
        string $secretToken,
        ?array $allowedUpdates = null,
    ): void {
        $payload = [
            'url' => $url,
            'secret_token' => $secretToken,
            'drop_pending_updates' => false,
        ];

        if ($allowedUpdates !== null) {
            $payload['allowed_updates'] = $allowedUpdates;
        }

        $this->call($token, 'setWebhook', $payload);
    }

    public function deleteWebhook(string $token, bool $dropPendingUpdates = false): void
    {
        $this->call($token, 'deleteWebhook', [
            'drop_pending_updates' => $dropPendingUpdates,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getWebhookInfo(string $token): array
    {
        $result = $this->call($token, 'getWebhookInfo');

        return is_array($result) ? $result : [];
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public function sendMessage(
        string $token,
        int|string $chatId,
        string $text,
        array $extra = [],
    ): void {
        $payload = array_merge([
            'chat_id' => $chatId,
            'text' => $text,
            'disable_web_page_preview' => true,
        ], $extra);

        $this->call($token, 'sendMessage', $payload);
    }

    public function answerCallbackQuery(string $token, string $callbackQueryId, ?string $text = null): void
    {
        $payload = ['callback_query_id' => $callbackQueryId];
        if ($text !== null && $text !== '') {
            $payload['text'] = $text;
        }

        $this->call($token, 'answerCallbackQuery', $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|true|null
     */
    private function call(string $token, string $method, array $payload = []): mixed
    {
        $token = trim($token);
        $this->assertTokenShape($token);

        try {
            $pending = Http::baseUrl(self::BASE)
                ->acceptJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->retry(
                    self::RETRIES,
                    self::RETRY_SLEEP_MS,
                    when: fn ($exception) => $exception instanceof ConnectionException,
                    throw: false,
                );

            /** @var Response $response */
            $response = $payload === []
                ? $pending->get($this->methodPath($token, $method))
                : $pending->asJson()->post($this->methodPath($token, $method), $payload);
        } catch (ConnectionException) {
            throw new RuntimeException('Telegram API is unreachable.');
        } catch (RequestException) {
            throw new RuntimeException('Telegram API request failed.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Telegram API request was rejected.');
        }

        $body = $response->json();
        if (! is_array($body) || ($body['ok'] ?? false) !== true) {
            throw new RuntimeException('Telegram API request was rejected.');
        }

        return $body['result'] ?? null;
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
}
