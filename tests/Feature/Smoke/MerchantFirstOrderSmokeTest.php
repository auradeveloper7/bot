<?php

namespace Tests\Feature\Smoke;

use App\Billing\SubscriptionPlanService;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\StoreStatus;
use App\Enums\TrialStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Store;
use App\Models\StoreTrial;
use App\Models\SubscriptionPlan;
use App\Models\TelegramBot;
use App\Models\Template;
use App\Models\User;
use App\Rules\RuleBindingService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\DemoTemplateSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Phase A5 — end-to-end smoke: register → first completed order via Mini App card-to-card.
 * Platform catalog/plan bindings are seeded as preconditions (not merchant steps).
 */
class MerchantFirstOrderSmokeTest extends TestCase
{
    use RefreshDatabase;

    private const BOT_TOKEN = '811000111:AAHsmokeMerchantTok_xxxxxxxx';

    private RuleBindingService $bindings;

    private SubscriptionPlanService $plans;

    private SubscriptionPlan $publishedPlan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');

        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->seed(DemoTemplateSeeder::class);

        $this->bindings = app(RuleBindingService::class);
        $this->plans = app(SubscriptionPlanService::class);

        $admin = User::factory()->platformAdmin()->create(['email_verified_at' => now()]);
        $this->publishedPlan = $this->publishStarterPlan($admin);
    }

    public function test_merchant_can_complete_full_v1_first_order_journey(): void
    {
        // 1. Owner registration
        $this->post(route('register'), [
            'first_name' => 'مریم',
            'last_name' => 'فروشنده',
            'mobile' => '09121112233',
            'email' => 'smoke-merchant@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ])->assertRedirect(route('owner.onboarding', absolute: false));

        $this->assertAuthenticated();
        $owner = User::query()->where('email', 'smoke-merchant@example.com')->firstOrFail();
        $this->assertTrue($owner->hasRole(Role::StoreOwner));

        // 2. Create store
        $this->actingAs($owner)
            ->post(route('owner.onboarding.store'), [
                'name' => 'فروشگاه اسموک',
                'slug' => 'smoke-first-order',
                'description' => 'فروشگاه تست مسیر کامل',
                'support_phone' => '02188776655',
            ])
            ->assertRedirect(route('owner.dashboard'));

        $store = Store::query()->where('slug', 'smoke-first-order')->firstOrFail();
        $this->assertSame($owner->id, $store->owner_user_id);
        $this->assertSame(StoreStatus::Draft, $store->status);

        // 3. Start trial (platform plan already published)
        $this->actingAs($owner)
            ->post(route('store.billing.trial.start'), [
                'plan_id' => $this->publishedPlan->id,
            ])
            ->assertRedirect(route('store.billing.trial'));

        $trial = StoreTrial::query()->where('store_id', $store->id)->firstOrFail();
        $this->assertSame(TrialStatus::Active, $trial->status);

        // 4. Assign template
        $template = Template::query()->where('slug', 'aura-classic')->firstOrFail();
        $this->actingAs($owner)
            ->post(route('store.templates.assign'), ['template_id' => $template->id])
            ->assertRedirect(route('store.templates.current'));

        $this->assertDatabaseHas('store_template_assignments', [
            'store_id' => $store->id,
            'template_id' => $template->id,
        ]);

        // 5–6. Store settings + card-to-card (+ open store + free shipping for physical checkout)
        $this->actingAs($owner)
            ->post(route('owner.settings.update'), [
                'name' => 'فروشگاه اسموک',
                'support_phone' => '09121112233',
                'support_email' => 'shop@smoke.example',
                'payment_card_to_card' => '1',
                'payment_online_gateway' => '0',
                'card_to_card_number' => '6037-9911-2233-4455',
                'card_to_card_holder_name' => 'مریم فروشنده',
                'card_to_card_instructions' => 'شماره سفارش را در توضیحات بنویسید',
                'shipping_method' => 'free_shipping',
                'shipping_active' => '1',
                'store_open' => '1',
            ])
            ->assertRedirect(route('owner.settings.edit'));

        $store->refresh();
        $this->assertSame('09121112233', $store->support_phone);
        $this->assertSame('shop@smoke.example', $store->support_email);
        $this->assertSame('6037991122334455', $store->card_to_card_number);
        $this->assertSame('مریم فروشنده', $store->card_to_card_holder_name);
        $this->assertSame(StoreStatus::Active, $store->status);

        // 7–8. Connect Telegram bot (webhook + menu sync via Http::fake)
        $this->fakeTelegramOk([
            'id' => 9001001,
            'first_name' => 'Smoke Bot',
            'username' => 'smoke_first_order_bot',
        ]);

        $this->actingAs($owner)
            ->post(route('owner.telegram-bot.connect'), ['bot_token' => self::BOT_TOKEN])
            ->assertRedirect(route('owner.telegram-bot.show'));

        $bot = TelegramBot::query()->where('store_id', $store->id)->firstOrFail();
        $this->assertSame('connected', $bot->connection_status->value);
        $this->assertNotNull($bot->webhook_synced_at);
        $this->assertNotNull($bot->menu_button_synced_at);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'setWebhook'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'setChatMenuButton'));

        // 9. Create category
        $this->actingAs($owner)
            ->post(route('owner.categories.store'), [
                'name' => 'عمومی',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('owner.categories.index'));

        $category = ProductCategory::query()
            ->where('store_id', $store->id)
            ->where('name', 'عمومی')
            ->firstOrFail();

        // 10. Create + publish product
        $this->actingAs($owner)
            ->post(route('owner.products.store'), [
                'name' => 'ماگ سرامیکی',
                'short_description' => 'ماگ تست',
                'description' => 'محصول مسیر کامل Merchant',
                'sku' => 'SMOKE-MUG-1',
                'category_id' => $category->id,
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 150000,
                'currency' => 'IRR',
                'stock_mode' => 'finite',
                'stock_quantity' => 5,
            ])
            ->assertRedirect(route('owner.products.index'));

        $product = Product::query()->where('sku', 'SMOKE-MUG-1')->firstOrFail();
        $this->assertSame(ProductStatus::Draft, $product->status);

        $this->actingAs($owner)
            ->post(route('owner.products.publish', $product))
            ->assertRedirect();

        $this->assertSame(ProductStatus::Published, $product->fresh()->status);

        // 11. Customer enters Mini App
        $this->get(route('miniapp.boot', $store))->assertOk();

        $initData = $this->signedInitData(self::BOT_TOKEN, [
            'id' => 77001,
            'first_name' => 'رضا',
            'username' => 'reza_customer',
        ]);

        $this->post(route('miniapp.session', $store), ['init_data' => $initData])
            ->assertRedirect(route('miniapp.home', $store));

        $this->assertAuthenticated();
        $customer = auth()->user();
        $this->assertNotNull($customer);
        $this->assertTrue($customer->hasRole(Role::Customer));
        $this->assertSame(77001, $customer->telegram_user_id);

        // 12. View products
        $this->get(route('miniapp.catalog', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MiniApp/Catalog')
                ->has('products', 1)
                ->where('products.0.name', 'ماگ سرامیکی')
            );

        $this->get(route('miniapp.products.show', [$store, $product->slug]))->assertOk();

        // 13. Add to cart
        $this->post(route('miniapp.cart.items.store', $store), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect(route('miniapp.cart', $store));

        // 14. Place order (free_shipping from settings still requires delivery address)
        $this->get(route('miniapp.checkout', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MiniApp/Checkout')
                ->where('shipping.requires_customer_address', true)
            );

        $checkout = $this->post(route('miniapp.checkout.place', $store), [
            'notes' => 'اولین سفارش اسموک',
            'mobile' => '09123334455',
            'shipping_address' => [
                'line1' => 'خیابان ولیعصر، پلاک ۱',
                'city' => 'تهران',
                'postal_code' => '1234567890',
                'country' => 'IR',
            ],
        ]);

        $order = Order::query()->where('store_id', $store->id)->firstOrFail();
        $checkout->assertRedirect(route('miniapp.orders.pay', [
            'store' => $store,
            'orderNumber' => $order->order_number,
        ]));
        $this->assertSame(150000, $order->total_amount);
        $this->assertSame($customer->id, $order->customer_user_id);
        $this->assertSame(OrderStatus::Pending, $order->status);

        // 15. Choose card-to-card payment
        $this->get(route('miniapp.orders.pay', [$store, $order->order_number]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MiniApp/Pay')
                ->where('payment_methods', fn ($methods) => collect($methods)->contains('card_to_card'))
            );

        $this->post(route('miniapp.orders.pay.store', [$store, $order->order_number]), [
            'method' => 'card_to_card',
            'idempotency_key' => 'smoke-ctc-1',
        ])->assertRedirect();

        $payment = Payment::query()->where('store_id', $store->id)->firstOrFail();
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame('card_to_card', $payment->method->value);
        $this->assertSame(OrderStatus::AwaitingPayment, $order->fresh()->status);
        $this->assertSame('6037991122334455', $payment->destination_snapshot['card_number'] ?? null);

        // 16. Upload receipt
        $receipt = UploadedFile::fake()->create('receipt.jpg', 80, 'image/jpeg');

        $this->post(route('miniapp.payments.evidence', [$store, $payment->public_reference]), [
            'payer_name' => 'رضا مشتری',
            'transfer_reference' => 'TRX-SMOKE-001',
            'transferred_at' => now()->toDateString(),
            'receipt' => $receipt,
        ])->assertRedirect();

        $payment->refresh();
        $this->assertSame(PaymentStatus::AwaitingReview, $payment->status);
        $this->assertNotNull($payment->receipt_path);
        Storage::disk('local')->assertExists($payment->receipt_path);

        // 17. Merchant views order
        $this->actingAs($owner)
            ->get(route('owner.orders.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Owner/Orders/Index')
                ->has('orders', 1)
                ->where('orders.0.order_number', $order->order_number)
            );

        $this->actingAs($owner)
            ->get(route('owner.orders.show', $order))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('owner.payments.show', $payment))
            ->assertOk();

        // 18. Approve payment
        $this->actingAs($owner)
            ->post(route('owner.payments.approve', $payment))
            ->assertRedirect(route('owner.payments.show', $payment));

        $this->assertSame(PaymentStatus::Succeeded, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);

        // 19. Change order status → processing
        $this->actingAs($owner)
            ->post(route('owner.orders.status', $order), [
                'status' => OrderStatus::Processing->value,
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);

        // 20. Complete order
        $this->actingAs($owner)
            ->post(route('owner.orders.status', $order), [
                'status' => OrderStatus::Completed->value,
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
        $this->assertSame(4, $product->fresh()->stock_quantity);
    }

    /**
     * @param  list<string>  $featureKeys
     */
    private function publishStarterPlan(User $admin, array $featureKeys = ['order_notes']): SubscriptionPlan
    {
        $plan = $this->plans->create($admin, [
            'name' => 'Starter Smoke',
            'slug' => 'starter-smoke',
            'billing_period' => 'monthly',
            'price_minor' => 500000,
            'currency' => 'IRR',
            'trial_days' => 14,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => $featureKeys,
                'rule_keys' => [],
            ],
        ]);

        $published = $this->plans->publish($admin, $plan);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter-smoke']);
        $this->bindings->bindPlatform('trial.capability_pack', $featureKeys);
        $this->bindings->bindPlatform('trial.duration_days', 14);

        return $published;
    }

    /**
     * @param  array{id:int, first_name:string, username:string}  $identity
     */
    private function fakeTelegramOk(array $identity): void
    {
        Http::fake(function (Request $request) use ($identity) {
            if (str_contains($request->url(), 'getMe')) {
                return Http::response([
                    'ok' => true,
                    'result' => array_merge(['is_bot' => true], $identity),
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });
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
