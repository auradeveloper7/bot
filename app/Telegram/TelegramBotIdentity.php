<?php

namespace App\Telegram;

/**
 * Identity fields derived from Telegram getMe only.
 */
final readonly class TelegramBotIdentity
{
    public function __construct(
        public int $telegramBotId,
        public string $username,
        public string $displayName,
    ) {}
}
