<?php

namespace Database\Factories;

use App\Enums\ShippingMethod;
use App\Models\ShippingProfile;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShippingProfile>
 */
class ShippingProfileFactory extends Factory
{
    protected $model = ShippingProfile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'method' => ShippingMethod::FixedPrice,
            'fixed_amount_minor' => 50000,
            'currency' => 'IRR',
            'requires_customer_address' => true,
            'description' => 'Standard shipping',
            'is_active' => true,
        ];
    }
}
