<?php

namespace Tests\Feature\Security;

use App\Billing\StoreSubscriptionService;
use App\Billing\SubscriptionPlanService;
use App\Catalog\ProductCatalogService;
use App\Commerce\CartService;
use App\Commerce\OrderService;
use App\Enums\PaymentMethod;
use App\Enums\PlanStatus;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\User;
use App\Payments\PaymentService;
use App\Rules\RuleBindingService;
use App\Shipping\ShippingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityBaselineRepairTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_registration_is_throttled_after_five_attempts(): void
    {
        $payload = [
            'name' => 'Throttle User',
            'email' => 'throttle-register@example.com',
            'password' => 'password',
            'password_confirmation' => 'wrong-password',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', $payload)->assertSessionHasErrors();
        }

        $this->post('/register', $payload)->assertStatus(429);
    }

    public function test_forgot_password_is_throttled_after_five_attempts(): void
    {
        $user = User::factory()->create();
        $payload = ['email' => $user->email];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', $payload)->assertRedirect();
        }

        $this->post('/forgot-password', $payload)->assertStatus(429);
    }

    public function test_reset_password_is_throttled_after_five_attempts(): void
    {
        $payload = [
            'token' => 'invalid-token',
            'email' => 'reset-throttle@example.com',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/reset-password', $payload)->assertSessionHasErrors();
        }

        $this->post('/reset-password', $payload)->assertStatus(429);
    }

    public function test_web_customer_checkout_is_throttled_after_ten_attempts(): void
    {
        [$customer, $store] = $this->seedCustomerCart();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($customer)
                ->post(route('customer.cart.checkout', $store), ['notes' => 'Try '.$i])
                ->assertRedirect();
        }

        $this->actingAs($customer)
            ->post(route('customer.cart.checkout', $store), ['notes' => 'Blocked'])
            ->assertStatus(429);
    }

    public function test_web_customer_payment_creation_is_throttled_after_ten_attempts(): void
    {
        [$customer, $store, $order] = $this->seedCustomerOrder();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($customer)
                ->post(route('orders.pay.store', $order), [
                    'method' => PaymentMethod::OnlineGateway->value,
                    'idempotency_key' => 'pay-throttle-'.$i,
                ])
                ->assertRedirect();
        }

        $this->actingAs($customer)
            ->post(route('orders.pay.store', $order), [
                'method' => PaymentMethod::OnlineGateway->value,
                'idempotency_key' => 'pay-throttle-blocked',
            ])
            ->assertStatus(429);
    }

    public function test_mini_app_payment_evidence_is_throttled_after_ten_attempts(): void
    {
        [$store, $token, $payment] = $this->seedMiniAppCardToCardPayment();
        $payload = [
            'payer_name' => 'Ali',
            'transfer_reference' => 'TRX-1',
            'transferred_at' => now()->toDateString(),
        ];

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('miniapp.payments.evidence', [$store, $payment->public_reference]), $payload)
                ->assertRedirect();
        }

        $this->post(route('miniapp.payments.evidence', [$store, $payment->public_reference]), $payload)
            ->assertStatus(429);
    }

    public function test_web_payment_evidence_is_throttled_after_ten_attempts(): void
    {
        [$customer, $payment] = $this->seedWebCardToCardPayment();
        $payload = [
            'payer_name' => 'Ali',
            'transfer_reference' => 'TRX-WEB-1',
            'transferred_at' => now()->toDateString(),
        ];

        $this->actingAs($customer)
            ->post(route('payments.evidence', $payment->public_reference), $payload)
            ->assertRedirect();

        for ($i = 1; $i < 10; $i++) {
            $this->actingAs($customer)
                ->post(route('payments.evidence', $payment->public_reference), $payload)
                ->assertRedirect();
        }

        $this->actingAs($customer)
            ->post(route('payments.evidence', $payment->public_reference), $payload)
            ->assertStatus(429);
    }

    public function test_subscription_payment_creation_is_throttled_after_ten_attempts(): void
    {
        $owner = $this->seedPendingSubscriptionOwner();

        $this->actingAs($owner)
            ->post(route('store.billing.subscription.pay.store'), [
                'method' => PaymentMethod::CardToCard->value,
                'idempotency_key' => 'sub-pay-throttle-0',
            ])
            ->assertRedirect();

        for ($i = 1; $i < 10; $i++) {
            $this->actingAs($owner)
                ->post(route('store.billing.subscription.pay.store'), [
                    'method' => PaymentMethod::CardToCard->value,
                    'idempotency_key' => 'sub-pay-throttle-'.$i,
                ])
                ->assertRedirect();
        }

        $this->actingAs($owner)
            ->post(route('store.billing.subscription.pay.store'), [
                'method' => PaymentMethod::CardToCard->value,
                'idempotency_key' => 'sub-pay-throttle-blocked',
            ])
            ->assertStatus(429);
    }

    public function test_security_headers_are_present_on_normal_responses(): void
    {
        $response = $this->get('/health');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
    }

    public function test_hsts_is_absent_in_testing_and_non_https_requests(): void
    {
        $this->get('/health')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_is_present_only_for_production_https_requests(): void
    {
        config(['app.env' => 'production']);
        $this->app->detectEnvironment(fn (): string => 'production');

        $response = $this->get('https://localhost/health');

        $response->assertHeader(
            'Strict-Transport-Security',
            'max-age=31536000; includeSubDomains'
        );
    }

    public function test_welcome_response_omits_laravel_and_php_versions(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->missing('laravelVersion')
            ->missing('phpVersion')
        );
    }

    /**
     * @return array{0: User, 1: Store}
     */
    private function seedCustomerCart(): array
    {
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);

        $stores = app(StoreProvisioningService::class);
        $catalog = app(ProductCatalogService::class);
        $carts = app(CartService::class);
        $shipping = app(ShippingService::class);

        $owner = User::factory()->storeOwner()->create();
        $store = $stores->createForOwner($owner, 'Throttle Checkout Shop');
        $store->status = StoreStatus::Active;
        $store->save();

        $product = $catalog->create($owner, [
            'name' => 'Throttle Item',
            'slug' => 'throttle-item-'.uniqid(),
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 5000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 100,
        ]);
        $product = $catalog->publish($owner, $product);
        $this->assertSame(ProductStatus::Published, $product->status);

        $shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);

        $customer = User::factory()->customer()->create();
        $carts->addItem($customer, $store, $product->id, 1);

        return [$customer, $store->fresh()];
    }

    /**
     * @return array{0: User, 1: Store, 2: Order}
     */
    private function seedCustomerOrder(): array
    {
        [$customer, $store] = $this->seedCustomerCart();
        $orders = app(OrderService::class);
        $order = $orders->checkout($customer, $store, 'Throttle payment');

        return [$customer, $store, $order];
    }

    /**
     * @return array{0: Store, 1: string, 2: Payment}
     */
    private function seedMiniAppCardToCardPayment(): array
    {
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);

        $stores = app(StoreProvisioningService::class);
        $catalog = app(ProductCatalogService::class);
        $payments = app(PaymentService::class);
        $orders = app(OrderService::class);
        $carts = app(CartService::class);
        $shipping = app(ShippingService::class);

        $token = '111000111:AAHsecurityEvidenceTok1';
        $owner = User::factory()->storeOwner()->create();
        $store = $stores->createForOwner($owner, 'Evidence Throttle Shop');
        $store->status = StoreStatus::Active;
        $store->save();
        $this->configureStoreCardDestination($store);

        $bot = new TelegramBot(['store_id' => $store->id]);
        $bot->setRawToken($token);
        $bot->telegram_bot_id = 1_234_567_890;
        $bot->username = 'aura_evidence_bot';
        $bot->display_name = 'Aura Evidence';
        $bot->connection_status = TelegramBotConnectionStatus::Connected;
        $bot->verified_at = now();
        $bot->last_checked_at = now();
        $bot->save();

        $product = $catalog->create($owner, [
            'name' => 'Evidence Item',
            'slug' => 'evidence-item-'.uniqid(),
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 12000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 20,
        ]);
        $product = $catalog->publish($owner, $product);

        $shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);

        $this->openMiniAppSession($store, $token, 501);
        $customer = auth()->user();
        $carts->addItem($customer, $store, $product->id, 1);
        $order = $orders->checkout($customer, $store, 'Evidence throttle');
        $payment = $payments->createForOrder(
            $customer,
            $order,
            PaymentMethod::CardToCard,
            'mini-evidence-throttle',
        );

        return [$store->fresh(), $token, $payment];
    }

    /**
     * @return array{0: User, 1: Payment}
     */
    private function seedWebCardToCardPayment(): array
    {
        [$customer, $store, $order] = $this->seedCustomerOrder();
        $this->configureStoreCardDestination($store);
        $payment = app(PaymentService::class)->createForOrder(
            $customer,
            $order,
            PaymentMethod::CardToCard,
            'web-evidence-throttle',
        );

        return [$customer, $payment];
    }

    private function seedPendingSubscriptionOwner(): User
    {
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);

        $stores = app(StoreProvisioningService::class);
        $plans = app(SubscriptionPlanService::class);
        $subscriptions = app(StoreSubscriptionService::class);
        $bindings = app(RuleBindingService::class);

        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $stores->createForOwner($owner, 'Subscription Pay Throttle Shop');

        $plan = $plans->create($admin, [
            'name' => 'Starter',
            'slug' => 'starter-'.uniqid(),
            'billing_period' => 'monthly',
            'price_minor' => 50000,
            'currency' => 'IRR',
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => ['digital_delivery'],
                'rule_keys' => [],
            ],
        ]);
        $plan = $plans->publish($admin, $plan);
        $this->assertSame(PlanStatus::Published, $plan->status);

        $bindings->bindPlatform('subscription.plans_enabled', [$plan->slug]);
        $subscriptions->selectPlan($owner, $plan);
        $this->configurePlatformCardDestination();

        return $owner->fresh();
    }

    private function openMiniAppSession(Store $store, string $token, int $telegramUserId): void
    {
        $initData = $this->signedInitData($token, [
            'id' => $telegramUserId,
            'first_name' => 'EvidenceUser',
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
}
