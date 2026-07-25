<?php

namespace Tests\Feature\Payments;

use App\Billing\StoreSubscriptionService;
use App\Billing\SubscriptionPlanService;
use App\Catalog\ProductCatalogService;
use App\Commerce\CartService;
use App\Commerce\OrderService;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StoreStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreEntitlement;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Payments\FakePaymentGateway;
use App\Payments\PaymentGateway;
use App\Payments\PaymentService;
use App\Rules\RuleBindingService;
use App\Shipping\ShippingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentFoundationTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    private CartService $carts;

    private OrderService $orders;

    private PaymentService $payments;

    private StoreSubscriptionService $subscriptions;

    private SubscriptionPlanService $plans;

    private RuleBindingService $bindings;

    private ShippingService $shipping;

    private FakePaymentGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        Storage::fake('local');

        $this->stores = app(StoreProvisioningService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->carts = app(CartService::class);
        $this->orders = app(OrderService::class);
        $this->payments = app(PaymentService::class);
        $this->subscriptions = app(StoreSubscriptionService::class);
        $this->plans = app(SubscriptionPlanService::class);
        $this->bindings = app(RuleBindingService::class);
        $this->shipping = app(ShippingService::class);

        $gateway = app(PaymentGateway::class);
        $this->assertInstanceOf(FakePaymentGateway::class, $gateway);
        $this->gateway = $gateway;
    }

    public function test_order_card_to_card_flow_with_admin_approval(): void
    {
        [$owner, $store, $order, $customer] = $this->seedOrder(25000);
        $admin = User::factory()->platformAdmin()->create();

        $payment = $this->payments->createForOrder(
            $customer,
            $order,
            PaymentMethod::CardToCard,
            'ord-ctc-1',
        );

        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame(25000, $payment->amount_minor);
        $this->assertSame('IRR', $payment->currency);
        $this->assertSame(OrderStatus::AwaitingPayment, $order->fresh()->status);

        $receipt = UploadedFile::fake()->create('receipt.jpg', 80, 'image/jpeg');
        $payment = $this->payments->submitCardToCardEvidence($customer, $payment, [
            'payer_name' => 'Ali Customer',
            'transfer_reference' => 'TRX-100',
            'transferred_at' => now()->toIso8601String(),
        ], $receipt);

        $this->assertSame(PaymentStatus::AwaitingReview, $payment->status);
        $this->assertNotNull($payment->receipt_path);
        Storage::disk('local')->assertExists($payment->receipt_path);

        $approved = $this->payments->approveManualPayment($admin, $payment);
        $this->assertSame(PaymentStatus::Succeeded, $approved->status);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);

        $again = $this->payments->approveManualPayment($admin, $approved);
        $this->assertSame(PaymentStatus::Succeeded, $again->status);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_order_online_gateway_succeeds_via_fake_gateway(): void
    {
        [, , $order, $customer] = $this->seedOrder(40000);

        $payment = $this->payments->createForOrder(
            $customer,
            $order,
            PaymentMethod::OnlineGateway,
            'ord-online-1',
        );

        $this->assertSame(PaymentStatus::Succeeded, $payment->status);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertNotEmpty($this->gateway->charges);
        $this->assertSame(40000, $payment->amount_minor);

        $dup = $this->payments->markTrustedGatewayResult($customer, $payment, true, [
            'gateway_reference' => $payment->gateway_reference,
            'amount_minor' => 40000,
            'currency' => 'IRR',
        ]);
        $this->assertSame(PaymentStatus::Succeeded, $dup->status);
        $this->assertSame(1, Order::query()->where('status', OrderStatus::Paid)->whereKey($order->id)->count());
    }

    public function test_subscription_payment_activates_and_is_idempotent(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Sub Pay');
        $plan = $this->createPublishedPlan($admin, 'starter', ['digital_delivery']);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter']);
        $pending = $this->subscriptions->selectPlan($owner, $plan);

        $payment = $this->payments->createForSubscription(
            $owner,
            $pending,
            PaymentMethod::OnlineGateway,
            'sub-online-1',
        );

        $this->assertSame(PaymentStatus::Succeeded, $payment->status);
        $this->assertSame(50000, $payment->amount_minor);
        $this->assertSame(SubscriptionStatus::Active, $pending->fresh()->status);
        $this->assertSame(
            StoreSubscriptionService::SOURCE_PAYMENT_SERVICE,
            $pending->fresh()->meta['activation_source'] ?? null,
        );
        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', 'digital_delivery')
                ->count(),
        );

        $this->payments->markTrustedGatewayResult($owner, $payment, true, [
            'gateway_reference' => $payment->gateway_reference,
            'amount_minor' => 50000,
            'currency' => 'IRR',
        ]);
        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', 'digital_delivery')
                ->count(),
        );
    }

    public function test_subscription_card_to_card_pending_grants_nothing_until_approval(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Sub CTC');
        $plan = $this->createPublishedPlan($admin, 'starter', ['digital_delivery']);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter']);
        $pending = $this->subscriptions->selectPlan($owner, $plan);
        $this->configurePlatformCardDestination();

        $payment = $this->payments->createForSubscription(
            $owner,
            $pending,
            PaymentMethod::CardToCard,
        );
        $receipt = UploadedFile::fake()->create('sub-receipt.jpg', 40, 'image/jpeg');
        $this->payments->submitCardToCardEvidence($owner, $payment, [
            'payer_name' => 'Owner',
            'transfer_reference' => 'SUB-1',
            'transferred_at' => now()->toIso8601String(),
        ], $receipt);

        $this->assertSame(SubscriptionStatus::Pending, $pending->fresh()->status);
        $this->assertSame(0, StoreEntitlement::query()->where('store_id', $store->id)->count());

        $this->payments->approveManualPayment($admin, $payment->fresh());
        $this->assertSame(SubscriptionStatus::Active, $pending->fresh()->status);
        $this->assertGreaterThan(0, StoreEntitlement::query()->where('store_id', $store->id)->count());
    }

    public function test_idempotency_key_returns_same_payment(): void
    {
        [, , $order, $customer] = $this->seedOrder(10000);

        $first = $this->payments->createForOrder(
            $customer,
            $order,
            PaymentMethod::CardToCard,
            'same-key',
        );
        $second = $this->payments->createForOrder(
            $customer,
            $order,
            PaymentMethod::CardToCard,
            'same-key',
        );

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Payment::query()->where('store_id', $order->store_id)->count());
    }

    public function test_idempotency_key_rejects_parameter_mismatch(): void
    {
        [, $store, $order, $customer] = $this->seedOrder(10000);
        $this->payments->createForOrder($customer, $order, PaymentMethod::CardToCard, 'key-a');

        $other = $this->seedPublishedProduct($store, 5000);
        $this->carts->addItem($customer, $store, $other->id, 1);
        $order2 = $this->orders->checkout($customer, $store);

        try {
            $this->payments->createForOrder($customer, $order2, PaymentMethod::CardToCard, 'key-a');
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('idempotency_key', $e->errors());
        }
    }

    public function test_tenant_isolation_and_amount_tampering_guards(): void
    {
        [, $storeA, $orderA, $customerA] = $this->seedOrder(12000);
        [, $storeB, $orderB, $customerB] = $this->seedOrder(99000);

        $paymentA = $this->payments->createForOrder($customerA, $orderA, PaymentMethod::CardToCard);

        try {
            $this->payments->createForOrder($customerB, $orderA, PaymentMethod::CardToCard);
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        try {
            $this->payments->findForPayer($customerB, $paymentA->public_reference);
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $ownerB = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($ownerB, 'Other');
        try {
            $this->payments->findForStoreOwner($ownerB, $paymentA->public_reference);
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $this->assertSame(12000, $paymentA->amount_minor);
        $this->assertNotSame($storeA->id, $storeB->id);
        $this->assertSame(99000, $orderB->total_amount);
    }

    public function test_gateway_amount_mismatch_rejected(): void
    {
        [, , $order, $customer] = $this->seedOrder(15000);
        $this->gateway->autoSucceed = false;
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::OnlineGateway);
        $this->assertSame(PaymentStatus::Processing, $payment->status);

        try {
            $this->payments->markTrustedGatewayResult($customer, $payment, true, [
                'gateway_reference' => 'fake-x',
                'amount_minor' => 1,
                'currency' => 'IRR',
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }
    }

    public function test_unknown_callback_rejected_and_non_admin_cannot_review(): void
    {
        [, , $order, $customer] = $this->seedOrder(8000);
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::CardToCard);
        $this->payments->submitCardToCardEvidence($customer, $payment, [
            'payer_name' => 'A',
            'transfer_reference' => 'B',
            'transferred_at' => now()->toIso8601String(),
        ], UploadedFile::fake()->create('slip.jpg', 20, 'image/jpeg'));

        try {
            $this->payments->handleGatewayCallback($customer, [
                'public_reference' => 'PAY-UNKNOWN',
                'gateway_reference' => 'fake-x',
                'amount_minor' => 8000,
                'currency' => 'IRR',
                'status' => 'succeeded',
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('callback', $e->errors());
        }

        $owner = User::factory()->storeOwner()->create();
        try {
            $this->payments->approveManualPayment($owner, $payment->fresh());
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $admin = User::factory()->platformAdmin()->create();
        $this->actingAs($admin)->get(route('platform.payments.index'))->assertOk();
        $this->actingAs($customer)->get(route('platform.payments.index'))->assertForbidden();
        $this->actingAs($customer)
            ->get(route('payments.show', $payment->public_reference))
            ->assertOk();
        $this->actingAs($customer)
            ->get(route('orders.pay', $order))
            ->assertOk();
    }

    public function test_receipt_stored_privately_not_public_disk(): void
    {
        [, , $order, $customer] = $this->seedOrder(5000);
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::CardToCard);
        $file = UploadedFile::fake()->create('slip.pdf', 100, 'application/pdf');
        $payment = $this->payments->submitCardToCardEvidence($customer, $payment, [
            'payer_name' => 'P',
            'transfer_reference' => 'R',
            'transferred_at' => now()->toIso8601String(),
        ], $file);

        $path = $payment->receipt_path;
        $this->assertNotNull($path);
        $this->assertStringContainsString('stores/'.$payment->store_id.'/payments/'.$payment->id.'/receipts/', $path);
        Storage::disk('local')->assertExists($path);
        $this->assertFalse(Storage::disk('public')->exists($path));
    }

    public function test_reject_manual_payment_does_not_pay_order(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        [, , $order, $customer] = $this->seedOrder(7000);
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::CardToCard);
        $this->payments->submitCardToCardEvidence($customer, $payment, [
            'payer_name' => 'P',
            'transfer_reference' => 'R',
            'transferred_at' => now()->toIso8601String(),
        ], UploadedFile::fake()->create('bad.jpg', 20, 'image/jpeg'));

        $failed = $this->payments->rejectManualPayment($admin, $payment->fresh(), 'Bad slip');
        $this->assertSame(PaymentStatus::Failed, $failed->status);
        $this->assertSame('Bad slip', $failed->failure_reason);
        $this->assertSame(OrderStatus::AwaitingPayment, $order->fresh()->status);
    }

    /**
     * @return array{0:User,1:Store,2:Order,3:User}
     */
    private function seedOrder(int $unitPrice): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Pay Store '.uniqid());
        $store->status = StoreStatus::Active;
        $store->save();
        $this->configureStoreCardDestination($store);
        $this->shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);
        $product = $this->seedPublishedProduct($store, $unitPrice);
        $customer = User::factory()->customer()->create();
        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);

        return [$owner, $store, $order, $customer];
    }

    private function seedPublishedProduct(Store $store, int $price): Product
    {
        $owner = $store->owner;
        $product = $this->catalog->create($owner, [
            'name' => 'Item '.$price,
            'slug' => 'item-'.$price.'-'.uniqid(),
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => $price,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 20,
        ]);

        return $this->catalog->publish($owner, $product);
    }

    /**
     * @param  list<string>  $featureKeys
     */
    private function createPublishedPlan(User $admin, string $slug, array $featureKeys): SubscriptionPlan
    {
        $plan = $this->plans->create($admin, [
            'name' => ucfirst($slug),
            'slug' => $slug,
            'billing_period' => 'monthly',
            'price_minor' => 50000,
            'currency' => 'IRR',
            'trial_days' => 0,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => $featureKeys,
                'rule_keys' => [],
            ],
        ]);

        return $this->plans->publish($admin, $plan);
    }
}
