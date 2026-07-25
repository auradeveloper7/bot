<?php

namespace Tests\Feature\Commerce;

use App\Catalog\ProductCatalogService;
use App\Catalog\ProductVariantService;
use App\Commerce\CartService;
use App\Commerce\OrderService;
use App\Enums\OrderStatus;
use App\Enums\StoreStatus;
use App\Enums\VariantStatus;
use App\Models\Product;
use App\Models\ProductOptionValue;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use App\Shipping\ShippingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VariantCartOrderTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    private ProductVariantService $variants;

    private CartService $carts;

    private OrderService $orders;

    private ShippingService $shipping;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->variants = app(ProductVariantService::class);
        $this->carts = app(CartService::class);
        $this->orders = app(OrderService::class);
        $this->shipping = app(ShippingService::class);
    }

    public function test_simple_product_cart_and_checkout_unchanged(): void
    {
        [$owner, $store, $product] = $this->publishedSimple(150000, 10);
        $customer = User::factory()->customer()->create();

        $cart = $this->carts->addItem($customer, $store, $product->id, 2);
        $this->assertCount(1, $cart->items);
        $this->assertNull($cart->items->first()->variant_id);
        $this->assertSame(150000, $cart->items->first()->unit_price);

        $order = $this->orders->checkout($customer, $store);
        $this->assertSame(300000, $order->subtotal_amount);
        $this->assertNull($order->items->first()->variant_id);
        $this->assertSame(150000, $order->items->first()->unit_price);
        $this->assertSame($product->sku, $order->items->first()->product_sku);
        $this->assertSame(8, $product->fresh()->stock_quantity);
    }

    public function test_add_variable_product_requires_variant_and_uses_variant_price_stock(): void
    {
        [$owner, $store, $product, $red, $blue] = $this->publishedVariable();
        $customer = User::factory()->customer()->create();

        try {
            $this->carts->addItem($customer, $store, $product->id, 1);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('variant_id', $e->errors());
        }

        $cart = $this->carts->addItem($customer, $store, $product->id, 2, $red->id);
        $item = $cart->items->first();
        $this->assertSame($red->id, (int) $item->variant_id);
        $this->assertSame(111000, $item->unit_price);
        $this->assertSame(2, $item->quantity);
        // Stock is reserved only at checkout — cart add validates but does not decrement.
        $this->assertSame(5, $red->fresh()->stock_quantity);
    }

    public function test_same_variant_merges_and_different_variants_split(): void
    {
        [$owner, $store, $product, $red, $blue] = $this->publishedVariable();
        $customer = User::factory()->customer()->create();

        $this->carts->addItem($customer, $store, $product->id, 1, $red->id);
        $cart = $this->carts->addItem($customer, $store, $product->id, 2, $red->id);
        $this->assertCount(1, $cart->items);
        $this->assertSame(3, $cart->items->first()->quantity);

        $cart = $this->carts->addItem($customer, $store, $product->id, 1, $blue->id);
        $this->assertCount(2, $cart->items);
        $this->assertEqualsCanonicalizing(
            [$red->id, $blue->id],
            $cart->items->pluck('variant_id')->map(fn ($id) => (int) $id)->all(),
        );
    }

    public function test_variant_finite_and_unlimited_stock(): void
    {
        [$owner, $store, $product, $red, $blue] = $this->publishedVariable();
        $customer = User::factory()->customer()->create();

        try {
            $this->carts->addItem($customer, $store, $product->id, 6, $red->id);
            $this->fail('Expected stock ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }

        $this->variants->updateVariant($owner, $product, $blue, [
            'stock_mode' => 'unlimited',
            'stock_quantity' => null,
            'status' => VariantStatus::Active->value,
        ]);

        $cart = $this->carts->addItem($customer, $store, $product->id, 50, $blue->fresh()->id);
        $this->assertSame(50, $cart->items->first()->quantity);
    }

    public function test_rejects_disabled_variant_and_foreign_variant(): void
    {
        [$owner, $store, $product, $red] = $this->publishedVariable();
        [$ownerB, $storeB, $productB, $otherVariant] = $this->publishedVariable('Other');
        $customer = User::factory()->customer()->create();

        $this->variants->updateVariant($owner, $product, $red, [
            'status' => VariantStatus::Disabled->value,
        ]);

        try {
            $this->carts->addItem($customer, $store, $product->id, 1, $red->id);
            $this->fail('Expected disabled variant rejection');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('variant_id', $e->errors());
        }

        try {
            $this->carts->addItem($customer, $store, $product->id, 1, $otherVariant->id);
            $this->fail('Expected foreign variant rejection');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('variant_id', $e->errors());
        }

        $this->assertSame($storeB->id, $productB->store_id);
    }

    public function test_checkout_snapshots_variant_fields_and_decrements_variant_stock(): void
    {
        [$owner, $store, $product, $red, $blue] = $this->publishedVariable();
        $customer = User::factory()->customer()->create();

        $this->carts->addItem($customer, $store, $product->id, 2, $red->id);
        $this->carts->addItem($customer, $store, $product->id, 1, $blue->id);

        $order = $this->orders->checkout($customer, $store);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(111000 * 2 + 222000, $order->subtotal_amount);
        $this->assertSame($order->subtotal_amount, $order->total_amount);
        $this->assertCount(2, $order->items);

        $redLine = $order->items->firstWhere('variant_id', $red->id);
        $this->assertNotNull($redLine);
        $this->assertSame('VAR-RED', $redLine->variant_sku);
        $this->assertSame('VAR-RED', $redLine->product_sku);
        $this->assertSame(111000, $redLine->unit_price);
        $this->assertIsArray($redLine->variant_options);
        $this->assertNotEmpty($redLine->variant_options);
        $this->assertSame('Color', $redLine->variant_options[0]['name']);
        $this->assertSame('Red', $redLine->variant_options[0]['value']);

        $this->assertSame(3, $red->fresh()->stock_quantity);
        $this->assertSame(7, $blue->fresh()->stock_quantity);
        $this->assertSame(0, $product->fresh()->stock_quantity);
    }

    public function test_cancel_restores_variant_stock(): void
    {
        [$owner, $store, $product, $red] = $this->publishedVariable();
        $customer = User::factory()->customer()->create();

        $this->carts->addItem($customer, $store, $product->id, 2, $red->id);
        $order = $this->orders->checkout($customer, $store);
        $this->assertSame(3, $red->fresh()->stock_quantity);

        $this->orders->transitionStatus($owner, $order, OrderStatus::Cancelled);
        $this->assertSame(5, $red->fresh()->stock_quantity);
    }

    public function test_variant_in_cart_cannot_be_hard_deleted(): void
    {
        [$owner, $store, $product, $red] = $this->publishedVariable();
        $customer = User::factory()->customer()->create();
        $this->carts->addItem($customer, $store, $product->id, 1, $red->id);

        $this->expectException(QueryException::class);
        $red->delete();
    }

    /**
     * @return array{0: User, 1: Store, 2: Product}
     */
    private function publishedSimple(int $price, int $stock): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Simple Shop');
        $store->status = StoreStatus::Active;
        $store->save();

        $product = $this->catalog->create($owner, [
            'name' => 'Simple Item',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => $price,
            'currency' => 'IRR',
            'sku' => 'SIMPLE-1',
            'stock_mode' => 'finite',
            'stock_quantity' => $stock,
        ]);
        $product = $this->catalog->publish($owner, $product);

        $this->shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);

        return [$owner, $store->fresh(), $product];
    }

    /**
     * @return array{0: User, 1: Store, 2: Product, 3: ProductVariant, 4: ProductVariant}
     */
    private function publishedVariable(string $storeName = 'Variant Shop'): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, $storeName);
        $store->status = StoreStatus::Active;
        $store->save();

        $product = $this->catalog->create($owner, [
            'name' => 'Variable Tee '.$storeName,
            'product_type' => 'physical',
            'product_structure' => 'variable',
            'base_price' => 100000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 0,
        ]);

        $color = $this->variants->createOption($owner, $product, ['name' => 'Color']);
        /** @var ProductOptionValue $redValue */
        $redValue = $this->variants->createOptionValue($owner, $product, $color, ['value' => 'Red']);
        /** @var ProductOptionValue $blueValue */
        $blueValue = $this->variants->createOptionValue($owner, $product, $color, ['value' => 'Blue']);

        $red = $this->variants->createVariant($owner, $product, [
            'sku' => 'VAR-RED-'.uniqid(),
            'price' => 111000,
            'stock_mode' => 'finite',
            'stock_quantity' => 5,
            'option_value_ids' => [$redValue->id],
        ]);
        $red->sku = 'VAR-RED';
        $red->save();

        $blue = $this->variants->createVariant($owner, $product, [
            'sku' => 'VAR-BLUE-'.uniqid(),
            'price' => 222000,
            'stock_mode' => 'finite',
            'stock_quantity' => 8,
            'option_value_ids' => [$blueValue->id],
        ]);
        $blue->sku = 'VAR-BLUE';
        $blue->save();

        $product = $this->catalog->publish($owner, $product->fresh());

        $this->shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);

        return [$owner, $store->fresh(), $product, $red->fresh(), $blue->fresh()];
    }
}
