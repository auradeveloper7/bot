<?php

namespace App\Telegram\MiniApp;

/**
 * Telegram user payload extracted from validated WebApp initData.
 */
final readonly class TelegramWebAppUser
{
    public function __construct(
        public int $id,
        public ?string $username,
        public ?string $firstName,
        public ?string $lastName,
        public ?string $languageCode,
        public ?bool $isPremium,
    ) {}
}
