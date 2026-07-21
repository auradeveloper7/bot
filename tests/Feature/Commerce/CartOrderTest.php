<?php

namespace Tests\Feature\Commerce;

use App\Catalog\ProductCatalogService;
use App\Commerce\CartService;
use App\Commerce\OrderService;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Rules\RuleBindingService;
use App\Shipping\ShippingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CartOrderTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    private CartService $carts;

    private OrderService $orders;

    private RuleBindingService $bindings;

    private ShippingService $shipping;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->carts = app(CartService::class);
        $this->orders = app(OrderService::class);
        $this->bindings = app(RuleBindingService::class);
        $this->shipping = app(ShippingService::class);
    }

    public function test_customer_can_add_published_simple_product_with_price_snapshot(): void
    {
        [$owner, $store, $product] = $this->seedPublishedProduct(150000, 10);
        $customer = User::factory()->customer()->create();

        $cart = $this->carts->addItem($customer, $store, $product->id, 2);

        $this->assertSame($store->id, $cart->store_id);
        $this->assertSame($customer->id, $cart->customer_user_id);
        $this->assertCount(1, $cart->items);
        $item = $cart->items->first();
        $this->assertSame(2, $item->quantity);
        $this->assertSame(150000, $item->unit_price);
        $this->assertSame('IRR', $item->currency);
        $this->assertSame($product->name, $item->product_name);
        $this->assertIsInt($item->unit_price);
    }

    public function test_rejects_draft_product_and_over_stock_quantity(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Draft Cart');
        $store->status = StoreStatus::Active;
        $store->save();

        $draft = $this->catalog->create($owner, [
            'name' => 'Draft Tea',
            'slug' => 'draft-tea',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 5,
        ]);

        $customer = User::factory()->customer()->create();

        try {
            $this->carts->addItem($customer, $store, $draft->id, 1);
            $this->fail('Expected ValidationException for draft');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('product_id', $e->errors());
        }

        $published = $this->catalog->publish($owner, $draft);

        try {
            $this->carts->addItem($customer, $store, $published->id, 6);
            $this->fail('Expected ValidationException for stock');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }
    }

    public function test_checkout_creates_order_with_snapshots_and_clears_cart(): void
    {
        [$owner, $store, $product] = $this->seedPublishedProduct(20000, 5);
        $customer = User::factory()->customer()->create();

        $this->carts->addItem($customer, $store, $product->id, 3);
        $order = $this->orders->checkout($customer, $store, 'Please pack carefully');

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(60000, $order->subtotal_amount);
        $this->assertSame(60000, $order->total_amount);
        $this->assertSame('IRR', $order->currency);
        $this->assertSame('Please pack carefully', $order->notes);
        $this->assertCount(1, $order->items);
        $line = $order->items->first();
        $this->assertSame($product->id, $line->product_id);
        $this->assertSame(20000, $line->unit_price);
        $this->assertSame(60000, $line->line_total);
        $this->assertSame(3, $line->quantity);

        $cart = $this->carts->getCart($customer, $store);
        $this->assertCount(0, $cart->items);
        $this->assertNull($cart->currency);
    }

    public function test_tenant_isolation_for_cart_and_orders(): void
    {
        [$ownerA, $storeA, $productA] = $this->seedPublishedProduct(1000, 10, 'Store A');
        [$ownerB, $storeB, $productB] = $this->seedPublishedProduct(2000, 10, 'Store B');
        $customer = User::factory()->customer()->create();

        $this->carts->addItem($customer, $storeA, $productA->id, 1);

        try {
            $this->carts->addItem($customer, $storeA, $productB->id, 1);
            $this->fail('Expected ValidationException for cross-store product');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('product_id', $e->errors());
        }

        $orderA = $this->orders->checkout($customer, $storeA);

        try {
            $this->orders->findForOwner($ownerB, $orderA->id);
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $found = $this->orders->findForOwner($ownerA, $orderA->id);
        $this->assertSame($orderA->id, $found->id);
        $this->assertSame($storeA->id, $found->store_id);
    }

    public function test_owner_order_list_is_store_scoped(): void
    {
        [$ownerA, $storeA, $productA] = $this->seedPublishedProduct(1000, 10, 'List A');
        [$ownerB, $storeB, $productB] = $this->seedPublishedProduct(1000, 10, 'List B');
        $customer = User::factory()->customer()->create();

        $this->carts->addItem($customer, $storeA, $productA->id, 1);
        $orderA = $this->orders->checkout($customer, $storeA);

        $this->carts->addItem($customer, $storeB, $productB->id, 1);
        $this->orders->checkout($customer, $storeB);

        $list = $this->orders->listForOwner($ownerA);
        $this->assertCount(1, $list);
        $this->assertSame($orderA->id, $list->first()->id);
    }

    public function test_open_order_limit_and_status_transition(): void
    {
        [$owner, $store, $product] = $this->seedPublishedProduct(1000, 50);
        $customer = User::factory()->customer()->create();

        $this->bindings->bindPlatform('customer.max_open_orders', 1);

        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);

        $this->carts->addItem($customer, $store, $product->id, 1);
        try {
            $this->orders->checkout($customer, $store);
            $this->fail('Expected ValidationException for open order limit');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('order', $e->errors());
        }

        $updated = $this->orders->transitionStatus($owner, $order, OrderStatus::Completed);
        $this->assertSame(OrderStatus::Completed, $updated->status);

        $this->orders->checkout($customer, $store);
        $this->assertSame(2, Order::query()->where('store_id', $store->id)->count());
    }

    public function test_suspended_store_blocks_checkout_when_policy_enabled(): void
    {
        [$owner, $store, $product] = $this->seedPublishedProduct(1000, 5);
        $customer = User::factory()->customer()->create();
        $this->carts->addItem($customer, $store, $product->id, 1);

        $store->status = StoreStatus::Suspended;
        $store->save();

        try {
            $this->orders->checkout($customer, $store->fresh());
            $this->fail('Expected ValidationException for suspended checkout');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('store', $e->errors());
        }
    }

    public function test_non_customer_cannot_use_cart(): void
    {
        [$owner, $store, $product] = $this->seedPublishedProduct(1000, 5);

        try {
            $this->carts->addItem($owner, $store, $product->id, 1);
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
    }

    public function test_owner_orders_http_and_customer_cart_http(): void
    {
        [$owner, $store, $product] = $this->seedPublishedProduct(5000, 5);
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)
            ->post(route('customer.cart.items.store', $store), [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertRedirect(route('customer.cart.show', $store));

        $this->actingAs($customer)
            ->get(route('customer.cart.show', $store))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('customer.cart.checkout.summary', $store))
            ->assertOk();

        $this->actingAs($customer)
            ->post(route('customer.cart.checkout', $store), ['notes' => 'HTTP'])
            ->assertRedirect(route('customer.cart.show', $store));

        $order = Order::query()->where('store_id', $store->id)->first();
        $this->assertNotNull($order);

        $this->actingAs($owner)
            ->get(route('store.orders.index'))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('store.orders.show', $order))
            ->assertOk();

        $otherOwner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($otherOwner, 'Other');
        $this->actingAs($otherOwner)
            ->get(route('store.orders.show', $order))
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: \App\Models\Store, 2: Product}
     */
    private function seedPublishedProduct(int $price, int $stock, string $storeName = 'Shop'): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, $storeName);
        $store->status = StoreStatus::Active;
        $store->save();

        $product = $this->catalog->create($owner, [
            'name' => 'Item '.$price,
            'slug' => 'item-'.$price.'-'.uniqid(),
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => $price,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => $stock,
        ]);

        $product = $this->catalog->publish($owner, $product);
        $this->assertSame(ProductStatus::Published, $product->status);

        $this->shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);

        return [$owner, $store->fresh(), $product];
    }
}
