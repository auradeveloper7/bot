<?php

namespace Tests\Feature\Catalog;

use App\Catalog\ProductCatalogService;
use App\Catalog\ProductFileService;
use App\Features\FeatureAssignmentService;
use App\Models\Feature;
use App\Models\Product;
use App\Models\User;
use App\Rules\RuleBindingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DigitalProductFileTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    private ProductFileService $files;

    private FeatureAssignmentService $features;

    private RuleBindingService $bindings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->files = app(ProductFileService::class);
        $this->features = app(FeatureAssignmentService::class);
        $this->bindings = app(RuleBindingService::class);
    }

    public function test_upload_list_replace_delete_keeps_private_storage(): void
    {
        [$owner, $product] = $this->digitalProductWithEntitlement();

        $uploaded = $this->files->upload($owner, $product, $this->fakePdf('a.pdf'));
        $this->assertSame('a.pdf', $uploaded->original_name);
        $this->assertSame('application/pdf', $uploaded->mime_type);
        $this->assertStringStartsWith(
            'stores/'.$product->store_id.'/products/'.$product->id.'/files/',
            $uploaded->storage_path,
        );
        Storage::disk('local')->assertExists($uploaded->storage_path);
        $this->assertArrayNotHasKey('storage_path', $uploaded->toSafePayload());
        $this->assertArrayNotHasKey('storage_path', $uploaded->toArray());

        $list = $this->files->listForActor($owner, $product);
        $this->assertCount(1, $list);

        $oldPath = $uploaded->storage_path;
        $replaced = $this->files->replace($owner, $uploaded, $this->fakePdf('b.pdf'));
        $this->assertSame('b.pdf', $replaced->original_name);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($replaced->storage_path);

        $this->files->delete($owner, $replaced);
        $this->assertDatabaseCount('digital_product_files', 0);
        Storage::disk('local')->assertMissing($replaced->storage_path);
    }

    public function test_requires_digital_delivery_and_digital_product(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'No Feat');

        $physical = $this->catalog->create($owner, [
            'name' => 'Physical',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        try {
            $this->files->upload($owner, $physical, $this->fakePdf());
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('product', $e->errors());
        }

        $digital = $this->catalog->create($owner, [
            'name' => 'Digital',
            'product_type' => 'digital',
            'product_structure' => 'simple',
            'base_price' => 1,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        try {
            $this->files->upload($owner, $digital, $this->fakePdf());
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('feature', $e->errors());
        }
    }

    public function test_mime_and_max_files_via_business_rules(): void
    {
        [$owner, $product] = $this->digitalProductWithEntitlement();

        try {
            $this->files->upload($owner, $product, $this->fakeText('bad.txt'));
            $this->fail('Expected ValidationException for mime');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('file', $e->errors());
        }

        $this->bindings->bindPlatform('file.max_files_per_digital_product', 1);
        $this->files->upload($owner, $product, $this->fakePdf('one.pdf'));

        try {
            $this->files->upload($owner, $product, $this->fakePdf('two.pdf'));
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('file', $e->errors());
        }
    }

    public function test_tenant_isolation_and_customer_denied(): void
    {
        [$ownerA, $productA] = $this->digitalProductWithEntitlement('A');
        $file = $this->files->upload($ownerA, $productA, $this->fakePdf());

        $ownerB = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($ownerB, 'B');

        $this->expectException(AuthorizationException::class);
        $this->files->listForActor($ownerB, $productA);
    }

    public function test_open_download_foundation_and_http_flow(): void
    {
        [$owner, $product] = $this->digitalProductWithEntitlement('HTTP');
        $owner->forceFill(['email_verified_at' => now()])->save();
        $file = $this->files->upload($owner, $product, $this->fakePdf('guide.pdf'));

        $download = $this->files->openDownload($owner, $file);
        $this->assertSame('guide.pdf', $download->downloadName);
        $this->assertSame('application/pdf', $download->mimeType);
        $this->assertIsResource($download->stream);
        fclose($download->stream);

        $this->actingAs($owner)
            ->get(route('store.products.files.index', $product))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Products/Files')
                ->has('files', 1));

        $payload = $file->toSafePayload();
        $this->assertArrayNotHasKey('storage_path', $payload);
        $this->assertStringNotContainsString('storage/app', json_encode($payload));
    }

    public function test_customer_http_forbidden(): void
    {
        [$owner, $product] = $this->digitalProductWithEntitlement('Cust');
        $customer = User::factory()->customer()->create(['email_verified_at' => now()]);

        $this->actingAs($customer)
            ->get(route('store.products.files.index', $product))
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Product}
     */
    private function digitalProductWithEntitlement(string $storeName = 'Digi'): array
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, $storeName);
        $feature = Feature::query()->where('key', 'digital_delivery')->firstOrFail();
        $this->features->activateForActor($owner, $feature);

        $product = $this->catalog->create($owner, [
            'name' => 'Digital Pack',
            'product_type' => 'digital',
            'product_structure' => 'simple',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        return [$owner, $product];
    }

    private function fakePdf(string $name = 'file.pdf'): UploadedFile
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('aura_pdf_', true).'.pdf';
        file_put_contents($path, '%PDF-1.4 fake content for tests');

        return new UploadedFile($path, $name, 'application/pdf', null, true);
    }

    private function fakeText(string $name = 'file.txt'): UploadedFile
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('aura_txt_', true).'.txt';
        file_put_contents($path, 'not allowed');

        return new UploadedFile($path, $name, 'text/plain', null, true);
    }
}
