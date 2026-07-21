<?php

namespace Database\Factories;

use App\Enums\EntitlementStatus;
use App\Enums\EntitlementType;
use App\Models\Store;
use App\Models\StoreEntitlement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreEntitlement>
 */
class StoreEntitlementFactory extends Factory
{
    protected $model = StoreEntitlement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'feature_id' => null,
            'entitlement_key' => 'demo.capability',
            'rule_key' => null,
            'type' => EntitlementType::Free,
            'status' => EntitlementStatus::Active,
            'starts_at' => now()->subMinute(),
            'ends_at' => null,
            'source' => 'factory',
            'granted_by_user_id' => null,
            'meta' => null,
        ];
    }
}
