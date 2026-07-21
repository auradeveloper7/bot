<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = 100000;

        return [
            'store_id' => Store::factory(),
            'customer_user_id' => User::factory()->customer(),
            'order_number' => 'ORD-'.fake()->unique()->numerify('######'),
            'status' => OrderStatus::Pending,
            'currency' => 'IRR',
            'subtotal_amount' => $amount,
            'shipping_amount_minor' => 0,
            'shipping_method' => null,
            'shipping_currency' => null,
            'shipping_description' => null,
            'shipping_required' => false,
            'shipping_address' => null,
            'total_amount' => $amount,
            'notes' => null,
            'placed_at' => now(),
        ];
    }
}
