<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Enums\ProductStructure;
use App\Enums\ProductType;
use App\Enums\StockMode;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'store_id' => Store::factory(),
            'category_id' => null,
            'name' => ucfirst($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'product_type' => ProductType::Physical,
            'product_structure' => ProductStructure::Simple,
            'status' => ProductStatus::Draft,
            'base_price' => 100000,
            'compare_at_price' => null,
            'currency' => 'IRR',
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####')),
            'stock_mode' => StockMode::Finite,
            'stock_quantity' => 10,
            'requires_shipping' => true,
            'sort_order' => 0,
            'published_at' => null,
        ];
    }

    public function variable(): static
    {
        return $this->state(fn () => [
            'product_structure' => ProductStructure::Variable,
            'sku' => null,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => ProductStatus::Published,
            'published_at' => now(),
        ]);
    }
}
