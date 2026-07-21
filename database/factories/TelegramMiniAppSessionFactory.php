<?php

namespace Database\Factories;

use App\Models\Store;
use App\Models\TelegramMiniAppSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TelegramMiniAppSession>
 */
class TelegramMiniAppSessionFactory extends Factory
{
    protected $model = TelegramMiniAppSession::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $now = now();

        return [
            'store_id' => Store::factory(),
            'telegram_user_id' => fake()->unique()->numberBetween(1_000_000, 2_000_000_000),
            'telegram_username' => fake()->userName(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'language_code' => 'en',
            'is_premium' => false,
            'auth_date' => $now->timestamp,
            'query_id' => null,
            'opened_at' => $now,
            'expires_at' => $now->copy()->addDay(),
            'last_seen_at' => $now,
        ];
    }
}
