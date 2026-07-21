<?php

namespace Database\Factories;

use App\Enums\ReferralRewardSide;
use App\Enums\ReferralRewardTarget;
use App\Models\Referral;
use App\Models\ReferralReward;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReferralReward>
 */
class ReferralRewardFactory extends Factory
{
    protected $model = ReferralReward::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'referral_id' => Referral::factory(),
            'beneficiary_user_id' => User::factory()->customer(),
            'side' => ReferralRewardSide::Referrer,
            'target' => ReferralRewardTarget::FeatureEntitlement,
            'target_key' => 'digital_delivery',
            'duration_days' => null,
            'store_entitlement_id' => null,
            'customer_reward_id' => null,
            'status' => 'pending',
            'granted_at' => null,
            'meta' => null,
        ];
    }
}
