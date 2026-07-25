<?php

namespace Tests\Feature\Telegram;

use App\Billing\StoreSubscriptionService;
use App\Billing\StoreTrialService;
use App\Billing\SubscriptionPlanService;
use App\Catalog\ProductCatalogService;
use App\Commerce\CartService;
use App\Commerce\OrderService;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StoreStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TrialStatus;
use App\Jobs\SendTelegramOperationalNotification;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\StoreTrial;
use App\Models\SubscriptionPlan;
use App\Models\TelegramChatLink;
use App\Models\TelegramNotificationDelivery;
use App\Models\User;
use App\Payments\PaymentService;
use App\Rules\RuleBindingService;
use App\Shipping\ShippingService;
use App\Telegram\TelegramBotConnectionService;
use App\Telegram\TelegramOperationalEventPublisher;
use App\Telegram\TelegramOperationalEventType;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TelegramOperationalEventsWireTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    private CartService $carts;

    private OrderService $orders;

    private PaymentService $payments;

    private StoreSubscriptionService $subscriptions;

    private StoreTrialService $trials;

    private SubscriptionPlanService $plans;

    private TelegramBotConnectionService $bots;

    private TelegramOperationalEventPublisher $publisher;

    private ShippingService $shipping;

    private RuleBindingService $bindings;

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
        $this->trials = app(StoreTrialService::class);
        $this->plans = app(SubscriptionPlanService::class);
        $this->bots = app(TelegramBotConnectionService::class);
        $this->publisher = app(TelegramOperationalEventPublisher::class);
        $this->shipping = app(ShippingService::class);
        $this->bindings = app(RuleBindingService::class);

        $this->bindings->bindPlatform('customer.max_open_orders', 50);
    }

    public function test_successful_checkout_enqueues_order_new_for_owner(): void
    {
        [$owner, $store, $customer] = $this->seedStoreWithOwnerLink();
        $product = $this->publishProduct($owner, 12000);
        $this->carts->addItem($customer, $store, $product->id, 1);

        $order = $this->orders->checkout($customer, $store);

        $key = sprintf('tg:order_new:%d:%d:%d', $store->id, $order->id, $owner->id);
        $delivery = TelegramNotificationDelivery::query()->where('idempotency_key', $key)->first();
        $this->assertNotNull($delivery);
        $this->assertSame(TelegramOperationalEventType::ORDER_NEW, $delivery->event_type);
        $this->assertSame((int) $owner->id, (int) $delivery->user_id);
        $this->assertSame((int) $store->id, (int) $delivery->store_id);
        $this->assertContains($delivery->status, ['pending', 'sent']);
        $this->assertGreaterThan(0, $owner->fresh()->notifications()->count());
    }

    public function test_duplicate_order_new_dispatch_does_not_duplicate_delivery(): void
    {
        [$owner, $store, $customer] = $this->seedStoreWithOwnerLink();
        $product = $this->publishProduct($owner, 9000);
        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);

        $this->publisher->publishOrderNew($order);
        $this->publisher->publishOrderNew($order);

        $key = sprintf('tg:order_new:%d:%d:%d', $store->id, $order->id, $owner->id);
        $this->assertSame(1, TelegramNotificationDelivery::query()->where('idempotency_key', $key)->count());
        $this->assertSame(1, TelegramNotificationDelivery::query()->where('event_type', TelegramOperationalEventType::ORDER_NEW)->count());
    }

    public function test_successful_status_transition_enqueues_order_status_for_customer(): void
    {
        [$owner, $store, $customer] = $this->seedStoreWithOwnerLink();
        $this->linkCustomer($store, $customer, 80002);
        $product = $this->publishProduct($owner, 5000);
        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);

        TelegramNotificationDelivery::query()->delete();

        $updated = $this->orders->transitionStatus($owner, $order, OrderStatus::Processing);

        $key = sprintf(
            'tg:order_status:%d:%d:%s:%d',
            $store->id,
            $updated->id,
            OrderStatus::Processing->value,
            $customer->id,
        );
        $delivery = TelegramNotificationDelivery::query()->where('idempotency_key', $key)->first();
        $this->assertNotNull($delivery);
        $this->assertSame(TelegramOperationalEventType::ORDER_STATUS, $delivery->event_type);
        $this->assertSame((int) $customer->id, (int) $delivery->user_id);
    }

    public function test_same_status_transition_does_not_enqueue(): void
    {
        [$owner, $store, $customer] = $this->seedStoreWithOwnerLink();
        $this->linkCustomer($store, $customer, 80003);
        $product = $this->publishProduct($owner, 5000);
        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);
        TelegramNotificationDelivery::query()->delete();

        $this->orders->transitionStatus($owner, $order, $order->status);

        $this->assertSame(0, TelegramNotificationDelivery::query()
            ->where('event_type', TelegramOperationalEventType::ORDER_STATUS)
            ->count());
    }

    public function test_invalid_status_transition_does_not_enqueue(): void
    {
        [$owner, $store, $customer] = $this->seedStoreWithOwnerLink();
        $this->linkCustomer($store, $customer, 80004);
        $product = $this->publishProduct($owner, 5000);
        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);
        $this->orders->transitionStatus($owner, $order, OrderStatus::Completed);
        TelegramNotificationDelivery::query()->delete();

        try {
            $this->orders->transitionStatus($owner, $order->fresh(), OrderStatus::Processing);
            $this->fail('Expected ValidationException');
        } catch (ValidationException) {
            // expected
        }

        $this->assertSame(0, TelegramNotificationDelivery::query()
            ->where('event_type', TelegramOperationalEventType::ORDER_STATUS)
            ->count());
    }

    public function test_payment_success_enqueues_payment_outcome_for_customer(): void
    {
        [$owner, $store, $customer, $order] = $this->seedCheckoutReady();
        $this->linkCustomer($store, $customer, 80005);
        TelegramNotificationDelivery::query()->delete();
        $beforeNotes = $customer->fresh()->notifications()->count();

        $admin = User::factory()->platformAdmin()->create();
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::CardToCard, 'tg-pay-ok');
        $receipt = UploadedFile::fake()->create('receipt.jpg', 40, 'image/jpeg');
        $payment = $this->payments->submitCardToCardEvidence($customer, $payment, [
            'payer_name' => 'Buyer',
            'transfer_reference' => 'TRX-TG-1',
            'transferred_at' => now()->toIso8601String(),
        ], $receipt);
        $approved = $this->payments->approveManualPayment($admin, $payment);

        $key = sprintf(
            'tg:payment:%d:%d:%s:%d',
            $store->id,
            $approved->id,
            PaymentStatus::Succeeded->value,
            $customer->id,
        );
        $delivery = TelegramNotificationDelivery::query()->where('idempotency_key', $key)->first();
        $this->assertNotNull($delivery);
        $this->assertSame(TelegramOperationalEventType::PAYMENT_OUTCOME, $delivery->event_type);
        $this->assertSame((int) $customer->id, (int) $delivery->user_id);
        $this->assertGreaterThan($beforeNotes, $customer->fresh()->notifications()->count());
    }

    public function test_payment_failure_enqueues_payment_outcome_for_customer(): void
    {
        [$owner, $store, $customer, $order] = $this->seedCheckoutReady();
        $this->linkCustomer($store, $customer, 80006);
        TelegramNotificationDelivery::query()->delete();
        $beforeNotes = $customer->fresh()->notifications()->count();

        $admin = User::factory()->platformAdmin()->create();
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::CardToCard, 'tg-pay-fail');
        $receipt = UploadedFile::fake()->create('receipt.jpg', 40, 'image/jpeg');
        $payment = $this->payments->submitCardToCardEvidence($customer, $payment, [
            'payer_name' => 'Buyer',
            'transfer_reference' => 'TRX-TG-2',
            'transferred_at' => now()->toIso8601String(),
        ], $receipt);
        $failed = $this->payments->rejectManualPayment($admin, $payment, 'Not matching');

        $key = sprintf(
            'tg:payment:%d:%d:%s:%d',
            $store->id,
            $failed->id,
            PaymentStatus::Failed->value,
            $customer->id,
        );
        $this->assertNotNull(TelegramNotificationDelivery::query()->where('idempotency_key', $key)->first());
        $this->assertGreaterThan($beforeNotes, $customer->fresh()->notifications()->count());
    }

    public function test_subscription_payment_does_not_enqueue_payment_outcome(): void
    {
        [$owner, $store] = $this->seedStoreWithOwnerLink();
        $admin = User::factory()->platformAdmin()->create();
        $plan = $this->createPublishedPlan($admin, 'tg-sub-pay', []);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['tg-sub-pay']);
        $subscription = $this->subscriptions->selectPlan($owner, $plan);
        TelegramNotificationDelivery::query()->delete();

        $this->configurePlatformCardDestination();
        $payment = $this->payments->createForSubscription($owner, $subscription, PaymentMethod::CardToCard, 'tg-sub-ctc');
        $receipt = UploadedFile::fake()->create('sub.jpg', 40, 'image/jpeg');
        $payment = $this->payments->submitCardToCardEvidence($owner, $payment, [
            'payer_name' => 'Owner',
            'transfer_reference' => 'TRX-SUB',
            'transferred_at' => now()->toIso8601String(),
        ], $receipt);
        $this->payments->approveManualPayment($admin, $payment);

        $this->assertSame(0, TelegramNotificationDelivery::query()
            ->where('event_type', TelegramOperationalEventType::PAYMENT_OUTCOME)
            ->count());
    }

    public function test_subscription_warning_events_enqueue_billing_warning(): void
    {
        [$owner, $store] = $this->seedStoreWithOwnerLink();
        $admin = User::factory()->platformAdmin()->create();
        $plan = $this->createPublishedPlan($admin, 'tg-sub-warn', []);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['tg-sub-warn', 'tg-sub-exp']);
        $subscription = $this->subscriptions->selectPlan($owner, $plan);
        $subscription = $this->subscriptions->activate(
            $admin,
            $subscription,
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
        );
        TelegramNotificationDelivery::query()->delete();

        $suspended = $this->subscriptions->suspend($owner, $subscription);
        $keySuspended = sprintf(
            'tg:subscription:%d:%d:suspended:%d',
            $store->id,
            $suspended->id,
            $owner->id,
        );
        $this->assertNotNull(TelegramNotificationDelivery::query()->where('idempotency_key', $keySuspended)->first());

        $cancelled = $this->subscriptions->cancel($owner, $suspended);
        $keyCancelled = sprintf(
            'tg:subscription:%d:%d:cancelled:%d',
            $store->id,
            $cancelled->id,
            $owner->id,
        );
        $this->assertNotNull(TelegramNotificationDelivery::query()->where('idempotency_key', $keyCancelled)->first());

        $subscription2 = $this->subscriptions->selectPlan($owner, $this->createPublishedPlan($admin, 'tg-sub-exp', []));
        $subscription2 = $this->subscriptions->activate(
            $admin,
            $subscription2,
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
        );
        TelegramNotificationDelivery::query()
            ->where('event_type', TelegramOperationalEventType::BILLING_WARNING)
            ->delete();
        $expired = $this->subscriptions->expire($owner, $subscription2);
        $keyExpired = sprintf(
            'tg:subscription:%d:%d:expired:%d',
            $store->id,
            $expired->id,
            $owner->id,
        );
        $this->assertNotNull(TelegramNotificationDelivery::query()->where('idempotency_key', $keyExpired)->first());
        $this->assertGreaterThan(0, $owner->fresh()->notifications()->count());
    }

    public function test_trial_cancelled_and_expired_enqueue_billing_warning(): void
    {
        [$owner, $store] = $this->seedStoreWithOwnerLink();
        $admin = User::factory()->platformAdmin()->create();
        $this->bindings->bindPlatform('trial.duration_days', 7);
        $this->bindings->bindPlatform('trial.capability_pack', ['digital_delivery']);
        $plan = $this->createPublishedPlan($admin, 'tg-trial', [], trialDays: 7);
        $trial = $this->trials->start($owner, $plan);
        TelegramNotificationDelivery::query()->delete();

        $cancelled = $this->trials->cancel($owner, $trial);
        $keyCancel = sprintf('tg:trial:%d:%d:cancelled:%d', $store->id, $cancelled->id, $owner->id);
        $this->assertNotNull(TelegramNotificationDelivery::query()->where('idempotency_key', $keyCancel)->first());

        $this->trials->resetEligibility($admin, $store);
        $trial2 = $this->trials->start($owner, $this->createPublishedPlan($admin, 'tg-trial-2', [], trialDays: 3));
        $trial2->ends_at = now()->subMinute();
        $trial2->save();
        TelegramNotificationDelivery::query()->where('idempotency_key', 'like', 'tg:trial:%')->delete();

        $this->trials->syncExpiredForStore($store);
        $trial2 = $trial2->fresh();
        $this->assertSame(TrialStatus::Expired, $trial2->status);
        $keyExpired = sprintf('tg:trial:%d:%d:expired:%d', $store->id, $trial2->id, $owner->id);
        $this->assertNotNull(TelegramNotificationDelivery::query()->where('idempotency_key', $keyExpired)->first());
    }

    public function test_activated_and_started_do_not_enqueue_billing_warning(): void
    {
        [$owner, $store] = $this->seedStoreWithOwnerLink();
        $admin = User::factory()->platformAdmin()->create();
        $this->bindings->bindPlatform('trial.duration_days', 5);
        $this->bindings->bindPlatform('trial.capability_pack', ['digital_delivery']);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['tg-act']);
        $plan = $this->createPublishedPlan($admin, 'tg-no-warn', [], trialDays: 5);

        $trial = $this->trials->start($owner, $plan);
        $this->assertSame(0, TelegramNotificationDelivery::query()
            ->where('event_type', TelegramOperationalEventType::BILLING_WARNING)
            ->where('reference_type', 'store_trial')
            ->count());

        $this->trials->cancel($owner, $trial);
        TelegramNotificationDelivery::query()->delete();

        $subscription = $this->subscriptions->selectPlan($owner, $this->createPublishedPlan($admin, 'tg-act', []));
        $this->subscriptions->activate(
            $admin,
            $subscription,
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
        );

        $this->assertSame(0, TelegramNotificationDelivery::query()
            ->where('event_type', TelegramOperationalEventType::BILLING_WARNING)
            ->count());
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
    }

    public function test_missing_recipient_does_not_throw_or_deliver(): void
    {
        [$owner, $store, $customer] = $this->seedStoreWithOwnerLink();
        $product = $this->publishProduct($owner, 4000);
        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);
        TelegramNotificationDelivery::query()->delete();
        Queue::fake([SendTelegramOperationalNotification::class]);

        $missingOrder = new Order;
        $missingOrder->id = 987654321;
        $this->publisher->publishOrderStatus($missingOrder);
        $this->publisher->publishOrderNew($missingOrder);

        $missingTrial = new StoreTrial;
        $missingTrial->id = 987654321;
        $this->publisher->publishTrialWarning($missingTrial, 'expired');

        $missingSub = new StoreSubscription;
        $missingSub->id = 987654321;
        $this->publisher->publishSubscriptionWarning($missingSub, 'suspended');

        $this->assertSame(0, TelegramNotificationDelivery::query()->count());
        Queue::assertNotPushed(SendTelegramOperationalNotification::class);
        $this->assertNotNull($order->fresh());
    }

    public function test_tenant_isolation_on_order_new_delivery(): void
    {
        [$ownerA, $storeA, $customer] = $this->seedStoreWithOwnerLink('Iso A', 'iso-a');
        $ownerB = User::factory()->storeOwner()->create();
        $storeB = $this->stores->createForOwner($ownerB, 'Iso B', 'iso-b');
        $storeB->status = StoreStatus::Active;
        $storeB->save();

        $product = $this->publishProduct($ownerA, 7000);
        $this->carts->addItem($customer, $storeA, $product->id, 1);
        $this->orders->checkout($customer, $storeA);

        $delivery = TelegramNotificationDelivery::query()
            ->where('event_type', TelegramOperationalEventType::ORDER_NEW)
            ->first();
        $this->assertNotNull($delivery);
        $this->assertSame((int) $storeA->id, (int) $delivery->store_id);
        $this->assertSame((int) $ownerA->id, (int) $delivery->user_id);
        $this->assertSame(0, TelegramNotificationDelivery::query()
            ->where('store_id', $storeB->id)
            ->where('event_type', TelegramOperationalEventType::ORDER_NEW)
            ->count());
    }

    /**
     * @return array{0: User, 1: Store, 2: User}
     */
    private function seedStoreWithOwnerLink(string $name = 'TG Wire', string $slug = 'tg-wire'): array
    {
        $this->fakeTelegramOk();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, $name, $slug);
        $store->status = StoreStatus::Active;
        $store->save();
        $this->bots->connect($owner, $store, '111000111:AAHtgWireToken_'.substr(md5($slug), 0, 16));
        TelegramChatLink::query()->create([
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'telegram_chat_id' => 80001,
            'telegram_user_id' => 80001,
            'linked_at' => now(),
        ]);
        $this->shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);
        $this->configureStoreCardDestination($store);
        $customer = User::factory()->customer()->create(['name' => 'Wire Customer']);

        return [$owner, $store->fresh(), $customer];
    }

    /**
     * @return array{0: User, 1: Store, 2: User, 3: Order}
     */
    private function seedCheckoutReady(): array
    {
        [$owner, $store, $customer] = $this->seedStoreWithOwnerLink('Pay Wire', 'pay-wire-'.uniqid());
        $product = $this->publishProduct($owner, 15000);
        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);

        return [$owner, $store, $customer, $order];
    }

    private function linkCustomer(Store $store, User $customer, int $chatId): void
    {
        TelegramChatLink::query()->create([
            'store_id' => $store->id,
            'user_id' => $customer->id,
            'telegram_chat_id' => $chatId,
            'telegram_user_id' => $chatId,
            'linked_at' => now(),
        ]);
    }

    private function publishProduct(User $owner, int $price): Product
    {
        $product = $this->catalog->create($owner, [
            'name' => 'TG Item '.$price,
            'slug' => 'tg-item-'.$price.'-'.uniqid(),
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => $price,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 30,
        ]);

        return $this->catalog->publish($owner, $product);
    }

    /**
     * @param  list<string>  $featureKeys
     */
    private function createPublishedPlan(
        User $admin,
        string $slug,
        array $featureKeys,
        int $trialDays = 0,
    ): SubscriptionPlan {
        $plan = $this->plans->create($admin, [
            'name' => ucfirst($slug),
            'slug' => $slug,
            'billing_period' => 'monthly',
            'price_minor' => 50000,
            'currency' => 'IRR',
            'trial_days' => $trialDays,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => $featureKeys,
                'rule_keys' => [],
            ],
        ]);

        return $this->plans->publish($admin, $plan);
    }

    private function fakeTelegramOk(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'getMe')) {
                return Http::response([
                    'ok' => true,
                    'result' => [
                        'id' => 960100 + random_int(1, 900000),
                        'is_bot' => true,
                        'first_name' => 'Wire',
                        'username' => 'wire_ops_bot',
                    ],
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });
    }
}
