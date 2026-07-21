<?php

namespace App\Telegram\MiniApp;

use RuntimeException;

/**
 * Validates Telegram Mini App WebApp initData (HMAC-SHA256).
 *
 * @see https://core.telegram.org/bots/webapps#validating-data-received-via-the-mini-app
 */
final class TelegramWebAppDataValidator
{
    /** Default max age for auth_date (24 hours). */
    public const DEFAULT_MAX_AGE_SECONDS = 86400;

    public function __construct(
        private readonly int $maxAgeSeconds = self::DEFAULT_MAX_AGE_SECONDS,
    ) {}

    public function validate(string $initData, string $botToken): ValidatedWebAppData
    {
        if ($botToken === '') {
            throw new RuntimeException('Bot token is required for WebApp validation.');
        }

        $fields = $this->parseInitData($initData);
        $hash = $fields['hash'] ?? null;
        if (! is_string($hash) || $hash === '') {
            throw new RuntimeException('WebApp initData is missing hash.');
        }

        unset($fields['hash']);

        $dataCheckString = $this->buildDataCheckString($fields);
        $secretKey = hash_hmac('sha256', $botToken, 'WebAppData', true);
        $calculated = bin2hex(hash_hmac('sha256', $dataCheckString, $secretKey, true));

        if (! hash_equals($calculated, $hash)) {
            throw new RuntimeException('WebApp initData signature is invalid.');
        }

        $authDate = isset($fields['auth_date']) ? (int) $fields['auth_date'] : 0;
        if ($authDate <= 0) {
            throw new RuntimeException('WebApp initData is missing auth_date.');
        }

        if ($this->maxAgeSeconds > 0 && (time() - $authDate) > $this->maxAgeSeconds) {
            throw new RuntimeException('WebApp initData has expired.');
        }

        $user = $this->parseUser($fields['user'] ?? null);

        return new ValidatedWebAppData(
            user: $user,
            authDate: $authDate,
            queryId: isset($fields['query_id']) && is_string($fields['query_id'])
                ? $fields['query_id']
                : null,
        );
    }

    /**
     * @return array<string, string>
     */
    private function parseInitData(string $initData): array
    {
        if (trim($initData) === '') {
            throw new RuntimeException('WebApp initData is empty.');
        }

        $fields = [];
        parse_str($initData, $fields);

        if ($fields === []) {
            throw new RuntimeException('WebApp initData could not be parsed.');
        }

        $normalized = [];
        foreach ($fields as $key => $value) {
            if (! is_string($key) || $key === '') {
                continue;
            }
            if (is_array($value)) {
                throw new RuntimeException('WebApp initData contains invalid fields.');
            }
            $normalized[$key] = (string) $value;
        }

        return $normalized;
    }

    /**
     * @param  array<string, string>  $fields
     */
    private function buildDataCheckString(array $fields): string
    {
        ksort($fields);
        $lines = [];
        foreach ($fields as $key => $value) {
            $lines[] = $key.'='.$value;
        }

        return implode("\n", $lines);
    }

    private function parseUser(mixed $raw): TelegramWebAppUser
    {
        if (! is_string($raw) || $raw === '') {
            throw new RuntimeException('WebApp initData is missing user.');
        }

        try {
            /** @var mixed $decoded */
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new RuntimeException('WebApp initData user payload is invalid.');
        }

        if (! is_array($decoded) || ! isset($decoded['id'])) {
            throw new RuntimeException('WebApp initData user payload is invalid.');
        }

        return new TelegramWebAppUser(
            id: (int) $decoded['id'],
            username: isset($decoded['username']) && is_string($decoded['username'])
                ? $decoded['username']
                : null,
            firstName: isset($decoded['first_name']) && is_string($decoded['first_name'])
                ? $decoded['first_name']
                : null,
            lastName: isset($decoded['last_name']) && is_string($decoded['last_name'])
                ? $decoded['last_name']
                : null,
            languageCode: isset($decoded['language_code']) && is_string($decoded['language_code'])
                ? $decoded['language_code']
                : null,
            isPremium: isset($decoded['is_premium']) ? (bool) $decoded['is_premium'] : null,
        );
    }
}
