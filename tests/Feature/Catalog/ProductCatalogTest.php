<?php

namespace Tests\Feature\Catalog;

use App\Catalog\ProductCatalogService;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StoreMembershipStatus;
use App\Features\FeatureAssignmentService;
use App\Models\Feature;
use App\Models\Product;
use App\Models\StoreMembership;
use App\Models\User;
use App\Rules\RuleBindingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    private FeatureAssignmentService $features;

    private RuleBindingService $bindings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->features = app(FeatureAssignmentService::class);
        $this->bindings = app(RuleBindingService::class);
    }

    public function test_owner_can_create_physical_product_with_integer_money(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Catalog');

        $product = $this->catalog->create($owner, [
            'name' => 'Tea Cup',
            'slug' => 'tea-cup',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 150000,
            'currency' => 'IRR',
            'sku' => 'TEA-001',
            'stock_mode' => 'finite',
            'stock_quantity' => 5,
        ]);

        $this->assertSame($store->id, $product->store_id);
        $this->assertSame(ProductStatus::Draft, $product->status);
        $this->assertSame(150000, $product->base_price);
        $this->assertSame(ProductType::Physical, $product->product_type);
        $this->assertIsInt($product->base_price);
    }

    public function test_rejects_float_money_and_unsupported_currency(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Money');

        try {
            $this->catalog->create($owner, [
                'name' => 'Bad',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 10.5,
                'currency' => 'IRR',
                'stock_mode' => 'finite',
                'stock_quantity' => 1,
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('base_price', $e->errors());
        }

        try {
            $this->catalog->create($owner, [
                'name' => 'Euro',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 100,
                'currency' => 'EUR',
                'stock_mode' => 'unlimited',
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('currency', $e->errors());
        }
    }

    public function test_store_scoped_slug_and_sku_uniqueness(): void
    {
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($ownerA, 'A');
        $this->stores->createForOwner($ownerB, 'B');

        $this->catalog->create($ownerA, [
            'name' => 'Shared',
            'slug' => 'shared-slug',
            'sku' => 'SHARED-1',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        $this->catalog->create($ownerB, [
            'name' => 'Shared',
            'slug' => 'shared-slug',
            'sku' => 'SHARED-1',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        try {
            $this->catalog->create($ownerA, [
                'name' => 'Dup',
                'slug' => 'shared-slug',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 1,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('slug', $e->errors());
        }
    }

    public function test_product_count_limit_via_business_rules(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Limited');
        $this->bindings->bindPlatform('product.max_products', 1);

        $this->catalog->create($owner, [
            'name' => 'One',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 10,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        $this->expectException(ValidationException::class);
        $this->catalog->create($owner, [
            'name' => 'Two',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 10,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);
    }

    public function test_digital_publish_requires_feature_without_auto_activate(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Digital');

        $product = $this->catalog->create($owner, [
            'name' => 'Ebook',
            'product_type' => 'digital',
            'product_structure' => 'simple',
            'base_price' => 50000,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        try {
            $this->catalog->publish($owner, $product);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('product_type', $e->errors());
        }

        $feature = Feature::query()->where('key', 'digital_delivery')->firstOrFail();
        $this->features->activateForActor($owner, $feature);

        $published = $this->catalog->publish($owner, $product->fresh());
        $this->assertSame(ProductStatus::Published, $published->status);
        $this->assertNotNull($published->published_at);
    }

    public function test_archived_cannot_be_published_and_admin_cannot_archive(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Archive');
        $admin = User::factory()->storeAdmin()->create();
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $admin->id,
            'status' => StoreMembershipStatus::Active,
        ]);

        $product = $this->catalog->create($owner, [
            'name' => 'Old',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'manual',
            'stock_quantity' => 0,
        ]);

        $this->catalog->archive($owner, $product);

        try {
            $this->catalog->publish($owner, $product->fresh());
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        $other = $this->catalog->create($owner, [
            'name' => 'Other',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 2,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        $this->expectException(AuthorizationException::class);
        $this->catalog->archive($admin, $other);
    }

    public function test_store_admin_can_create_and_customer_denied(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Admin Prod');
        $admin = User::factory()->storeAdmin()->create();
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $admin->id,
            'status' => StoreMembershipStatus::Active,
        ]);

        $product = $this->catalog->create($admin, [
            'name' => 'By Admin',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 9,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 2,
        ]);
        $this->assertSame('By Admin', $product->name);

        $customer = User::factory()->customer()->create();
        $this->expectException(AuthorizationException::class);
        $this->catalog->create($customer, [
            'name' => 'Nope',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);
    }

    public function test_tenant_isolation_prevents_cross_store_access(): void
    {
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($ownerA, 'A');
        $this->stores->createForOwner($ownerB, 'B');

        $productA = $this->catalog->create($ownerA, [
            'name' => 'Secret',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        $this->expectException(AuthorizationException::class);
        $this->catalog->findForActor($ownerB, $productA->id);
    }

    public function test_http_list_and_create(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'HTTP Prod');

        $this->actingAs($owner)
            ->get(route('store.products.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Products/Index')
                ->where('canCreate', true));

        $this->actingAs($owner)
            ->post(route('store.products.store'), [
                'name' => 'HTTP Item',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 2500,
                'currency' => 'IRR',
                'stock_mode' => 'finite',
                'stock_quantity' => 3,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'name' => 'HTTP Item',
            'base_price' => 2500,
            'status' => 'draft',
        ]);
    }

    public function test_disabled_product_type_fails_closed(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Type Off');
        $this->bindings->bindPlatform('product.physical_enabled', false);

        $this->expectException(ValidationException::class);
        $this->catalog->create($owner, [
            'name' => 'Blocked',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);
    }
}
