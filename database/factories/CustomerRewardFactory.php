<?php

namespace Database\Factories;

use App\Enums\CustomerRewardStatus;
use App\Enums\CustomerRewardType;
use App\Models\CustomerReward;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerReward>
 */
class CustomerRewardFactory extends Factory
{
    protected $model = CustomerReward::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'user_id' => User::factory()->customer(),
            'reward_key' => 'order_notes',
            'reward_type' => CustomerRewardType::FeatureAccess,
            'status' => CustomerRewardStatus::Active,
            'starts_at' => now(),
            'ends_at' => null,
            'metadata' => null,
            'source_type' => 'manual',
            'source_id' => fake()->unique()->numberBetween(1, 2_000_000_000),
        ];
    }
}
