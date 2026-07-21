<?php

namespace Tests\Feature\Catalog;

use App\Catalog\ProductCatalogService;
use App\Catalog\ProductSlug;
use App\Models\User;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSlugTest extends TestCase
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

    public function test_persian_name_produces_valid_slug(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Fa Slug');

        $product = $this->catalog->create($owner, [
            'name' => 'چای سبز',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        $this->assertSame('chay-sbz', $product->slug);
        $this->assertMatchesRegularExpression('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $product->slug);
    }

    public function test_duplicate_store_slug_gets_deterministic_suffix(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Dup Slug');

        $first = $this->catalog->create($owner, [
            'name' => 'Tea',
            'slug' => 'tea',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);
        $second = $this->catalog->create($owner, [
            'name' => 'Tea 2',
            'slug' => 'tea',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);
        $third = $this->catalog->create($owner, [
            'name' => 'Tea 3',
            'slug' => 'tea',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        $this->assertSame('tea', $first->slug);
        $this->assertSame('tea-2', $second->slug);
        $this->assertSame('tea-3', $third->slug);
    }

    public function test_same_slug_may_exist_in_different_stores(): void
    {
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($ownerA, 'A');
        $this->stores->createForOwner($ownerB, 'B');

        $a = $this->catalog->create($ownerA, [
            'name' => 'Shared',
            'slug' => 'shared',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);
        $b = $this->catalog->create($ownerB, [
            'name' => 'Shared',
            'slug' => 'shared',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        $this->assertSame('shared', $a->slug);
        $this->assertSame('shared', $b->slug);
        $this->assertNotSame($a->store_id, $b->store_id);
    }

    public function test_manual_slug_remains_unchanged_after_title_edits(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Manual');

        $product = $this->catalog->create($owner, [
            'name' => 'Original',
            'slug' => 'manual-slug',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        $updated = $this->catalog->update($owner, $product, [
            'name' => 'Brand New Title',
            'slug' => 'manual-slug',
        ]);

        $this->assertSame('manual-slug', $updated->slug);
        $this->assertSame('Brand New Title', $updated->name);
    }

    public function test_empty_untransliterable_name_uses_product_fallback(): void
    {
        $slug = ProductSlug::normalize('!!!');
        $this->assertMatchesRegularExpression('/^product-[a-f0-9]{8}$/', $slug);
    }
}
