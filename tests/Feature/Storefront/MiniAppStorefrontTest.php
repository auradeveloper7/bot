<?php

namespace Tests\Feature\Storefront;

use App\Catalog\ProductCatalogService;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\Template;
use App\Models\User;
use App\Storefront\StorefrontBootstrapService;
use App\Shipping\ShippingService;
use App\Telegram\MiniApp\TelegramWebAppDataValidator;
use App\Templates\TemplateAssignmentService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\DemoTemplateSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MiniAppStorefrontTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    private ShippingService $shipping;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->seed(DemoTemplateSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->shipping = app(ShippingService::class);
    }

    public function test_boot_requires_active_store_with_connected_bot(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Draft Mini');
        $this->get(route('miniapp.boot', $store))->assertNotFound();

        $store->status = StoreStatus::Active;
        $store->save();
        $this->get(route('miniapp.boot', $store))->assertNotFound();

        $this->attachConnectedBot($store->id, '111000111:AAHminiStorefrontTok_0');
        $this->get(route('miniapp.boot', $store->fresh()))->assertOk();
    }

    public function test_valid_init_data_opens_session_and_links_customer(): void
    {
        [$store, $token] = $this->activeStoreWithBot();
        $initData = $this->signedInitData($token, [
            'id' => 9001,
            'first_name' => 'Mina',
            'username' => 'mina_tg',
        ]);

        $this->post(route('miniapp.session', $store), ['init_data' => $initData])
            ->assertRedirect(route('miniapp.home', $store));

        $this->assertAuthenticated();
        $user = auth()->user();
        $this->assertSame(9001, $user->telegram_user_id);
        $this->assertSame('Mina', $user->name);
        $this->assertDatabaseHas('telegram_mini_app_sessions', [
            'store_id' => $store->id,
            'telegram_user_id' => 9001,
            'customer_user_id' => $user->id,
        ]);
        $this->assertSame($store->id, session(StorefrontBootstrapService::SESSION_STORE_KEY));
    }

    public function test_invalid_and_expired_init_data_rejected(): void
    {
        [$store, $token] = $this->activeStoreWithBot();
        $valid = $this->signedInitData($token, ['id' => 1, 'first_name' => 'A']);

        $this->from(route('miniapp.boot', $store))
            ->post(route('miniapp.session', $store), ['init_data' => $valid.'&x=1'])
            ->assertRedirect(route('miniapp.boot', $store))
            ->assertSessionHasErrors('init_data');

        $expired = $this->signedInitData(
            $token,
            ['id' => 2, 'first_name' => 'Old'],
            authDate: time() - TelegramWebAppDataValidator::DEFAULT_MAX_AGE_SECONDS - 5,
        );

        $this->from(route('miniapp.boot', $store))
            ->post(route('miniapp.session', $store), ['init_data' => $expired])
            ->assertRedirect(route('miniapp.boot', $store))
            ->assertSessionHasErrors('init_data');
    }

    public function test_published_products_visible_hidden_not(): void
    {
        [$store, $token, $owner] = $this->activeStoreWithOwner();
        $published = $this->createPublishedProduct($owner, $store, 'Tea', 'tea', 10000);
        $draft = $this->catalog->create($owner, [
            'name' => 'Hidden',
            'slug' => 'hidden',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 5000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 3,
        ]);

        $this->openSession($store, $token, 44);

        $this->get(route('miniapp.catalog', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MiniApp/Catalog')
                ->has('products', 1)
                ->where('products.0.slug', 'tea')
            );

        $this->get(route('miniapp.products.show', [$store, 'tea']))->assertOk();
        $this->get(route('miniapp.products.show', [$store, 'hidden']))->assertNotFound();
        $this->assertSame(ProductStatus::Draft, $draft->status);
        $this->assertSame(ProductStatus::Published, $published->status);
    }

    public function test_template_appearance_is_shared_on_home(): void
    {
        [$store, $token, $owner] = $this->activeStoreWithOwner();
        $template = Template::query()->where('slug', 'aura-classic')->firstOrFail();
        app(TemplateAssignmentService::class)->assignForStore($owner, $store, $template);

        $this->openSession($store, $token, 55);
        $this->get(route('miniapp.home', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MiniApp/Home')
                ->has('appearance.theme.primary_color')
                ->has('appearance.product_grid.columns')
            );
    }

    public function test_cart_checkout_order_payment_flow(): void
    {
        [$store, $token, $owner] = $this->activeStoreWithOwner();
        $product = $this->createPublishedProduct($owner, $store, 'Mug', 'mug', 20000);
        $this->enableFreeShipping($store);
        $this->openSession($store, $token, 66);

        $this->post(route('miniapp.cart.items.store', $store), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertRedirect(route('miniapp.cart', $store));

        $this->get(route('miniapp.checkout', $store))->assertOk();

        $this->post(route('miniapp.checkout.place', $store), ['notes' => 'Gift wrap'])
            ->assertRedirect();

        $order = Order::query()->where('store_id', $store->id)->firstOrFail();
        $this->assertSame(40000, $order->total_amount);
        $this->assertSame(auth()->id(), $order->customer_user_id);

        $this->get(route('miniapp.orders.pay', [$store, $order->order_number]))->assertOk();

        $this->post(route('miniapp.orders.pay.store', [$store, $order->order_number]), [
            'method' => 'online_gateway',
            'idempotency_key' => 'mini-pay-1',
        ])->assertRedirect();

        $payment = Payment::query()->where('store_id', $store->id)->firstOrFail();
        $this->assertSame(40000, $payment->amount_minor);
        $this->assertSame('succeeded', $payment->status->value);

        $this->get(route('miniapp.orders.show', [$store, $order->order_number]))->assertOk();
        $this->get(route('miniapp.payments.show', [$store, $payment->public_reference]))->assertOk();
    }

    public function test_cross_store_and_cross_customer_isolation(): void
    {
        [$storeA, $tokenA, $ownerA] = $this->activeStoreWithOwner('Shop A', '111000111:AAHtokenA_storefrontxx');
        [$storeB, $tokenB] = $this->activeStoreWithBot('Shop B', '222000222:AAHtokenB_storefrontxx');
        $productA = $this->createPublishedProduct($ownerA, $storeA, 'A Item', 'a-item', 1000);
        $this->enableFreeShipping($storeA);

        $this->openSession($storeA, $tokenA, 100);
        $this->post(route('miniapp.cart.items.store', $storeA), [
            'product_id' => $productA->id,
            'quantity' => 1,
        ]);
        $this->post(route('miniapp.checkout.place', $storeA));
        $orderA = Order::query()->where('store_id', $storeA->id)->firstOrFail();

        // Same Telegram user in store B cannot see store A order.
        $this->openSession($storeB, $tokenB, 100);
        $this->get(route('miniapp.orders.show', [$storeB, $orderA->order_number]))->assertNotFound();
        $this->get(route('miniapp.catalog', $storeA))->assertRedirect(route('miniapp.boot', $storeA));

        // Different Telegram customer cannot access order.
        $this->openSession($storeA, $tokenA, 200);
        $this->get(route('miniapp.orders.show', [$storeA, $orderA->order_number]))->assertNotFound();
    }

    public function test_safe_payload_omits_private_file_paths(): void
    {
        [$store, $token, $owner] = $this->activeStoreWithOwner();
        $this->createPublishedProduct($owner, $store, 'Plain', 'plain', 3000);
        $this->openSession($store, $token, 77);

        $this->get(route('miniapp.catalog', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->missing('products.0.storage_path')
                ->missing('products.0.digital_files')
            );
    }

    /**
     * @return array{0: Store, 1: string}
     */
    private function activeStoreWithBot(
        string $name = 'Mini Shop',
        string $token = '111000111:AAHminiStorefrontTok_1',
    ): array {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, $name);
        $store->status = StoreStatus::Active;
        $store->save();
        $this->attachConnectedBot($store->id, $token);

        return [$store->refresh(), $token];
    }

    /**
     * @return array{0: Store, 1: string, 2: User}
     */
    private function activeStoreWithOwner(
        string $name = 'Mini Shop Owner',
        string $token = '111000111:AAHminiStorefrontTok_2',
    ): array {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, $name);
        $store->status = StoreStatus::Active;
        $store->save();
        $this->attachConnectedBot($store->id, $token);

        return [$store->refresh(), $token, $owner];
    }

    private function attachConnectedBot(int $storeId, string $token): void
    {
        $bot = new TelegramBot(['store_id' => $storeId]);
        $bot->setRawToken($token);
        $bot->telegram_bot_id = fake()->unique()->numberBetween(1_000_000, 2_000_000_000);
        $bot->username = 'aura_sf_bot';
        $bot->display_name = 'Aura SF';
        $bot->connection_status = TelegramBotConnectionStatus::Connected;
        $bot->verified_at = now();
        $bot->last_checked_at = now();
        $bot->save();
    }

    private function openSession(Store $store, string $token, int $telegramUserId): void
    {
        $initData = $this->signedInitData($token, [
            'id' => $telegramUserId,
            'first_name' => 'User'.$telegramUserId,
        ]);
        $this->post(route('miniapp.session', $store), ['init_data' => $initData])
            ->assertRedirect(route('miniapp.home', $store));
    }

    private function createPublishedProduct(
        User $owner,
        Store $store,
        string $name,
        string $slug,
        int $price,
    ): \App\Models\Product {
        $product = $this->catalog->create($owner, [
            'name' => $name,
            'slug' => $slug,
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => $price,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 20,
        ]);

        return $this->catalog->publish($owner, $product);
    }

    private function enableFreeShipping(\App\Models\Store $store): void
    {
        $this->shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);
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
