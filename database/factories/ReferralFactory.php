<?php

namespace Database\Factories;

use App\Enums\ReferralStatus;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Referral>
 */
class ReferralFactory extends Factory
{
    protected $model = Referral::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $store = Store::factory();

        return [
            'store_id' => $store,
            'referral_code_id' => ReferralCode::factory(),
            'referrer_user_id' => User::factory()->customer(),
            'referred_user_id' => User::factory()->customer(),
            'status' => ReferralStatus::Pending,
            'completed_at' => null,
            'rewarded_at' => null,
            'cancelled_at' => null,
            'meta' => null,
        ];
    }
}
