<?php

namespace App\Telegram\MiniApp;

/**
 * Result of successful WebApp initData validation (no bot token).
 */
final readonly class ValidatedWebAppData
{
    public function __construct(
        public TelegramWebAppUser $user,
        public int $authDate,
        public ?string $queryId,
    ) {}
}
