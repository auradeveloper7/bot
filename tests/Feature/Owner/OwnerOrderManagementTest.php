<?php

namespace Tests\Feature\Owner;

use App\Catalog\ProductCatalogService;
use App\Commerce\CartService;
use App\Commerce\OrderService;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\StoreMembershipStatus;
use App\Enums\StoreStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\User;
use App\Payments\PaymentService;
use App\Rules\RuleBindingService;
use App\Shipping\ShippingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OwnerOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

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
        $this->carts = app(CartService::class);
        $this->orders = app(OrderService::class);
        $this->shipping = app(ShippingService::class);
    }

    public function test_checkout_decrements_finite_not_unlimited_and_rejects_insufficient(): void
    {
        app(RuleBindingService::class)->bindPlatform('customer.max_open_orders', 20);

        [$owner, $store, $finite] = $this->seedPublishedProduct(1000, 5);
        $customer = User::factory()->customer()->create();

        $this->carts->addItem($customer, $store, $finite->id, 2);
        $finiteOrder = $this->orders->checkout($customer, $store);
        $this->assertSame(3, $finite->fresh()->stock_quantity);
        $this->orders->transitionStatus($owner, $finiteOrder, OrderStatus::Completed);

        $unlimited = $this->publishProduct($owner, [
            'name' => 'Unlimited Item',
            'slug' => 'unlimited-'.uniqid(),
            'stock_mode' => 'unlimited',
            'stock_quantity' => null,
            'base_price' => 500,
        ]);
        $this->assertSame(StockMode::Unlimited, $unlimited->fresh()->stock_mode);

        $this->carts->addItem($customer, $store, $unlimited->id, 3);
        $this->orders->checkout($customer, $store);
        $this->assertNull($unlimited->fresh()->stock_quantity);
        $this->assertSame(3, $finite->fresh()->stock_quantity);

        try {
            $this->carts->addItem($customer, $store, $finite->id, 10);
            $this->fail('Expected stock validation on add');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }
        $this->assertSame(3, $finite->fresh()->stock_quantity);
    }

    public function test_manual_stock_is_validated_but_not_auto_adjusted(): void
    {
        [$owner, $store] = $this->seedStore();
        $manual = $this->publishProduct($owner, [
            'name' => 'Manual',
            'stock_mode' => 'manual',
            'stock_quantity' => 4,
            'base_price' => 1000,
        ]);
        $customer = User::factory()->customer()->create();

        $this->carts->addItem($customer, $store, $manual->id, 2);
        $this->orders->checkout($customer, $store);
        $this->assertSame(4, $manual->fresh()->stock_quantity);

        $order = Order::query()->where('store_id', $store->id)->firstOrFail();
        $this->orders->transitionStatus($owner, $order, OrderStatus::Cancelled);
        $this->assertSame(4, $manual->fresh()->stock_quantity);
    }

    public function test_cancel_restores_finite_once_and_completed_is_terminal(): void
    {
        [$owner, $store, $product] = $this->seedPublishedProduct(1000, 5);
        $customer = User::factory()->customer()->create();

        $this->carts->addItem($customer, $store, $product->id, 2);
        $order = $this->orders->checkout($customer, $store);
        $this->assertSame(3, $product->fresh()->stock_quantity);

        $this->orders->transitionStatus($owner, $order, OrderStatus::Cancelled);
        $this->assertSame(5, $product->fresh()->stock_quantity);

        $again = $this->orders->transitionStatus($owner, $order->fresh(), OrderStatus::Cancelled);
        $this->assertSame(OrderStatus::Cancelled, $again->status);
        $this->assertSame(5, $product->fresh()->stock_quantity);

        try {
            $this->orders->transitionStatus($owner, $order->fresh(), OrderStatus::Processing);
            $this->fail('Expected terminal cancel');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        $this->carts->addItem($customer, $store, $product->id, 1);
        $completed = $this->orders->checkout($customer, $store);
        $this->orders->transitionStatus($owner, $completed, OrderStatus::Completed);
        try {
            $this->orders->transitionStatus($owner, $completed->fresh(), OrderStatus::Cancelled);
            $this->fail('Expected terminal completed');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }
    }

    public function test_owner_cannot_forge_paid_but_payment_service_can(): void
    {
        [$owner, $store, $product] = $this->seedPublishedProduct(2000, 5);
        $customer = User::factory()->customer()->create();
        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);

        try {
            $this->orders->transitionStatus($owner, $order, OrderStatus::Paid);
            $this->fail('Owner must not set paid');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        $payments = app(PaymentService::class);
        $payments->createForOrder($customer, $order, PaymentMethod::OnlineGateway, 'key-1');
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_owner_list_search_filter_sort_pagination_and_isolation(): void
    {
        app(RuleBindingService::class)->bindPlatform('customer.max_open_orders', 100);

        [$ownerA, $storeA, $productA] = $this->seedPublishedProduct(1000, 50, 'finite', 'Store A');
        [$ownerB, $storeB, $productB] = $this->seedPublishedProduct(1000, 50, 'finite', 'Store B');

        $customer = User::factory()->customer()->create([
            'name' => 'Ali Buyer',
            'mobile' => '09121112233',
            'email_verified_at' => now(),
        ]);

        for ($i = 1; $i <= 12; $i++) {
            $this->carts->addItem($customer, $storeA, $productA->id, 1);
            $order = $this->orders->checkout($customer, $storeA);
            // Close most orders so open-limit rules never interfere if platform default is low.
            if ($i < 12) {
                $this->orders->transitionStatus($ownerA, $order, OrderStatus::Completed);
            }
        }

        $this->carts->addItem($customer, $storeB, $productB->id, 1);
        $foreign = $this->orders->checkout($customer, $storeB);

        $open = Order::query()
            ->where('store_id', $storeA->id)
            ->where('status', OrderStatus::Pending->value)
            ->firstOrFail();
        $this->orders->transitionStatus($ownerA, $open, OrderStatus::Processing);

        $this->actingAs($ownerA)
            ->get(route('owner.orders.index', ['per_page' => 10, 'sort' => 'newest']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Owner/Orders/Index')
                ->has('orders', 10)
                ->where('pagination.total', 12)
                ->where('orders.0.can_update_status', true));

        $this->actingAs($ownerA)
            ->get(route('owner.orders.index', ['search' => $open->order_number]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('orders', 1));

        $this->actingAs($ownerA)
            ->get(route('owner.orders.index', ['search' => 'Ali Buyer']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('pagination.total', 12));

        $this->actingAs($ownerA)
            ->get(route('owner.orders.index', ['search' => '09121112233']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('pagination.total', 12));

        $this->actingAs($ownerA)
            ->get(route('owner.orders.index', ['status' => OrderStatus::Processing->value]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('orders', 1));

        $this->actingAs($ownerA)
            ->get(route('owner.orders.index', ['sort' => 'amount_asc', 'per_page' => 50]))
            ->assertOk();

        $this->actingAs($ownerA)
            ->get(route('owner.orders.show', $foreign))
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->get(route('owner.orders.show', $open))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Owner/Orders/Show')
                ->where('order.customer.mobile', '09121112233')
                ->has('allowed_transitions'));
    }

    public function test_payment_status_filter_and_show_payment_summary(): void
    {
        [$owner, $store, $product] = $this->seedPublishedProduct(5000, 5);
        $customer = User::factory()->customer()->create(['email_verified_at' => now()]);
        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);

        Payment::query()->create([
            'public_reference' => 'pay-ref-1',
            'store_id' => $store->id,
            'payer_user_id' => $customer->id,
            'purpose' => PaymentPurpose::StoreOrder,
            'payable_type' => Order::class,
            'payable_id' => $order->id,
            'method' => PaymentMethod::CardToCard,
            'status' => PaymentStatus::Succeeded,
            'amount_minor' => $order->total_amount,
            'currency' => $order->currency,
            'idempotency_key' => 'idem-1',
            'succeeded_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('owner.orders.index', [
                'payment_status' => PaymentStatus::Succeeded->value,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('orders', 1)
                ->where('orders.0.payment_status', 'succeeded'));

        $this->actingAs($owner)
            ->get(route('owner.orders.show', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.payment.status', 'succeeded')
                ->where('order.payment.public_reference', 'pay-ref-1'));
    }

    public function test_customer_denied_and_store_admin_view_only(): void
    {
        [$owner, $store, $product] = $this->seedPublishedProduct(1000, 5);
        $customer = User::factory()->customer()->create(['email_verified_at' => now()]);
        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);

        $this->actingAs($customer)
            ->get(route('owner.orders.index'))
            ->assertForbidden();

        $admin = User::factory()->storeAdmin()->create(['email_verified_at' => now()]);
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $admin->id,
            'status' => StoreMembershipStatus::Active,
        ]);

        $this->actingAs($admin)
            ->get(route('owner.orders.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('orders.0.can_update_status', false));

        $this->actingAs($admin)
            ->post(route('owner.orders.status', $order), ['status' => OrderStatus::Processing->value])
            ->assertForbidden();
    }

    public function test_failed_checkout_does_not_change_stock(): void
    {
        [$owner, $store, $product] = $this->seedPublishedProduct(1000, 2);
        $customer = User::factory()->customer()->create();
        $this->carts->addItem($customer, $store, $product->id, 2);

        DB::table('orders')->insert([
            'store_id' => $store->id,
            'customer_user_id' => $customer->id,
            'order_number' => sprintf('A-%d-%06d', $store->id, 1),
            'status' => OrderStatus::Pending->value,
            'currency' => 'IRR',
            'subtotal_amount' => 1000,
            'total_amount' => 1000,
            'placed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Force nextOrderNumber collision by pre-inserting same sequence target... actually count+1 = 2.
        // Instead force failure via open order limit.
        app(RuleBindingService::class)->bindPlatform('customer.max_open_orders', 1);

        try {
            $this->orders->checkout($customer, $store);
            $this->fail('Expected open order limit');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('order', $e->errors());
        }

        $this->assertSame(2, $product->fresh()->stock_quantity);
    }

    /**
     * @return array{0: User, 1: Store, 2: Product}
     */
    private function seedPublishedProduct(
        int $price,
        int $stock,
        string $stockMode = 'finite',
        string $storeName = 'Shop',
    ): array {
        [$owner, $store] = $this->seedStore($storeName);
        $product = $this->publishProduct($owner, [
            'name' => 'Item '.$price,
            'stock_mode' => $stockMode,
            'stock_quantity' => $stockMode === 'unlimited' ? null : $stock,
            'base_price' => $price,
        ]);

        return [$owner, $store, $product];
    }

    /**
     * @return array{0: User, 1: Store}
     */
    private function seedStore(string $name = 'Shop'): array
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $store = $this->stores->createForOwner($owner, $name);
        $store->status = StoreStatus::Active;
        $store->save();

        $this->shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);

        return [$owner, $store->fresh()];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function publishProduct(User $owner, array $overrides): Product
    {
        $product = $this->catalog->create($owner, array_merge([
            'name' => 'Product',
            'slug' => 'product-'.uniqid(),
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 5,
        ], $overrides));

        $product = $this->catalog->publish($owner, $product);
        $this->assertSame(ProductStatus::Published, $product->status);

        return $product;
    }
}
