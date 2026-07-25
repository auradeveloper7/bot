<?php

namespace Tests\Feature\Owner;

use App\Catalog\ProductCatalogService;
use App\Catalog\ProductImageService;
use App\Catalog\ProductVariantService;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\StoreMembershipStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\StoreMembership;
use App\Models\User;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OwnerProductManagementTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    private ProductImageService $images;

    private ProductVariantService $variants;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->images = app(ProductImageService::class);
        $this->variants = app(ProductVariantService::class);
        Storage::fake('public');
    }

    public function test_variable_product_edit_includes_variant_configuration(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Variant UI');

        $product = $this->catalog->create($owner, [
            'name' => 'Variable Tee',
            'product_type' => 'physical',
            'product_structure' => 'variable',
            'base_price' => 100000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 0,
        ]);

        $option = $this->variants->createOption($owner, $product, ['name' => 'Size']);
        $this->variants->createOptionValue($owner, $product, $option, ['value' => 'M']);

        $this->actingAs($owner)
            ->get(route('owner.products.edit', $product))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Owner/Products/Form')
                ->where('product.product_structure', 'variable')
                ->where('variantConfiguration.product_id', $product->id)
                ->has('variantConfiguration.options', 1)
                ->where('variantConfiguration.options.0.name', 'Size')
                ->has('variantConfiguration.options.0.values', 1)
                ->has('variantConfiguration.variants', 0));
    }

    public function test_owner_product_list_pagination_search_filter_sort(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $store = $this->stores->createForOwner($owner, 'Owner List');

        $catA = $this->catalog->createCategory($owner, ['name' => 'Tea', 'sort_order' => 1]);
        $catB = $this->catalog->createCategory($owner, ['name' => 'Coffee', 'sort_order' => 2]);

        for ($i = 1; $i <= 16; $i++) {
            $product = $this->catalog->create($owner, [
                'name' => "Item {$i}",
                'sku' => "SKU-{$i}",
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 1000 * $i,
                'currency' => 'IRR',
                'stock_mode' => 'finite',
                'stock_quantity' => $i,
                'category_id' => $i % 2 === 0 ? $catA->id : $catB->id,
            ]);
            if ($i === 2) {
                $this->catalog->publish($owner, $product);
            }
            if ($i === 3) {
                $this->catalog->hide($owner, $product);
            }
        }

        $this->actingAs($owner)
            ->get(route('owner.products.index', ['per_page' => 10, 'sort' => 'newest']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Owner/Products/Index')
                ->has('products', 10)
                ->where('pagination.total', 16)
                ->where('pagination.per_page', 10)
                ->where('products.0.can_update', true)
                ->where('products.0.can_archive', true)
                ->where('products.0.can_toggle', true));

        $this->actingAs($owner)
            ->get(route('owner.products.index', ['search' => 'Item 2', 'sort' => 'newest']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products', 1)
                ->where('products.0.name', 'Item 2')
                ->where('filters.search', 'Item 2'));

        $this->actingAs($owner)
            ->get(route('owner.products.index', ['search' => 'SKU-5']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products', 1)
                ->where('products.0.sku', 'SKU-5'));

        $this->actingAs($owner)
            ->get(route('owner.products.index', ['status' => ProductStatus::Published->value]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products', 1)
                ->where('products.0.status', 'published'));

        $this->actingAs($owner)
            ->get(route('owner.products.index', ['category_id' => $catA->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.category_id', (string) $catA->id)
                ->has('products', 8));

        $this->actingAs($owner)
            ->get(route('owner.products.index', ['sort' => 'name']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.0.name', 'Item 1'));

        $this->actingAs($owner)
            ->get(route('owner.products.index', ['sort' => 'price', 'per_page' => 50]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.0.base_price', 1000)
                ->where('products.15.base_price', 16000));

        $this->actingAs($owner)
            ->get(route('owner.products.index', ['sort' => 'stock', 'per_page' => 50]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.0.stock_quantity', 1));

        $this->actingAs($owner)
            ->get(route('owner.products.index', ['page' => 2, 'per_page' => 10, 'sort' => 'newest']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products', 6)
                ->where('pagination.current_page', 2)
                ->where('filters.sort', 'newest'));
    }

    public function test_owner_can_create_update_price_stock_and_lifecycle(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Owner CRUD');
        $category = $this->catalog->createCategory($owner, ['name' => 'Main']);

        $this->actingAs($owner)
            ->post(route('owner.products.store'), [
                'name' => 'Aura Mug',
                'short_description' => 'Short',
                'description' => 'Long description',
                'sku' => 'MUG-1',
                'category_id' => $category->id,
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 250000,
                'compare_at_price' => 300000,
                'currency' => 'IRR',
                'stock_mode' => 'finite',
                'stock_quantity' => 4,
            ])
            ->assertRedirect(route('owner.products.index'));

        $product = Product::query()->where('sku', 'MUG-1')->firstOrFail();
        $this->assertSame(ProductStatus::Draft, $product->status);
        $this->assertSame($category->id, $product->category_id);

        $this->actingAs($owner)
            ->post(route('owner.products.update', $product), [
                'name' => 'Aura Mug Pro',
                'short_description' => 'Short 2',
                'description' => 'Long 2',
                'sku' => 'MUG-1',
                'category_id' => $category->id,
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 260000,
                'compare_at_price' => 310000,
                'currency' => 'IRR',
                'stock_mode' => 'finite',
                'stock_quantity' => 4,
            ])
            ->assertRedirect(route('owner.products.edit', $product));

        $product->refresh();
        $this->assertSame('Aura Mug Pro', $product->name);
        $this->assertSame('MUG-1', $product->sku);

        $this->actingAs($owner)
            ->post(route('owner.products.price', $product), [
                'base_price' => 270000,
                'compare_at_price' => 320000,
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->post(route('owner.products.stock', $product), [
                'stock_mode' => 'finite',
                'stock_quantity' => 9,
            ])
            ->assertRedirect();

        $product->refresh();
        $this->assertSame(270000, $product->base_price);
        $this->assertSame(9, $product->stock_quantity);

        $this->actingAs($owner)
            ->post(route('owner.products.publish', $product))
            ->assertRedirect();
        $this->assertSame(ProductStatus::Published, $product->fresh()->status);

        $this->actingAs($owner)
            ->post(route('owner.products.hide', $product))
            ->assertRedirect();
        $this->assertSame(ProductStatus::Hidden, $product->fresh()->status);

        $this->actingAs($owner)
            ->post(route('owner.products.archive', $product))
            ->assertRedirect();
        $this->assertSame(ProductStatus::Archived, $product->fresh()->status);

        $this->actingAs($owner)
            ->post(route('owner.products.update', $product), [
                'name' => 'Should Fail',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 1,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_tenant_isolation_and_customer_denied_and_admin_capabilities(): void
    {
        $ownerA = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $ownerB = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($ownerA, 'Store A');
        $this->stores->createForOwner($ownerB, 'Store B');

        $productA = $this->catalog->create($ownerA, [
            'name' => 'A Only',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        $this->actingAs($ownerB)
            ->get(route('owner.products.edit', $productA))
            ->assertForbidden();

        $this->actingAs($ownerB)
            ->post(route('owner.products.publish', $productA))
            ->assertForbidden();

        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->role = Role::Customer;
        $customer->save();

        $this->actingAs($customer)
            ->get(route('owner.products.index'))
            ->assertForbidden();

        $admin = User::factory()->storeAdmin()->create(['email_verified_at' => now()]);
        StoreMembership::query()->create([
            'store_id' => $productA->store_id,
            'user_id' => $admin->id,
            'status' => StoreMembershipStatus::Active,
        ]);

        $this->actingAs($admin)
            ->get(route('owner.products.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.0.can_update', true)
                ->where('products.0.can_archive', false)
                ->where('products.0.can_toggle', true));
    }

    public function test_owner_gallery_multi_image_primary_reorder_and_preserves_on_edit(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Gallery');

        $img1 = $this->fakePng('one.png');
        $img2 = $this->fakePng('two.png');

        $this->actingAs($owner)
            ->post(route('owner.products.store'), [
                'name' => 'Gallery Product',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 5000,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
                'sku' => 'GAL-1',
                'images' => [$img1, $img2],
                'image_order' => ['new:0', 'new:1'],
                'primary_image' => 'new:1',
            ])
            ->assertRedirect(route('owner.products.index'));

        $product = Product::query()->where('sku', 'GAL-1')->with('images')->firstOrFail();
        $this->assertCount(2, $product->images);
        $primary = $product->images->firstWhere('is_primary', true);
        $this->assertNotNull($primary);
        $this->assertSame(1, $primary->sort_order);

        $existingIds = $product->images->sortBy('sort_order')->pluck('id')->values()->all();
        $keepId = $existingIds[1];
        $removeId = $existingIds[0];
        $img3 = $this->fakePng('three.png');

        $this->actingAs($owner)
            ->post(route('owner.products.update', $product), [
                'name' => 'Gallery Product',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 5000,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
                'sku' => 'GAL-1',
                'images' => [$img3],
                'remove_image_ids' => [$removeId],
                'image_order' => ['existing:'.$keepId, 'new:0'],
                'primary_image' => 'existing:'.$keepId,
            ])
            ->assertRedirect(route('owner.products.edit', $product));

        $product->refresh()->load('images');
        $this->assertCount(2, $product->images);
        $this->assertSame('GAL-1', $product->sku);
        $this->assertTrue($product->images->contains('id', $keepId));
        $this->assertFalse($product->images->contains('id', $removeId));
        $this->assertTrue((bool) $product->images->firstWhere('id', $keepId)?->is_primary);

        // Update without gallery fields must not wipe remaining images or SKU.
        $this->actingAs($owner)
            ->post(route('owner.products.update', $product), [
                'name' => 'Gallery Product Renamed',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 5100,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
                'sku' => 'GAL-1',
            ])
            ->assertRedirect(route('owner.products.edit', $product));

        $product->refresh()->load('images');
        $this->assertSame('Gallery Product Renamed', $product->name);
        $this->assertSame('GAL-1', $product->sku);
        $this->assertCount(2, $product->images);
    }

    private function fakePng(string $name = 'image.png'): UploadedFile
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
            true,
        );
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('aura_', true).'_'.$name;
        file_put_contents($path, $png);

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    public function test_category_crud_reorder_delete_guard_and_isolation(): void
    {
        $ownerA = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $ownerB = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($ownerA, 'Cat A');
        $this->stores->createForOwner($ownerB, 'Cat B');

        $this->actingAs($ownerA)
            ->post(route('owner.categories.store'), [
                'name' => 'Drinks',
                'sort_order' => 5,
            ])
            ->assertRedirect(route('owner.categories.index'));

        $category = ProductCategory::query()->where('name', 'Drinks')->firstOrFail();

        $this->actingAs($ownerA)
            ->post(route('owner.categories.update', $category), [
                'name' => 'Hot Drinks',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('owner.categories.index'));

        $category->refresh();
        $this->assertSame('Hot Drinks', $category->name);
        $this->assertSame(1, $category->sort_order);

        $this->actingAs($ownerB)
            ->post(route('owner.categories.update', $category), [
                'name' => 'Hijack',
                'sort_order' => 9,
            ])
            ->assertForbidden();

        $product = $this->catalog->create($ownerA, [
            'name' => 'Linked',
            'category_id' => $category->id,
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 100,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        $this->actingAs($ownerA)
            ->delete(route('owner.categories.destroy', $category))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('product_categories', ['id' => $category->id]);

        $product->category_id = null;
        $product->save();

        $this->actingAs($ownerA)
            ->delete(route('owner.categories.destroy', $category))
            ->assertRedirect(route('owner.categories.index'));

        $this->assertDatabaseMissing('product_categories', ['id' => $category->id]);

        $this->actingAs($ownerA)
            ->get(route('owner.categories.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Owner/Categories/Index'));
    }
}
