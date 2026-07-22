<?php

namespace Tests\Feature\Catalog;

use App\Catalog\ProductCatalogService;
use App\Models\User;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductUxTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->catalog = app(ProductCatalogService::class);
    }

    public function test_rial_input_stores_prices_unchanged_as_irr(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Rial UX');

        $this->actingAs($owner)
            ->post(route('store.products.store'), [
                'name' => 'Rial Product',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 500000,
                'compare_at_price' => 650000,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'name' => 'Rial Product',
            'base_price' => 500000,
            'compare_at_price' => 650000,
            'currency' => 'IRR',
        ]);
    }

    public function test_toman_input_conversion_stores_rial_values(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Toman UX');

        // Frontend converts Toman → Rial (×10) before submit.
        $this->actingAs($owner)
            ->post(route('store.products.store'), [
                'name' => 'Toman Product',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 500000 * 10,
                'compare_at_price' => 650000 * 10,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'name' => 'Toman Product',
            'base_price' => 5000000,
            'compare_at_price' => 6500000,
            'currency' => 'IRR',
        ]);
        $this->assertDatabaseMissing('products', [
            'name' => 'Toman Product',
            'currency' => 'TOMAN',
        ]);
    }

    public function test_edit_conversion_keeps_stored_rial_and_preserves_sku(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Edit UX');

        $product = $this->catalog->create($owner, [
            'name' => 'SKU Keep',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 5000000,
            'compare_at_price' => 6500000,
            'currency' => 'IRR',
            'sku' => 'KEEP-SKU-1',
            'stock_mode' => 'unlimited',
        ]);

        // Edit form shows Toman (÷10) and submits Rial (×10); SKU is omitted from the form.
        $this->actingAs($owner)
            ->put(route('store.products.update', $product->id), [
                'name' => 'SKU Keep Updated',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 4500000,
                'compare_at_price' => 6500000,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
            ])
            ->assertRedirect();

        $product->refresh();
        $this->assertSame('SKU Keep Updated', $product->name);
        $this->assertSame(4500000, $product->base_price);
        $this->assertSame(6500000, $product->compare_at_price);
        $this->assertSame('IRR', $product->currency);
        $this->assertSame('KEEP-SKU-1', $product->sku);
    }

    public function test_discount_fields_are_available_for_frontend_badge_calculation(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Discount UX');

        $product = $this->catalog->create($owner, [
            'name' => 'Discounted',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 5000000,
            'compare_at_price' => 6500000,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        $payload = $product->fresh(['images'])->toPayload();
        $this->assertSame(5000000, $payload['base_price']);
        $this->assertSame(6500000, $payload['compare_at_price']);
        $this->assertTrue($payload['compare_at_price'] > $payload['base_price']);

        $amountRial = $payload['compare_at_price'] - $payload['base_price'];
        $percent = (int) round(($amountRial / $payload['compare_at_price']) * 100);
        $this->assertSame(1500000, $amountRial);
        $this->assertSame(23, $percent);

        $this->actingAs($owner)
            ->get(route('store.products.show', $product->id))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Products/Show')
                ->where('product.base_price', 5000000)
                ->where('product.compare_at_price', 6500000)
                ->missing('product.storage_path'));
    }

    public function test_update_without_sku_field_never_nulls_existing_sku(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'SKU Null Guard');

        $product = $this->catalog->create($owner, [
            'name' => 'Has Sku',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1000,
            'currency' => 'IRR',
            'sku' => 'MUST-STAY',
            'stock_mode' => 'unlimited',
        ]);

        $this->actingAs($owner)
            ->put(route('store.products.update', $product->id), [
                'name' => 'Has Sku',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 1000,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
                'sku' => '',
            ])
            ->assertRedirect();

        $this->assertSame('MUST-STAY', $product->fresh()->sku);
    }
}
