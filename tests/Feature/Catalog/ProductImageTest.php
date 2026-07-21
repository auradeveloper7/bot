<?php

namespace Tests\Feature\Catalog;

use App\Catalog\ProductCatalogService;
use App\Catalog\ProductImageService;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Storefront\StorefrontCatalogService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    private ProductImageService $images;

    private StorefrontCatalogService $storefront;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->images = app(ProductImageService::class);
        $this->storefront = app(StorefrontCatalogService::class);
    }

    public function test_owner_can_upload_multiple_valid_images(): void
    {
        [$owner, $product] = $this->ownerWithProduct();

        $created = $this->images->uploadMany($owner, $product, [
            $this->fakePng('a.png'),
            $this->fakePng('b.png'),
        ]);

        $this->assertCount(2, $created);
        $this->assertTrue((bool) $created->first()->is_primary);
        $this->assertFalse((bool) $created->last()->is_primary);

        foreach ($created as $image) {
            Storage::disk('public')->assertExists($image->storage_path);
            $this->assertStringContainsString(
                'stores/'.$product->store_id.'/products/'.$product->id.'/images/',
                $image->storage_path,
            );
            $payload = $image->toSafePayload();
            $this->assertArrayHasKey('url', $payload);
            $this->assertArrayNotHasKey('storage_path', $payload);
        }
    }

    public function test_invalid_mime_and_oversized_files_are_rejected(): void
    {
        [$owner, $product] = $this->ownerWithProduct();

        try {
            $this->images->uploadMany($owner, $product, [
                UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            ]);
            $this->fail('Expected ValidationException for MIME');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('images', $e->errors());
        }

        try {
            $this->images->uploadMany($owner, $product, [
                UploadedFile::fake()->create('huge.jpg', 6000, 'image/jpeg'),
            ]);
            $this->fail('Expected ValidationException for size');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('images', $e->errors());
        }
    }

    public function test_more_than_ten_images_is_rejected(): void
    {
        [$owner, $product] = $this->ownerWithProduct();

        $batch = [];
        for ($i = 0; $i < 10; $i++) {
            $batch[] = $this->fakePng("n{$i}.png");
        }
        $this->images->uploadMany($owner, $product, $batch);

        $this->expectException(ValidationException::class);
        $this->images->uploadMany($owner, $product, [
            $this->fakePng('overflow.png'),
        ]);
    }

    public function test_primary_image_is_unique_per_product(): void
    {
        [$owner, $product] = $this->ownerWithProduct();
        $created = $this->images->uploadMany($owner, $product, [
            $this->fakePng('a.png'),
            $this->fakePng('b.png'),
        ]);

        $this->images->setPrimary($owner, $product, $created->last());

        $primaries = ProductImage::query()
            ->where('product_id', $product->id)
            ->where('is_primary', true)
            ->count();

        $this->assertSame(1, $primaries);
        $this->assertTrue($created->last()->fresh()->is_primary);
        $this->assertFalse($created->first()->fresh()->is_primary);
    }

    public function test_reordering_works(): void
    {
        [$owner, $product] = $this->ownerWithProduct();
        $created = $this->images->uploadMany($owner, $product, [
            $this->fakePng('a.png'),
            $this->fakePng('b.png'),
            $this->fakePng('c.png'),
        ]);

        $ids = $created->pluck('id')->reverse()->values()->all();
        $this->images->reorder($owner, $product, $ids);

        $ordered = ProductImage::query()
            ->where('product_id', $product->id)
            ->orderBy('sort_order')
            ->pluck('id')
            ->all();

        $this->assertSame($ids, $ordered);
    }

    public function test_delete_removes_database_row_and_stored_file(): void
    {
        [$owner, $product] = $this->ownerWithProduct();
        $created = $this->images->uploadMany($owner, $product, [
            $this->fakePng('a.png'),
        ]);
        $image = $created->first();
        $path = $image->storage_path;

        $this->images->delete($owner, $product, $image);

        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_cross_store_image_management_is_denied(): void
    {
        [$ownerA, $productA] = $this->ownerWithProduct('A');
        $ownerB = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($ownerB, 'B');

        $this->images->uploadMany($ownerA, $productA, [
            $this->fakePng('a.png'),
        ]);

        $this->expectException(AuthorizationException::class);
        $this->images->uploadMany($ownerB, $productA, [
            $this->fakePng('x.png'),
        ]);
    }

    public function test_storefront_payload_exposes_safe_urls_only_and_placeholder_when_empty(): void
    {
        [$owner, $product] = $this->ownerWithProduct();
        $store = $product->store;
        $this->catalog->publish($owner, $product);

        $emptyPayload = $this->storefront->findPublished($store->fresh(), $product->slug);
        $this->assertSame([], $emptyPayload['images']);
        $this->assertNull($emptyPayload['primary_image_url']);
        $this->assertArrayNotHasKey('storage_path', $emptyPayload);

        $this->images->uploadMany($owner, $product->fresh(), [
            $this->fakePng('a.png'),
        ]);

        $payload = $this->storefront->findPublished($store->fresh(), $product->slug);
        $this->assertNotNull($payload['primary_image_url']);
        $this->assertCount(1, $payload['images']);
        $this->assertArrayHasKey('url', $payload['images'][0]);
        $this->assertArrayNotHasKey('storage_path', $payload['images'][0]);
    }

    public function test_http_create_product_with_multiple_images_in_one_request(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Unified Create');

        $response = $this->actingAs($owner)->post(route('store.products.store'), [
            'name' => 'Bundle Item',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1200,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 4,
            'images' => [
                $this->fakePng('a.png'),
                $this->fakePng('b.png'),
            ],
            'image_order' => ['new:0', 'new:1'],
            'primary_image' => 'new:1',
        ]);

        $response->assertRedirect();
        $product = Product::query()->where('name', 'Bundle Item')->firstOrFail();
        $this->assertSame(2, $product->images()->count());
        $this->assertSame(
            'b.png',
            $product->images()->where('is_primary', true)->value('original_name'),
        );
    }

    public function test_http_create_product_without_images(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Unified Empty');

        $this->actingAs($owner)
            ->post(route('store.products.store'), [
                'name' => 'No Images',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 900,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
            ])
            ->assertRedirect();

        $product = Product::query()->where('name', 'No Images')->firstOrFail();
        $this->assertSame(0, $product->images()->count());
    }

    public function test_http_edit_adds_removes_and_reorders_images(): void
    {
        [$owner, $product] = $this->ownerWithProduct('Unified Edit');
        $created = $this->images->uploadMany($owner, $product, [
            $this->fakePng('keep.png'),
            $this->fakePng('remove.png'),
        ]);
        $keep = $created->first();
        $remove = $created->last();

        $this->actingAs($owner)->put(route('store.products.update', $product->id), [
            'name' => 'Gallery Product Updated',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
            'remove_image_ids' => [$remove->id],
            'images' => [$this->fakePng('added.png')],
            'image_order' => ['existing:'.$keep->id, 'new:0'],
            'primary_image' => 'new:0',
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame('Gallery Product Updated', $product->name);
        $this->assertSame(2, $product->images()->count());
        $this->assertDatabaseMissing('product_images', ['id' => $remove->id]);
        $this->assertTrue((bool) $product->images()->where('is_primary', true)->where('original_name', 'added.png')->exists());
    }

    public function test_http_rejects_invalid_mime_oversized_and_more_than_ten_images(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Unified Validate');

        $this->actingAs($owner)
            ->post(route('store.products.store'), [
                'name' => 'Bad MIME',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 1000,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
                'images' => [UploadedFile::fake()->create('notes.txt', 10, 'text/plain')],
                'image_order' => ['new:0'],
                'primary_image' => 'new:0',
            ])
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseMissing('products', ['name' => 'Bad MIME']);

        $this->actingAs($owner)
            ->post(route('store.products.store'), [
                'name' => 'Too Large',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 1000,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
                'images' => [UploadedFile::fake()->create('huge.jpg', 6000, 'image/jpeg')],
                'image_order' => ['new:0'],
                'primary_image' => 'new:0',
            ])
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseMissing('products', ['name' => 'Too Large']);

        [$ownerTwo, $product] = $this->ownerWithProduct('Overflow');
        $this->images->uploadMany($ownerTwo, $product, [$this->fakePng('existing.png')]);

        $batch = [];
        $order = ['existing:'.$product->fresh()->images()->first()->id];
        for ($i = 0; $i < 10; $i++) {
            $batch[] = $this->fakePng("full{$i}.png");
            $order[] = 'new:'.$i;
        }

        $this->actingAs($ownerTwo)
            ->put(route('store.products.update', $product->id), [
                'name' => $product->name,
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 1000,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
                'images' => $batch,
                'image_order' => $order,
                'primary_image' => 'new:0',
            ])
            ->assertSessionHasErrors('image_order');
    }

    public function test_failed_unified_create_leaves_no_product_or_orphaned_files(): void
    {
        Storage::fake('public');
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Rollback');

        $before = Storage::disk('public')->allFiles();

        $this->actingAs($owner)
            ->post(route('store.products.store'), [
                'name' => 'Rollback Product',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 1000,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
                'images' => [UploadedFile::fake()->create('bad.txt', 10, 'text/plain')],
                'image_order' => ['new:0'],
                'primary_image' => 'new:0',
            ])
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseMissing('products', ['name' => 'Rollback Product']);
        $this->assertSame($before, Storage::disk('public')->allFiles());
    }

    public function test_http_cross_store_image_changes_are_denied(): void
    {
        [$ownerA, $productA] = $this->ownerWithProduct('Cross A');
        $ownerB = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($ownerB, 'Cross B');

        $this->actingAs($ownerB)
            ->put(route('store.products.update', $productA->id), [
                'name' => 'Hijack',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 1000,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
                'images' => [$this->fakePng('x.png')],
                'image_order' => ['new:0'],
                'primary_image' => 'new:0',
            ])
            ->assertForbidden();
    }

    private function fakePng(string $name = 'image.png'): UploadedFile
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
            true,
        );

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('aura_img_', true).'.png';
        file_put_contents($path, $png);

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    /**
     * @return array{0: User, 1: \App\Models\Product}
     */
    private function ownerWithProduct(string $storeName = 'Gallery'): array
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, $storeName);
        $product = $this->catalog->create($owner, [
            'name' => 'Gallery Product',
            'slug' => 'gallery-product',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        return [$owner, $product];
    }
}
