<?php

namespace Tests\Feature\Catalog;

use App\Catalog\ProductCatalogService;
use App\Catalog\ProductVariantService;
use App\Commerce\CartService;
use App\Enums\ProductStatus;
use App\Enums\ProductStructure;
use App\Enums\StoreStatus;
use App\Enums\VariantStatus;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\User;
use App\Rules\RuleBindingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductVariantDomainTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    private ProductVariantService $variants;

    private RuleBindingService $bindings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->variants = app(ProductVariantService::class);
        $this->bindings = app(RuleBindingService::class);
    }

    public function test_can_create_option_on_variable_product(): void
    {
        [$owner, $product] = $this->variableProduct();

        $option = $this->variants->createOption($owner, $product, [
            'name' => 'Size',
            'sort_order' => 1,
        ]);

        $this->assertSame('Size', $option->name);
        $this->assertSame((int) $product->id, (int) $option->product_id);
        $this->assertSame((int) $product->store_id, (int) $option->store_id);
    }

    public function test_rejects_option_on_simple_product(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Simple Shop');
        $product = $this->catalog->create($owner, $this->simplePayload('Simple Tee'));

        $this->expectException(ValidationException::class);
        $this->variants->createOption($owner, $product, ['name' => 'Size']);
    }

    public function test_enforces_max_three_options(): void
    {
        [$owner, $product] = $this->variableProduct();

        $this->variants->createOption($owner, $product, ['name' => 'Size']);
        $this->variants->createOption($owner, $product, ['name' => 'Color']);
        $this->variants->createOption($owner, $product, ['name' => 'Material']);

        $this->expectException(ValidationException::class);
        $this->variants->createOption($owner, $product, ['name' => 'Finish']);
    }

    public function test_option_and_value_tenant_isolation(): void
    {
        [$ownerA, $productA] = $this->variableProduct('Store A');
        [$ownerB, $productB] = $this->variableProduct('Store B');

        $optionA = $this->variants->createOption($ownerA, $productA, ['name' => 'Size']);

        $this->expectException(AuthorizationException::class);
        $this->variants->createOptionValue($ownerB, $productB, $optionA, ['value' => 'M']);
    }

    public function test_option_value_crud(): void
    {
        [$owner, $product] = $this->variableProduct();
        $option = $this->variants->createOption($owner, $product, ['name' => 'Size']);

        $value = $this->variants->createOptionValue($owner, $product, $option, [
            'value' => 'M',
            'sort_order' => 2,
        ]);
        $this->assertSame('M', $value->value);

        $updated = $this->variants->updateOptionValue($owner, $product, $option, $value, [
            'value' => 'L',
        ]);
        $this->assertSame('L', $updated->value);

        $this->variants->deleteOptionValue($owner, $product, $option, $updated);
        $this->assertDatabaseMissing('product_option_values', ['id' => $updated->id]);
    }

    public function test_creates_variant_with_full_combination(): void
    {
        [$owner, $product, $sizeValues, $colorValues] = $this->variableWithTwoOptions();

        $variant = $this->variants->createVariant($owner, $product, [
            'sku' => 'VAR-SM-RED',
            'price' => 150000,
            'stock_mode' => 'finite',
            'stock_quantity' => 5,
            'option_value_ids' => [$sizeValues['S']->id, $colorValues['Red']->id],
        ]);

        $this->assertSame('VAR-SM-RED', $variant->sku);
        $this->assertSame(150000, $variant->price);
        $this->assertSame($product->currency, $variant->currency);
        $this->assertCount(2, $variant->optionValues);
    }

    public function test_rejects_partial_combination(): void
    {
        [$owner, $product, $sizeValues] = $this->variableWithTwoOptions();

        $this->expectException(ValidationException::class);
        $this->variants->createVariant($owner, $product, [
            'price' => 1000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValues['S']->id],
        ]);
    }

    public function test_rejects_duplicate_combination(): void
    {
        [$owner, $product, $sizeValues, $colorValues] = $this->variableWithTwoOptions();
        $ids = [$sizeValues['S']->id, $colorValues['Red']->id];

        $this->variants->createVariant($owner, $product, [
            'price' => 1000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => $ids,
        ]);

        $this->expectException(ValidationException::class);
        $this->variants->createVariant($owner, $product, [
            'price' => 2000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => $ids,
        ]);
    }

    public function test_rejects_value_from_other_product(): void
    {
        [$owner, $productA, $sizeValues] = $this->variableWithTwoOptions('A');
        [, $productB] = $this->variableProduct('A-2', $owner);
        $optionB = $this->variants->createOption($owner, $productB, ['name' => 'Size']);
        $valueB = $this->variants->createOptionValue($owner, $productB, $optionB, ['value' => 'XL']);

        $this->expectException(ValidationException::class);
        $this->variants->createVariant($owner, $productA, [
            'price' => 1000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValues['S']->id, $valueB->id],
        ]);
    }

    public function test_rejects_value_from_other_store(): void
    {
        [$ownerA, $productA, $sizeValuesA, $colorValuesA] = $this->variableWithTwoOptions('Store A');
        [$ownerB, $productB, $sizeValuesB] = $this->variableWithTwoOptions('Store B');

        $this->expectException(ValidationException::class);
        $this->variants->createVariant($ownerA, $productA, [
            'price' => 1000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValuesA['S']->id, $sizeValuesB['S']->id],
        ]);
    }

    public function test_enforces_m16_max_variants_per_product(): void
    {
        $this->bindings->bindPlatform('product.max_variants_per_product', 1);
        [$owner, $product, $sizeValues, $colorValues] = $this->variableWithTwoOptions();

        $this->variants->createVariant($owner, $product, [
            'price' => 1000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValues['S']->id, $colorValues['Red']->id],
        ]);

        $this->expectException(ValidationException::class);
        $this->variants->createVariant($owner, $product, [
            'price' => 2000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValues['M']->id, $colorValues['Red']->id],
        ]);
    }

    public function test_variant_sku_unique_within_store(): void
    {
        [$owner, $product, $sizeValues, $colorValues] = $this->variableWithTwoOptions();

        $this->variants->createVariant($owner, $product, [
            'sku' => 'SAME-SKU',
            'price' => 1000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValues['S']->id, $colorValues['Red']->id],
        ]);

        $this->expectException(ValidationException::class);
        $this->variants->createVariant($owner, $product, [
            'sku' => 'SAME-SKU',
            'price' => 2000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValues['M']->id, $colorValues['Red']->id],
        ]);
    }

    public function test_variant_sku_collides_with_product_sku(): void
    {
        [$owner, $product, $sizeValues, $colorValues] = $this->variableWithTwoOptions();
        $simple = $this->catalog->create($owner, $this->simplePayload('Other', 'PRODUCT-SKU'));

        $this->expectException(ValidationException::class);
        $this->variants->createVariant($owner, $product, [
            'sku' => 'PRODUCT-SKU',
            'price' => 1000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValues['S']->id, $colorValues['Red']->id],
        ]);

        $this->assertNotNull($simple->sku);
    }

    public function test_rejects_currency_mismatch(): void
    {
        [$owner, $product, $sizeValues, $colorValues] = $this->variableWithTwoOptions();

        $this->expectException(ValidationException::class);
        $this->variants->createVariant($owner, $product, [
            'price' => 1000,
            'currency' => 'USD',
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValues['S']->id, $colorValues['Red']->id],
        ]);
    }

    public function test_stock_validation_for_unlimited_clears_quantity(): void
    {
        [$owner, $product, $sizeValues, $colorValues] = $this->variableWithTwoOptions();

        $variant = $this->variants->createVariant($owner, $product, [
            'price' => 1000,
            'stock_mode' => 'unlimited',
            'stock_quantity' => 99,
            'option_value_ids' => [$sizeValues['S']->id, $colorValues['Red']->id],
        ]);

        $this->assertNull($variant->stock_quantity);
        $this->assertSame('unlimited', $variant->stock_mode->value);
    }

    public function test_can_disable_and_enable_variant(): void
    {
        [$owner, $product, $sizeValues, $colorValues] = $this->variableWithTwoOptions();
        $variant = $this->variants->createVariant($owner, $product, [
            'price' => 1000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValues['S']->id, $colorValues['Red']->id],
        ]);

        $disabled = $this->variants->updateVariant($owner, $product, $variant, [
            'status' => VariantStatus::Disabled->value,
        ]);
        $this->assertSame(VariantStatus::Disabled, $disabled->status);

        $enabled = $this->variants->updateVariant($owner, $product, $disabled, [
            'status' => VariantStatus::Active->value,
        ]);
        $this->assertSame(VariantStatus::Active, $enabled->status);
    }

    public function test_publish_variable_requires_active_variant(): void
    {
        [$owner, $product] = $this->variableProduct();

        try {
            $this->catalog->publish($owner, $product);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        [, , $sizeValues, $colorValues] = $this->variableWithTwoOptions('Ready', $owner, $product);
        $this->variants->createVariant($owner, $product, [
            'price' => 1000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValues['S']->id, $colorValues['Red']->id],
        ]);

        $published = $this->catalog->publish($owner, $product->fresh());
        $this->assertSame(ProductStatus::Published, $published->status);
    }

    public function test_simple_publish_unaffected(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Simple Publish');
        $product = $this->catalog->create($owner, $this->simplePayload('Plain'));

        $published = $this->catalog->publish($owner, $product);
        $this->assertSame(ProductStatus::Published, $published->status);
    }

    public function test_rejects_variable_to_simple_when_options_or_variants_exist(): void
    {
        [$owner, $product, $sizeValues, $colorValues] = $this->variableWithTwoOptions();
        $this->variants->createVariant($owner, $product, [
            'price' => 1000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValues['S']->id, $colorValues['Red']->id],
        ]);

        $this->expectException(ValidationException::class);
        $this->catalog->update($owner, $product, [
            'product_structure' => ProductStructure::Simple->value,
        ]);
    }

    public function test_simple_to_variable_clears_parent_sku(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Flip Shop');
        $product = $this->catalog->create($owner, $this->simplePayload('Flip', 'KEEP-ME'));
        $this->assertSame('KEEP-ME', $product->sku);

        $updated = $this->catalog->update($owner, $product, [
            'product_structure' => ProductStructure::Variable->value,
        ]);

        $this->assertSame(ProductStructure::Variable, $updated->product_structure);
        $this->assertNull($updated->sku);
    }

    public function test_owner_routes_authorization_and_cross_tenant(): void
    {
        [$ownerA, $productA] = $this->variableProduct('A');
        [$ownerB] = $this->variableProduct('B');

        $this->actingAs($ownerA)
            ->post(route('owner.products.options.store', $productA), ['name' => 'Size'])
            ->assertRedirect(route('owner.products.edit', $productA));

        $option = ProductOption::query()->where('product_id', $productA->id)->firstOrFail();

        $this->actingAs($ownerB)
            ->post(route('owner.products.options.store', $productA), ['name' => 'Hijack'])
            ->assertForbidden();

        $this->actingAs($ownerB)
            ->get(route('owner.products.variants.show', $productA))
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->get(route('owner.products.variants.show', $productA))
            ->assertOk()
            ->assertJsonPath('configuration.product_id', $productA->id)
            ->assertJsonPath('configuration.options.0.name', 'Size');

        $this->assertSame(1, ProductOption::query()->where('product_id', $productA->id)->count());
        $this->assertSame((int) $option->id, (int) ProductOption::query()->where('product_id', $productA->id)->value('id'));
    }

    public function test_customer_cannot_manage_variants(): void
    {
        [$owner, $product] = $this->variableProduct();
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)
            ->post(route('owner.products.options.store', $product), ['name' => 'Size'])
            ->assertForbidden();
    }

    public function test_cart_requires_variant_id_for_variable_products(): void
    {
        [$owner, $product, $sizeValues, $colorValues] = $this->variableWithTwoOptions();
        $store = $product->store;
        $store->status = StoreStatus::Active;
        $store->save();

        $this->variants->createVariant($owner, $product, [
            'price' => 1000,
            'stock_mode' => 'finite',
            'stock_quantity' => 3,
            'option_value_ids' => [$sizeValues['S']->id, $colorValues['Red']->id],
        ]);
        $this->catalog->publish($owner, $product->fresh());

        $customer = User::factory()->customer()->create();

        try {
            app(CartService::class)->addItem($customer, $store->fresh(), $product->id, 1);
            $this->fail('Expected ValidationException for variable product without variant');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('variant_id', $e->errors());
        }
    }

    public function test_rejects_deleting_option_in_use_by_variant(): void
    {
        [$owner, $product, $sizeValues, $colorValues] = $this->variableWithTwoOptions();
        $this->variants->createVariant($owner, $product, [
            'price' => 1000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValues['S']->id, $colorValues['Red']->id],
        ]);

        $sizeOption = ProductOption::query()->where('product_id', $product->id)->where('name', 'Size')->firstOrFail();

        $this->expectException(ValidationException::class);
        $this->variants->deleteOption($owner, $product, $sizeOption);
    }

    public function test_configuration_payload_lists_options_and_variants(): void
    {
        [$owner, $product, $sizeValues, $colorValues] = $this->variableWithTwoOptions();
        $this->variants->createVariant($owner, $product, [
            'sku' => 'CFG-1',
            'price' => 1000,
            'stock_mode' => 'finite',
            'stock_quantity' => 1,
            'option_value_ids' => [$sizeValues['S']->id, $colorValues['Red']->id],
        ]);

        $config = $this->variants->configurationFor($owner, $product);
        $this->assertSame($product->id, $config['product_id']);
        $this->assertCount(2, $config['options']);
        $this->assertCount(1, $config['variants']);
        $this->assertSame('CFG-1', $config['variants'][0]['sku']);
    }

    /**
     * @return array{0: User, 1: Product}
     */
    private function variableProduct(string $storeName = 'Variant Shop', ?User $owner = null): array
    {
        $owner ??= User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        if ($owner->ownedStore()->doesntExist()) {
            $this->stores->createForOwner($owner, $storeName);
        }

        $product = $this->catalog->create($owner, [
            'name' => 'Variable '.$storeName,
            'product_type' => 'physical',
            'product_structure' => 'variable',
            'base_price' => 100000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 0,
            'sku' => 'SHOULD-CLEAR',
        ]);

        $this->assertNull($product->sku);
        $this->assertSame(ProductStructure::Variable, $product->product_structure);

        return [$owner, $product];
    }

    /**
     * @return array{
     *     0: User,
     *     1: Product,
     *     2: array{S: ProductOptionValue, M: ProductOptionValue},
     *     3: array{Red: ProductOptionValue, Blue: ProductOptionValue}
     * }
     */
    private function variableWithTwoOptions(
        string $storeName = 'Variant Shop',
        ?User $owner = null,
        ?Product $product = null,
    ): array {
        if ($product === null) {
            [$owner, $product] = $this->variableProduct($storeName, $owner);
        } else {
            $owner ??= User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        }

        $size = $this->variants->createOption($owner, $product, ['name' => 'Size', 'sort_order' => 1]);
        $color = $this->variants->createOption($owner, $product, ['name' => 'Color', 'sort_order' => 2]);

        $sizeValues = [
            'S' => $this->variants->createOptionValue($owner, $product, $size, ['value' => 'S']),
            'M' => $this->variants->createOptionValue($owner, $product, $size, ['value' => 'M']),
        ];
        $colorValues = [
            'Red' => $this->variants->createOptionValue($owner, $product, $color, ['value' => 'Red']),
            'Blue' => $this->variants->createOptionValue($owner, $product, $color, ['value' => 'Blue']),
        ];

        return [$owner, $product, $sizeValues, $colorValues];
    }

    /**
     * @return array<string, mixed>
     */
    private function simplePayload(string $name, ?string $sku = null): array
    {
        return [
            'name' => $name,
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 50000,
            'currency' => 'IRR',
            'sku' => $sku ?? strtoupper(fake()->unique()->bothify('SKU-####')),
            'stock_mode' => 'finite',
            'stock_quantity' => 10,
        ];
    }
}
