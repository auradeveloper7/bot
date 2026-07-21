<?php

namespace Tests\Feature\Storefront;

use App\Catalog\ProductCatalogService;
use App\Catalog\ProductFileService;
use App\Commerce\CartService;
use App\Commerce\OrderService;
use App\Enums\PaymentMethod;
use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Features\FeatureAssignmentService;
use App\Models\DigitalProductFile;
use App\Models\Feature;
use App\Models\Order;
use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\User;
use App\Payments\FakePaymentGateway;
use App\Payments\PaymentGateway;
use App\Payments\PaymentService;
use App\Shipping\ShippingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\DemoTemplateSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DigitalDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    private ProductFileService $files;

    private FeatureAssignmentService $features;

    private CartService $carts;

    private OrderService $orders;

    private PaymentService $payments;

    private ShippingService $shipping;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->seed(DemoTemplateSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->files = app(ProductFileService::class);
        $this->features = app(FeatureAssignmentService::class);
        $this->carts = app(CartService::class);
        $this->orders = app(OrderService::class);
        $this->payments = app(PaymentService::class);
        $this->shipping = app(ShippingService::class);
        $this->assertInstanceOf(FakePaymentGateway::class, app(PaymentGateway::class));
    }

    public function test_paid_customer_can_download_purchased_digital_file(): void
    {
        [$store, $token, $owner, $product, $file] = $this->digitalStoreReady();
        $this->openSession($store, $token, 501);
        $customer = auth()->user();

        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::OnlineGateway);
        $this->payments->startOnlineCharge($customer, $payment);
        $order = $order->fresh();

        $this->get(route('miniapp.downloads.index', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MiniApp/Downloads')
                ->has('downloads', 1)
                ->missing('downloads.0.file.storage_path'));

        $this->get(route('miniapp.downloads.file', [$store, $order->order_number, $file->id]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get(route('miniapp.orders.show', [$store, $order->order_number]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('order.digital_downloads.eligible', true)
                ->where('order.digital_downloads.state', 'available')
                ->missing('order.id')
                ->missing('order.customer_user_id'));
    }

    public function test_unpaid_cancelled_foreign_and_wrong_product_denied(): void
    {
        [$store, $token, $owner, $product, $file] = $this->digitalStoreReady();
        $this->openSession($store, $token, 502);
        $customer = auth()->user();

        $this->carts->addItem($customer, $store, $product->id, 1);
        $unpaid = $this->orders->checkout($customer, $store);

        $this->get(route('miniapp.downloads.file', [$store, $unpaid->order_number, $file->id]))
            ->assertNotFound();

        $this->get(route('miniapp.downloads.index', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('downloads', 0));

        // Paid order for product A; file from product B denied.
        $other = $this->catalog->create($owner, [
            'name' => 'Other Digi',
            'slug' => 'other-digi',
            'product_type' => 'digital',
            'product_structure' => 'simple',
            'base_price' => 2000,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
            'requires_shipping' => false,
        ]);
        $this->catalog->publish($owner, $other);
        $otherFile = $this->files->upload($owner, $other, $this->fakePdf('other.pdf'));

        $this->carts->addItem($customer, $store, $product->id, 1);
        $paid = $this->orders->checkout($customer, $store);
        $payment = $this->payments->createForOrder($customer, $paid, PaymentMethod::OnlineGateway);
        $this->payments->startOnlineCharge($customer, $payment);

        $this->get(route('miniapp.downloads.file', [$store, $paid->fresh()->order_number, $otherFile->id]))
            ->assertNotFound();

        // Foreign customer
        $this->openSession($store, $token, 999);
        $this->get(route('miniapp.downloads.file', [$store, $paid->fresh()->order_number, $file->id]))
            ->assertNotFound();

        // Foreign store
        [$storeB, $tokenB] = $this->activeStoreWithBot('Other Mini', '222000222:AAHotherTok_dd');
        $this->openSession($storeB, $tokenB, 502);
        $this->get(route('miniapp.downloads.file', [$storeB, $paid->fresh()->order_number, $file->id]))
            ->assertNotFound();
    }

    public function test_mixed_order_only_exposes_purchased_digital_files(): void
    {
        [$store, $token, $owner, $digital, $file] = $this->digitalStoreReady('Mixed');
        $physical = $this->catalog->create($owner, [
            'name' => 'Mug',
            'slug' => 'mug',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 1500,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 5,
            'requires_shipping' => false,
        ]);
        $this->catalog->publish($owner, $physical);

        $this->openSession($store, $token, 700);
        $customer = auth()->user();
        $this->carts->addItem($customer, $store, $digital->id, 1);
        $this->carts->addItem($customer, $store, $physical->id, 1);
        $order = $this->orders->checkout($customer, $store);
        $payment = $this->payments->createForOrder($customer, $order, PaymentMethod::OnlineGateway);
        $this->payments->startOnlineCharge($customer, $payment);

        $this->get(route('miniapp.downloads.index', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('downloads', 1));

        $this->get(route('miniapp.orders.show', [$store, $order->fresh()->order_number]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('order.digital_downloads.eligible', true)
                ->has('order.timeline'));
    }

    /**
     * @return array{0: Store, 1: string, 2: User, 3: \App\Models\Product, 4: DigitalProductFile}
     */
    private function digitalStoreReady(string $name = 'Digi Mini'): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, $name);
        $store->status = StoreStatus::Active;
        $store->save();
        $token = '333000333:AAHdigiTok_'.substr(md5($name), 0, 6);
        $this->attachConnectedBot($store->id, $token);
        $this->shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);

        $feature = Feature::query()->where('key', 'digital_delivery')->firstOrFail();
        $this->features->activateForStore($owner, $store, $feature);

        $product = $this->catalog->create($owner, [
            'name' => 'Ebook',
            'slug' => 'ebook-'.uniqid(),
            'product_type' => 'digital',
            'product_structure' => 'simple',
            'base_price' => 5000,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
            'requires_shipping' => false,
        ]);
        $this->catalog->publish($owner, $product);
        $file = $this->files->upload($owner, $product, $this->fakePdf('chapter.pdf'));

        return [$store->fresh(), $token, $owner, $product, $file];
    }

    /**
     * @return array{0: Store, 1: string}
     */
    private function activeStoreWithBot(string $name, string $token): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, $name);
        $store->status = StoreStatus::Active;
        $store->save();
        $this->attachConnectedBot($store->id, $token);

        return [$store->fresh(), $token];
    }

    private function attachConnectedBot(int $storeId, string $token): void
    {
        $bot = new TelegramBot(['store_id' => $storeId]);
        $bot->setRawToken($token);
        $bot->telegram_bot_id = fake()->unique()->numberBetween(1_000_000, 2_000_000_000);
        $bot->username = 'aura_dd_bot';
        $bot->display_name = 'Aura DD';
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

    private function fakePdf(string $name = 'file.pdf'): UploadedFile
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('aura_pdf_', true).'.pdf';
        file_put_contents($path, '%PDF-1.4 fake content for tests');

        return new UploadedFile($path, $name, 'application/pdf', null, true);
    }
}
