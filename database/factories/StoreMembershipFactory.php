<?php

namespace Database\Factories;

use App\Enums\StoreMembershipStatus;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreMembership>
 */
class StoreMembershipFactory extends Factory
{
    protected $model = StoreMembership::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'user_id' => User::factory()->storeAdmin(),
            'status' => StoreMembershipStatus::Active,
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StoreMembershipStatus::Revoked,
        ]);
    }
}
