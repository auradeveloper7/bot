<?php

namespace Database\Factories;

use App\Enums\BillingPeriod;
use App\Enums\PlanStatus;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SubscriptionPlan>
 */
class SubscriptionPlanFactory extends Factory
{
    protected $model = SubscriptionPlan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'description' => fake()->sentence(),
            'billing_period' => BillingPeriod::Monthly,
            'price_minor' => 100000,
            'currency' => 'IRR',
            'trial_days' => 0,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => [],
                'rule_keys' => [],
            ],
            'status' => PlanStatus::Draft,
            'sort_order' => 0,
        ];
    }
}
