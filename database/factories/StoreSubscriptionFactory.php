<?php

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreSubscription>
 */
class StoreSubscriptionFactory extends Factory
{
    protected $model = StoreSubscription::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'subscription_plan_id' => SubscriptionPlan::factory(),
            'status' => SubscriptionStatus::Pending,
            'starts_at' => null,
            'ends_at' => null,
            'cancelled_at' => null,
            'suspended_at' => null,
            'activated_by_user_id' => null,
            'meta' => null,
        ];
    }
}
