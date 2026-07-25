<?php

namespace Tests\Feature\Payments;

use App\Billing\StoreSubscriptionService;
use App\Billing\SubscriptionPlanService;
use App\Catalog\ProductCatalogService;
use App\Commerce\CartService;
use App\Commerce\OrderService;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StoreStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PlatformCardToCardSetting;
use App\Models\Store;
use App\Models\StoreEntitlement;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Payments\CardToCardDestination;
use App\Payments\PaymentService;
use App\Rules\RuleBindingService;
use App\Shipping\ShippingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CardToCardDestinationTest extends TestCase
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
    }

    public function test_owner_can_save_valid_store_card_destination(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $store = $this->stores->createForOwner($owner, 'Card Shop');

        $this->actingAs($owner)
            ->post(route('owner.settings.update'), [
                'payment_card_to_card' => '1',
                'payment_online_gateway' => '1',
                'card_to_card_number' => '6037-9911-2233-4455',
                'card_to_card_holder_name' => 'Ali Rezaei',
                'card_to_card_instructions' => 'Please mention order number',
            ])
            ->assertRedirect(route('owner.settings.edit'));

        $store->refresh();
        $this->assertSame('6037991122334455', $store->card_to_card_number);
        $this->assertSame('Ali Rezaei', $store->card_to_card_holder_name);
        $this->assertSame('Please mention order number', $store->card_to_card_instructions);
    }

    public function test_owner_settings_reject_invalid_card_number(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Bad Card Shop');

        $this->actingAs($owner)
            ->from(route('owner.settings.edit'))
            ->post(route('owner.settings.update'), [
                'payment_card_to_card' => '1',
                'card_to_card_number' => '1234',
                'card_to_card_holder_name' => 'Ali',
            ])
            ->assertRedirect(route('owner.settings.edit'))
            ->assertSessionHasErrors('card_to_card_number');
    }

    public function test_persian_digits_are_normalized_for_store_card(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $store = $this->stores->createForOwner($owner, 'Fa Digits Shop');

        $this->actingAs($owner)
            ->post(route('owner.settings.update'), [
                'payment_card_to_card' => '1',
                'card_to_card_number' => '۶۰۳۷۹۹۱۱۲۲۳۳۴۴۵۵',
                'card_to_card_holder_name' => 'فروشگاه',
            ])
            ->assertRedirect(route('owner.settings.edit'));

        $this->assertSame('6037991122334455', $store->fresh()->card_to_card_number);
    }

    public function test_customer_payment_payload_includes_store_destination_snapshot(): void
    {
        [$store, $order, $customer] = $this->seedPayableOrder('6037991122334455', 'Shop Owner');
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::CardToCard);

        $payload = $payment->toPayload();
        $this->assertSame('6037991122334455', $payload['destination']['card_number']);
        $this->assertSame('Shop Owner', $payload['destination']['card_holder_name']);
        $this->assertSame('6037 9911 2233 4455', $payload['destination']['card_number_display']);
        $this->assertSame('store', $payment->destination_snapshot['source']);
    }

    public function test_tenant_isolation_keeps_destination_per_store(): void
    {
        [$storeA, $orderA, $customerA] = $this->seedPayableOrder('6037991111111111', 'Store A');
        [$storeB, $orderB, $customerB] = $this->seedPayableOrder('6037992222222222', 'Store B');

        $paymentA = $this->payments->createForOrder($customerA, $orderA, PaymentMethod::CardToCard);
        $paymentB = $this->payments->createForOrder($customerB, $orderB, PaymentMethod::CardToCard);

        $this->assertSame('6037991111111111', $paymentA->destination_snapshot['card_number']);
        $this->assertSame('6037992222222222', $paymentB->destination_snapshot['card_number']);
        $this->assertNotSame($storeA->id, $storeB->id);
    }

    public function test_store_card_change_does_not_mutate_existing_payment_snapshot(): void
    {
        [$store, $order, $customer] = $this->seedPayableOrder('6037991122334455', 'Original Holder');
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::CardToCard);
        $original = $payment->destination_snapshot;

        $this->configureStoreCardDestination($store, '6219869988776655', 'New Holder', 'Updated');

        $payment->refresh();
        $this->assertSame($original['card_number'], $payment->destination_snapshot['card_number']);
        $this->assertSame($original['card_holder_name'], $payment->destination_snapshot['card_holder_name']);
        $this->assertSame('6219869988776655', $store->fresh()->card_to_card_number);
    }

    public function test_receipt_is_required_for_card_to_card_evidence(): void
    {
        [, $order, $customer] = $this->seedPayableOrder();
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::CardToCard);

        try {
            $this->payments->submitCardToCardEvidence($customer, $payment, [
                'payer_name' => 'Buyer',
                'transfer_reference' => 'TRX-1',
                'transferred_at' => now()->toIso8601String(),
            ], null);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('receipt', $e->errors());
        }

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_card_to_card_blocked_without_store_destination(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'No Card');
        $store->status = StoreStatus::Active;
        $store->save();
        $this->shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);
        $product = $this->catalog->create($owner, [
            'name' => 'Item',
            'slug' => 'item-'.uniqid(),
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 10000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 5,
        ]);
        $product = $this->catalog->publish($owner, $product);
        $customer = User::factory()->customer()->create();
        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);

        try {
            $this->payments->createForOrder($customer, $order, PaymentMethod::CardToCard);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('method', $e->errors());
        }
    }

    public function test_aura_card_is_snapshotted_on_subscription_payment(): void
    {
        $admin = User::factory()->platformAdmin()->create(['email_verified_at' => now()]);
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $store = $this->stores->createForOwner($owner, 'Sub Dest');
        $plan = $this->createPublishedPlan($admin, 'ctc-aura', ['digital_delivery']);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['ctc-aura']);
        $pending = $this->subscriptions->selectPlan($owner, $plan);

        $this->actingAs($admin)
            ->post(route('platform.card-to-card.update'), [
                'card_to_card_number' => '۶۲۱۹۸۶۱۰۲۰۳۰۴۰۵۰',
                'card_to_card_holder_name' => 'Aura Platform',
                'card_to_card_instructions' => 'Pay subscription fee',
            ])
            ->assertRedirect(route('platform.card-to-card.edit'));

        $payment = $this->payments->createForSubscription(
            $owner,
            $pending,
            PaymentMethod::CardToCard,
            'sub-aura-1',
        );

        $this->assertSame('6219861020304050', $payment->destination_snapshot['card_number']);
        $this->assertSame('platform', $payment->destination_snapshot['source']);
        $this->assertSame('Aura Platform', $payment->toPayload()['destination']['card_holder_name']);

        PlatformCardToCardSetting::upsertDestination([
            'card_number' => '5022291122334455',
            'card_holder_name' => 'Changed Aura',
            'instructions' => 'new',
        ]);
        $this->assertSame('6219861020304050', $payment->fresh()->destination_snapshot['card_number']);

        $receipt = UploadedFile::fake()->create('sub.pdf', 30, 'application/pdf');
        $this->payments->submitCardToCardEvidence($owner, $payment, [
            'payer_name' => 'Owner',
            'transfer_reference' => 'SUB-AURA',
            'transferred_at' => now()->toIso8601String(),
        ], $receipt);
        $this->payments->approveManualPayment($admin, $payment->fresh());

        $this->assertSame(SubscriptionStatus::Active, $pending->fresh()->status);
        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', 'digital_delivery')
                ->count(),
        );

        $this->payments->approveManualPayment($admin, $payment->fresh());
        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', 'digital_delivery')
                ->count(),
        );
    }

    public function test_order_paid_idempotent_after_manual_approval(): void
    {
        [$store, $order, $customer] = $this->seedPayableOrder();
        $admin = User::factory()->platformAdmin()->create();
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::CardToCard);
        $receipt = UploadedFile::fake()->create('ok.jpg', 20, 'image/jpeg');
        $payment = $this->payments->submitCardToCardEvidence($customer, $payment, [
            'payer_name' => 'Buyer',
            'transfer_reference' => 'TRX-IDEM',
            'transferred_at' => now()->toIso8601String(),
        ], $receipt);

        $this->payments->approveManualPayment($admin, $payment);
        $this->payments->approveManualPayment($admin, $payment->fresh());

        $this->assertSame(
            1,
            Payment::query()
                ->where('store_id', $store->id)
                ->where('status', PaymentStatus::Succeeded)
                ->count(),
        );
        $this->assertSame('paid', $order->fresh()->status->value);
    }

    public function test_normalize_digits_helper_accepts_english_and_persian(): void
    {
        $this->assertSame('6037991122334455', CardToCardDestination::normalizeDigits('6037 9911 2233 4455'));
        $this->assertSame('6037991122334455', CardToCardDestination::normalizeDigits('۶۰۳۷۹۹۱۱۲۲۳۳۴۴۵۵'));
        $this->assertTrue(CardToCardDestination::isValidCardNumber('6037991122334455'));
        $this->assertFalse(CardToCardDestination::isValidCardNumber('123'));
    }

    /**
     * @return array{0:Store,1:Order,2:User}
     */
    private function seedPayableOrder(
        string $cardNumber = '6037991122334455',
        string $holder = 'Store Card Holder',
    ): array {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Dest Shop '.uniqid());
        $store->status = StoreStatus::Active;
        $store->save();
        $this->configureStoreCardDestination($store, $cardNumber, $holder);
        $this->shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);
        $product = $this->catalog->create($owner, [
            'name' => 'Dest Item',
            'slug' => 'dest-'.uniqid(),
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 15000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 10,
        ]);
        $product = $this->catalog->publish($owner, $product);
        $customer = User::factory()->customer()->create();
        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);

        return [$store->fresh(), $order, $customer];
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
