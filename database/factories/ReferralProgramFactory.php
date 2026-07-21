<?php

namespace Database\Factories;

use App\Models\ReferralProgram;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReferralProgram>
 */
class ReferralProgramFactory extends Factory
{
    protected $model = ReferralProgram::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'enabled' => false,
            'reward_referrer' => null,
            'reward_referred_customer' => null,
            'allow_self_referral' => false,
            'description' => null,
        ];
    }
}
