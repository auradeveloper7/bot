<?php

namespace Database\Factories;

use App\Enums\StockMode;
use App\Enums\VariantStatus;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'product_id' => Product::factory(),
            'sku' => strtoupper(fake()->unique()->bothify('VAR-####')),
            'price' => 100000,
            'compare_at_price' => null,
            'currency' => 'IRR',
            'stock_mode' => StockMode::Finite,
            'stock_quantity' => 10,
            'status' => VariantStatus::Active,
            'sort_order' => 0,
        ];
    }
}
