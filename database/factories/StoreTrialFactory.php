<?php

namespace Database\Factories;

use App\Enums\TrialStatus;
use App\Models\Store;
use App\Models\StoreTrial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreTrial>
 */
class StoreTrialFactory extends Factory
{
    protected $model = StoreTrial::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'subscription_plan_id' => null,
            'status' => TrialStatus::Active,
            'starts_at' => now(),
            'ends_at' => now()->addDays(14),
            'cancelled_at' => null,
            'started_by_user_id' => null,
            'meta' => null,
        ];
    }
}
