<?php

namespace Database\Factories;

use App\Enums\TelegramBotConnectionStatus;
use App\Models\Store;
use App\Models\TelegramBot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TelegramBot>
 */
class TelegramBotFactory extends Factory
{
    protected $model = TelegramBot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'bot_token' => '123456789:AAFakeTokenForFactoryOnly'.fake()->unique()->numerify('########'),
            'telegram_bot_id' => fake()->unique()->numberBetween(1_000_000, 2_000_000_000),
            'username' => fake()->unique()->userName().'_bot',
            'display_name' => fake()->company(),
            'connection_status' => TelegramBotConnectionStatus::Connected,
            'verified_at' => now(),
            'last_checked_at' => now(),
        ];
    }
}
