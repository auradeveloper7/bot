<?php

namespace Tests\Feature\Storefront;

use App\Catalog\ProductCatalogService;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\Template;
use App\Models\User;
use App\Shipping\ShippingService;
use App\Storefront\StorefrontBootstrapService;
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

        $this->post(route('miniapp.checkout.place', $store), [
            'notes' => 'Gift wrap',
            'mobile' => '09121234567',
        ])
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
        $this->post(route('miniapp.checkout.place', $storeA), [
            'mobile' => '09120001100',
        ]);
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

    public function test_catalog_search_filter_sort_pagination_and_isolation(): void
    {
        [$store, $token, $owner] = $this->activeStoreWithOwner('Catalog Shop', '111000111:AAHcatA_storefrontxxxx');
        [$storeB, $tokenB, $ownerB] = $this->activeStoreWithOwner('Other Catalog', '222000222:AAHcatB_storefrontxxxx');

        $catA = $this->catalog->createCategory($owner, ['name' => 'Mugs', 'slug' => 'mugs']);
        $catB = $this->catalog->createCategory($ownerB, ['name' => 'Foreign', 'slug' => 'foreign']);

        $cheap = $this->createPublishedProduct($owner, $store, 'Alpha Mug', 'alpha-mug', 10000);
        $pricey = $this->createPublishedProduct($owner, $store, 'Beta Mug', 'beta-mug', 50000);
        $other = $this->createPublishedProduct($owner, $store, 'Tea Pot', 'tea-pot', 30000);
        $this->createPublishedProduct($ownerB, $storeB, 'Foreign Item', 'foreign-item', 1000);

        $cheap->category_id = $catA->id;
        $cheap->short_description = 'ceramic cup';
        $cheap->save();
        $pricey->category_id = $catA->id;
        $pricey->save();
        $other->category_id = null;
        $other->save();

        $this->openSession($store, $token, 101);

        $this->get(route('miniapp.catalog', ['store' => $store, 'q' => 'ceramic']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MiniApp/Catalog')
                ->has('products', 1)
                ->where('products.0.slug', 'alpha-mug')
                ->where('filters.q', 'ceramic')
            );

        $this->get(route('miniapp.catalog', ['store' => $store, 'category' => 'mugs']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('products', 2)
                ->where('filters.category', 'mugs')
                ->has('categories', 1)
                ->where('categories.0.slug', 'mugs')
            );

        $this->get(route('miniapp.catalog', ['store' => $store, 'category' => 'foreign']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.category', null)
            );

        $this->get(route('miniapp.catalog', ['store' => $store, 'sort' => 'price_asc']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('products.0.slug', 'alpha-mug')
                ->where('filters.sort', 'price_asc')
            );

        $this->get(route('miniapp.catalog', ['store' => $store, 'sort' => 'price_desc']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('products.0.slug', 'beta-mug')
            );

        $this->get(route('miniapp.home', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('categories', 1)
                ->where('categories.0.slug', 'mugs')
                ->has('account.name')
            );

        $this->assertNotSame($catB->store_id, $store->id);
        $this->assertDatabaseMissing('product_categories', [
            'store_id' => $store->id,
            'slug' => 'foreign',
        ]);
    }

    public function test_cart_quantity_clear_badge_and_stock_error(): void
    {
        [$store, $token, $owner] = $this->activeStoreWithOwner('Cart Shop', '111000111:AAHcartA_storefrontxxx');
        [$storeB] = $this->activeStoreWithBot('Cart B', '222000222:AAHcartB_storefrontxxx');
        $product = $this->createPublishedProduct($owner, $store, 'Limited', 'limited', 15000);
        $product->stock_quantity = 2;
        $product->save();

        $this->openSession($store, $token, 202);

        $this->post(route('miniapp.cart.items.store', $store), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect(route('miniapp.cart', $store));

        $this->get(route('miniapp.cart', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('cart.item_count', 1)
                ->where('miniapp.cart_item_count', 1)
            );

        $itemId = (int) CartItem::query()->firstOrFail()->id;

        $this->put(route('miniapp.cart.items.update', [$store, $itemId]), [
            'quantity' => 2,
        ])->assertRedirect(route('miniapp.cart', $store));

        $this->get(route('miniapp.cart', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('cart.item_count', 2)
                ->where('miniapp.cart_item_count', 2)
            );

        $this->from(route('miniapp.cart', $store))
            ->put(route('miniapp.cart.items.update', [$store, $itemId]), [
                'quantity' => 5,
            ])
            ->assertRedirect(route('miniapp.cart', $store))
            ->assertSessionHasErrors('quantity');

        $this->delete(route('miniapp.cart.clear', $store))
            ->assertRedirect(route('miniapp.cart', $store));

        $this->get(route('miniapp.cart', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('cart.item_count', 0)
                ->where('miniapp.cart_item_count', 0)
            );

        $this->post(route('miniapp.cart.items.store', $storeB), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect(route('miniapp.boot', $storeB));
    }

    public function test_product_max_quantity_and_unpublished_denied(): void
    {
        [$store, $token, $owner] = $this->activeStoreWithOwner('Qty Shop', '111000111:AAHqtyA_storefrontxxxx');
        $finite = $this->createPublishedProduct($owner, $store, 'Finite', 'finite-p', 1000);
        $finite->stock_mode = StockMode::Finite;
        $finite->stock_quantity = 3;
        $finite->sku = 'SKU-FIN';
        $finite->save();

        $unlimited = $this->createPublishedProduct($owner, $store, 'Unlimited', 'unlimited-p', 2000);
        $unlimited->stock_mode = StockMode::Unlimited;
        $unlimited->stock_quantity = null;
        $unlimited->save();

        $manual = $this->createPublishedProduct($owner, $store, 'Manual', 'manual-p', 3000);
        $manual->stock_mode = StockMode::Manual;
        $manual->stock_quantity = 7;
        $manual->save();

        $draft = $this->catalog->create($owner, [
            'name' => 'Draft',
            'slug' => 'draft-p',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 5,
        ]);

        $this->openSession($store, $token, 303);

        $this->get(route('miniapp.products.show', [$store, 'finite-p']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('product.max_quantity', 3)
                ->where('product.sku', 'SKU-FIN')
            );

        $this->get(route('miniapp.products.show', [$store, 'unlimited-p']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('product.max_quantity', 99)
            );

        $this->get(route('miniapp.products.show', [$store, 'manual-p']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('product.max_quantity', 7)
            );

        $this->get(route('miniapp.products.show', [$store, 'draft-p']))->assertNotFound();
        $this->assertSame(ProductStatus::Draft, $draft->status);
    }

    public function test_checkout_requires_valid_mobile_and_redirects_to_payment(): void
    {
        [$store, $token, $owner] = $this->activeStoreWithOwner('Checkout Shop', '111000111:AAHchkA_storefrontxxxx');
        $product = $this->createPublishedProduct($owner, $store, 'Item', 'chk-item', 12000);
        $this->enableFreeShipping($store);
        $this->openSession($store, $token, 404);

        $this->post(route('miniapp.cart.items.store', $store), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->from(route('miniapp.checkout', $store))
            ->post(route('miniapp.checkout.place', $store), [
                'mobile' => '12345',
            ])
            ->assertRedirect(route('miniapp.checkout', $store))
            ->assertSessionHasErrors('mobile');

        $response = $this->post(route('miniapp.checkout.place', $store), [
            'mobile' => '09123334455',
        ]);

        $order = Order::query()->where('store_id', $store->id)->firstOrFail();
        $this->assertSame('09123334455', auth()->user()->fresh()->mobile);
        $response->assertRedirect(route('miniapp.orders.pay', [
            'store' => $store,
            'orderNumber' => $order->order_number,
        ]));
        $this->get(route('miniapp.orders.pay', [$store, $order->order_number]))->assertOk();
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
    ): Product {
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

    private function enableFreeShipping(Store $store): void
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
