<?php

namespace Database\Factories;

use App\Enums\ProductType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unit = 100000;
        $qty = 1;

        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'variant_id' => null,
            'product_name' => fake()->words(3, true),
            'product_sku' => strtoupper(fake()->bothify('SKU-####')),
            'variant_sku' => null,
            'variant_options' => null,
            'product_type' => ProductType::Physical->value,
            'quantity' => $qty,
            'unit_price' => $unit,
            'line_total' => $unit * $qty,
            'currency' => 'IRR',
        ];
    }
}
