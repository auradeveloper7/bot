<?php

namespace Tests\Feature\Notifications;

use App\Billing\StoreSubscriptionService;
use App\Billing\StoreTrialService;
use App\Billing\SubscriptionPlanService;
use App\Catalog\ProductCatalogService;
use App\Commerce\CartService;
use App\Commerce\OrderService;
use App\Enums\NotificationCategory;
use App\Enums\PaymentMethod;
use App\Enums\StoreMembershipStatus;
use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Features\FeatureAssignmentService;
use App\Models\Feature;
use App\Models\StoreMembership;
use App\Models\TelegramBot;
use App\Models\User;
use App\Payments\FakePaymentGateway;
use App\Payments\PaymentGateway;
use App\Payments\PaymentService;
use App\Referral\ReferralService;
use App\Rules\RuleBindingService;
use App\Shipping\ShippingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationFoundationTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    private CartService $carts;

    private OrderService $orders;

    private PaymentService $payments;

    private StoreSubscriptionService $subscriptions;

    private SubscriptionPlanService $plans;

    private StoreTrialService $trials;

    private ReferralService $referrals;

    private FeatureAssignmentService $features;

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
        $this->plans = app(SubscriptionPlanService::class);
        $this->trials = app(StoreTrialService::class);
        $this->referrals = app(ReferralService::class);
        $this->features = app(FeatureAssignmentService::class);
        $this->shipping = app(ShippingService::class);
        $this->bindings = app(RuleBindingService::class);

        $this->assertInstanceOf(FakePaymentGateway::class, app(PaymentGateway::class));
    }

    public function test_users_only_see_own_notifications_and_read_state(): void
    {
        [$owner, $store] = $this->activeStore();
        $admin = User::factory()->storeAdmin()->create();
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $admin->id,
            'status' => StoreMembershipStatus::Active,
        ]);
        $customer = User::factory()->customer()->create();
        $product = $this->publishedPhysical($owner, 5000);

        $this->carts->addItem($customer, $store, $product->id, 1);
        $this->orders->checkout($customer, $store);

        $this->assertGreaterThanOrEqual(1, $owner->fresh()->notifications()->count());
        $this->assertGreaterThanOrEqual(1, $admin->fresh()->notifications()->count());
        $this->assertSame(0, $customer->fresh()->notifications()->count());

        $ownerNote = $owner->fresh()->notifications()->first();
        $this->assertNull($ownerNote->read_at);

        $this->actingAs($owner)->get(route('notifications.index'))->assertOk();
        $this->actingAs($owner)
            ->post(route('notifications.read', $ownerNote->id))
            ->assertRedirect(route('notifications.index'));
        $this->assertNotNull($ownerNote->fresh()->read_at);

        $this->expectException(AuthorizationException::class);
        app(\App\Notifications\NotificationCenterService::class)
            ->markRead($admin, $ownerNote->id);
    }

    public function test_mark_all_read_is_scoped_to_current_user(): void
    {
        [$owner, $store] = $this->activeStore();
        $customer = User::factory()->customer()->create();
        $product = $this->publishedPhysical($owner, 4000);
        $this->carts->addItem($customer, $store, $product->id, 1);
        $this->orders->checkout($customer, $store);

        $otherOwner = User::factory()->storeOwner()->create();
        $otherStore = $this->stores->createForOwner($otherOwner, 'Other');
        $otherStore->status = StoreStatus::Active;
        $otherStore->save();
        $otherProduct = $this->publishedPhysical($otherOwner, 4000);
        $otherCustomer = User::factory()->customer()->create();
        $this->carts->addItem($otherCustomer, $otherStore, $otherProduct->id, 1);
        $this->orders->checkout($otherCustomer, $otherStore);

        $this->actingAs($owner)->post(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $owner->fresh()->unreadNotifications()->count());
        $this->assertGreaterThan(0, $otherOwner->fresh()->unreadNotifications()->count());
    }

    public function test_order_and_payment_and_digital_triggers(): void
    {
        [$owner, $store] = $this->activeStore();
        $customer = User::factory()->customer()->create();
        $feature = Feature::query()->where('key', 'digital_delivery')->firstOrFail();
        $this->features->activateForStore($owner, $store, $feature);

        $product = $this->catalog->create($owner, [
            'name' => 'Ebook',
            'slug' => 'ebook',
            'product_type' => 'digital',
            'product_structure' => 'simple',
            'base_price' => 9000,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
            'requires_shipping' => false,
        ]);
        $this->catalog->publish($owner, $product);

        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);

        $this->assertTrue($this->hasCategory($owner, NotificationCategory::Order));

        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::OnlineGateway);
        $this->payments->startOnlineCharge($customer, $payment);

        $customer->refresh();
        $this->assertTrue($this->hasCategory($customer, NotificationCategory::Payment));
        $this->assertTrue($this->hasCategory($customer, NotificationCategory::DigitalDelivery));
        $this->assertTrue(
            $customer->notifications()
                ->get()
                ->contains(fn (DatabaseNotification $n) => ($n->data['title'] ?? '') === 'Digital files available'),
        );
    }

    public function test_subscription_and_trial_notify_store_owner(): void
    {
        [$owner, $store] = $this->activeStore();
        $platform = User::factory()->platformAdmin()->create();

        $plan = $this->plans->create($platform, [
            'name' => 'Pro',
            'slug' => 'pro-note',
            'billing_period' => 'monthly',
            'price_minor' => 100000,
            'currency' => 'IRR',
            'trial_days' => 3,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => ['digital_delivery'],
                'rule_keys' => [],
            ],
        ]);
        $this->plans->publish($platform, $plan);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['pro-note']);
        $this->bindings->bindPlatform('trial.capability_pack', ['order_notes']);
        $this->bindings->bindPlatform('trial.duration_days', 3);

        $sub = $this->subscriptions->selectPlan($owner, $plan);
        $this->subscriptions->activate($platform, $sub, StoreSubscriptionService::SOURCE_PLATFORM_ADMIN);
        $this->assertTrue($this->hasCategory($owner, NotificationCategory::Subscription));

        $this->subscriptions->suspend($owner, $sub->fresh());
        $this->assertTrue(
            $owner->fresh()->notifications()->get()->contains(
                fn (DatabaseNotification $n) => ($n->data['title'] ?? '') === 'Subscription suspended',
            ),
        );

        $this->subscriptions->cancel($owner, $sub->fresh());

        $this->trials->start($owner);
        $this->assertTrue($this->hasCategory($owner, NotificationCategory::Trial));
    }

    public function test_referral_reward_notifies_referrer_and_referred(): void
    {
        [$owner, $store] = $this->activeStore();
        $this->referrals->updateProgram($store, [
            'enabled' => true,
            'allow_self_referral' => false,
            'reward_referrer' => [
                'schema_version' => 1,
                'target' => 'feature_entitlement',
                'key' => 'digital_delivery',
                'duration_days' => 7,
            ],
            'reward_referred_customer' => [
                'schema_version' => 1,
                'target' => 'feature_access',
                'key' => 'order_notes',
                'duration_days' => 7,
            ],
        ]);

        $referrer = User::factory()->customer()->create();
        $referred = User::factory()->customer()->create();
        $code = $this->referrals->ensureCodeForCustomer($store, $referrer);
        $this->referrals->applyCode($referred, $store, $code->code);

        $this->assertTrue($this->hasCategory($referrer, NotificationCategory::Referral));
        $this->assertTrue($this->hasCategory($referred, NotificationCategory::Referral));
    }

    public function test_platform_admin_does_not_auto_receive_tenant_order_notifications(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        [$owner, $store] = $this->activeStore();
        $customer = User::factory()->customer()->create();
        $product = $this->publishedPhysical($owner, 3000);
        $this->carts->addItem($customer, $store, $product->id, 1);
        $this->orders->checkout($customer, $store);

        $this->assertSame(0, $platform->fresh()->notifications()->count());
        $this->assertGreaterThan(0, $owner->fresh()->notifications()->count());
    }

    public function test_payment_notification_action_url_uses_public_reference(): void
    {
        [$owner, $store] = $this->activeStore();
        $customer = User::factory()->customer()->create();
        $product = $this->publishedPhysical($owner, 6000);

        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::OnlineGateway);
        $this->payments->startOnlineCharge($customer, $payment);

        $payment = $payment->fresh();
        $note = $customer->fresh()->notifications()
            ->get()
            ->first(fn (DatabaseNotification $n) => ($n->data['category'] ?? null) === NotificationCategory::Payment->value);
        $this->assertNotNull($note);
        $actionUrl = (string) ($note->data['action_url'] ?? '');
        $this->assertStringContainsString($payment->public_reference, $actionUrl);
        $this->assertStringNotContainsString('/payments/'.$payment->id, $actionUrl);

        $this->actingAs($customer)
            ->get($actionUrl)
            ->assertOk();
    }

    public function test_telegram_customer_payment_notification_uses_mini_app_route(): void
    {
        [$owner, $store, $token] = $this->activeStoreWithBot();
        $this->openMiniAppSession($store, $token, 88001);
        $customer = auth()->user();
        $product = $this->publishedPhysical($owner, 7000);

        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::OnlineGateway);
        $this->payments->startOnlineCharge($customer, $payment);

        $payment = $payment->fresh();
        $note = $customer->fresh()->notifications()
            ->get()
            ->first(fn (DatabaseNotification $n) => ($n->data['category'] ?? null) === NotificationCategory::Payment->value);
        $this->assertNotNull($note);
        $actionUrl = (string) ($note->data['action_url'] ?? '');
        $this->assertStringStartsWith('/m/'.$store->slug.'/payments/', $actionUrl);
        $this->assertStringContainsString($payment->public_reference, $actionUrl);

        $this->get($actionUrl)->assertOk();
    }

    public function test_mini_app_lists_only_current_store_notifications(): void
    {
        [$ownerA, $storeA, $tokenA] = $this->activeStoreWithBot('Store A', '444000444:AAHnoteA_'.substr(md5('a'), 0, 6));
        [$ownerB, $storeB, $tokenB] = $this->activeStoreWithBot('Store B', '444000444:AAHnoteB_'.substr(md5('b'), 0, 6));
        $customer = User::factory()->customer()->create(['telegram_user_id' => 88002]);

        $productA = $this->publishedPhysical($ownerA, 3000);
        $productB = $this->publishedPhysical($ownerB, 4000);

        $this->carts->addItem($customer, $storeA, $productA->id, 1);
        $orderA = $this->orders->checkout($customer, $storeA);
        $paymentA = $this->payments->createForOrder($customer, $orderA, PaymentMethod::OnlineGateway);
        $this->payments->startOnlineCharge($customer, $paymentA);

        $this->carts->addItem($customer, $storeB, $productB->id, 1);
        $orderB = $this->orders->checkout($customer, $storeB);
        $paymentB = $this->payments->createForOrder($customer, $orderB, PaymentMethod::OnlineGateway);
        $this->payments->startOnlineCharge($customer, $paymentB);

        $this->openMiniAppSession($storeA, $tokenA, 88002);
        $this->get(route('miniapp.notifications.index', $storeA))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('notifications', 1)
                ->where('notifications.0.store_id', $storeA->id));

        $this->openMiniAppSession($storeB, $tokenB, 88002);
        $this->get(route('miniapp.notifications.index', $storeB))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('notifications', 1));
    }

    public function test_mini_app_cannot_mark_other_store_notification_read(): void
    {
        [$ownerA, $storeA, $tokenA] = $this->activeStoreWithBot('Store X', '555000555:AAHnoteX_'.substr(md5('x'), 0, 6));
        [$ownerB, $storeB, $tokenB] = $this->activeStoreWithBot('Store Y', '555000555:AAHnoteY_'.substr(md5('y'), 0, 6));
        $customer = User::factory()->customer()->create(['telegram_user_id' => 88003]);

        $productA = $this->publishedPhysical($ownerA, 2500);
        $productB = $this->publishedPhysical($ownerB, 3500);
        $this->carts->addItem($customer, $storeA, $productA->id, 1);
        $orderA = $this->orders->checkout($customer, $storeA);
        $paymentA = $this->payments->createForOrder($customer, $orderA, PaymentMethod::OnlineGateway);
        $this->payments->startOnlineCharge($customer, $paymentA);

        $this->carts->addItem($customer, $storeB, $productB->id, 1);
        $orderB = $this->orders->checkout($customer, $storeB);
        $paymentB = $this->payments->createForOrder($customer, $orderB, PaymentMethod::OnlineGateway);
        $this->payments->startOnlineCharge($customer, $paymentB);

        $storeBNote = $customer->fresh()->notifications()
            ->get()
            ->first(fn (DatabaseNotification $n) => (int) ($n->data['store_id'] ?? 0) === $storeB->id);
        $this->assertNotNull($storeBNote);

        $this->openMiniAppSession($storeA, $tokenA, 88003);
        $this->post(route('miniapp.notifications.read', [$storeA, $storeBNote->id]))
            ->assertNotFound();
        $this->assertNull($storeBNote->fresh()->read_at);
    }

    public function test_web_notification_center_still_lists_all_user_notifications(): void
    {
        [$ownerA, $storeA] = $this->activeStore('All A');
        [$ownerB, $storeB] = $this->activeStore('All B');
        $customer = User::factory()->customer()->create();

        $this->carts->addItem($customer, $storeA, $this->publishedPhysical($ownerA, 1000)->id, 1);
        $orderA = $this->orders->checkout($customer, $storeA);
        $paymentA = $this->payments->createForOrder($customer, $orderA, PaymentMethod::OnlineGateway);
        $this->payments->startOnlineCharge($customer, $paymentA);

        $this->carts->addItem($customer, $storeB, $this->publishedPhysical($ownerB, 2000)->id, 1);
        $orderB = $this->orders->checkout($customer, $storeB);
        $paymentB = $this->payments->createForOrder($customer, $orderB, PaymentMethod::OnlineGateway);
        $this->payments->startOnlineCharge($customer, $paymentB);

        $this->actingAs($customer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('notifications', 2));
    }

    /**
     * @return array{0: User, 1: \App\Models\Store}
     */
    private function activeStore(string $name = 'Notify Store'): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, $name);
        $store->status = StoreStatus::Active;
        $store->save();
        $this->shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);

        return [$owner, $store];
    }

    /**
     * @return array{0: User, 1: \App\Models\Store, 2: string}
     */
    private function activeStoreWithBot(string $name = 'Mini Notify', string $token = '666000666:AAHminiNotifyTok_1'): array
    {
        [$owner, $store] = $this->activeStore($name);
        $this->attachConnectedBot($store->id, $token);

        return [$owner, $store->fresh(), $token];
    }

    private function attachConnectedBot(int $storeId, string $token): void
    {
        $bot = new TelegramBot(['store_id' => $storeId]);
        $bot->setRawToken($token);
        $bot->telegram_bot_id = fake()->unique()->numberBetween(1_000_000, 2_000_000_000);
        $bot->username = 'aura_note_bot';
        $bot->display_name = 'Aura Notify';
        $bot->connection_status = TelegramBotConnectionStatus::Connected;
        $bot->verified_at = now();
        $bot->last_checked_at = now();
        $bot->save();
    }

    private function openMiniAppSession(\App\Models\Store $store, string $token, int $telegramUserId): void
    {
        $initData = $this->signedInitData($token, [
            'id' => $telegramUserId,
            'first_name' => 'User'.$telegramUserId,
        ]);
        $this->post(route('miniapp.session', $store), ['init_data' => $initData])
            ->assertRedirect(route('miniapp.home', $store));
    }

    /**
     * @param  array<string, mixed>  $user
     */
    private function signedInitData(string $botToken, array $user, ?int $authDate = null): string
    {
        $authDate ??= time();
        $fields = [
            'auth_date' => (string) $authDate,
            'user' => json_encode($user, JSON_THROW_ON_ERROR),
        ];
        ksort($fields);
        $lines = [];
        foreach ($fields as $key => $value) {
            $lines[] = $key.'='.$value;
        }
        $dataCheckString = implode("\n", $lines);
        $secretKey = hash_hmac('sha256', $botToken, 'WebAppData', true);
        $hash = hash_hmac('sha256', $dataCheckString, $secretKey);

        return http_build_query(array_merge($fields, ['hash' => $hash]));
    }

    private function publishedPhysical(User $owner, int $price): \App\Models\Product
    {
        $product = $this->catalog->create($owner, [
            'name' => 'Item '.$price,
            'slug' => 'item-'.$price.'-'.uniqid(),
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => $price,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 20,
            'requires_shipping' => false,
        ]);

        return $this->catalog->publish($owner, $product);
    }

    private function hasCategory(User $user, NotificationCategory $category): bool
    {
        return $user->fresh()->notifications()->get()->contains(
            fn (DatabaseNotification $n) => ($n->data['category'] ?? null) === $category->value,
        );
    }
}
