<?php

namespace Tests\Feature\Telegram;

use App\Catalog\ProductCatalogService;
use App\Commerce\CartService;
use App\Commerce\OrderService;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StoreStatus;
use App\Models\TelegramNotificationDelivery;
use App\Models\User;
use App\Payments\PaymentService;
use App\Rules\RuleBindingService;
use App\Shipping\ShippingService;
use App\Telegram\OwnerTelegramNotifyLinkService;
use App\Telegram\TelegramBotConnectionService;
use App\Telegram\TelegramNotificationPreferenceService;
use App\Telegram\TelegramOperationalEventType;
use App\Telegram\TelegramOperationalNotifier;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Phase 9.7 — end-to-end release scenario with Http::fake only (no real Telegram).
 */
class TelegramPhase9ReleaseScenarioTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private TelegramBotConnectionService $bots;

    private OwnerTelegramNotifyLinkService $notifyLinks;

    private ProductCatalogService $catalog;

    private CartService $carts;

    private OrderService $orders;

    private PaymentService $payments;

    private ShippingService $shipping;

    private TelegramNotificationPreferenceService $preferences;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        Storage::fake('local');
        Cache::flush();

        $this->stores = app(StoreProvisioningService::class);
        $this->bots = app(TelegramBotConnectionService::class);
        $this->notifyLinks = app(OwnerTelegramNotifyLinkService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->carts = app(CartService::class);
        $this->orders = app(OrderService::class);
        $this->payments = app(PaymentService::class);
        $this->shipping = app(ShippingService::class);
        $this->preferences = app(TelegramNotificationPreferenceService::class);

        app(RuleBindingService::class)->bindPlatform('customer.max_open_orders', 50);
    }

    public function test_phase_9_release_happy_path_with_preference_skip(): void
    {
        $this->fakeTelegramOk();

        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Release QA', 'release-qa');
        $store->status = StoreStatus::Active;
        $store->save();

        $token = '444000444:AAHreleaseQaToken_xxxx';
        $bot = $this->bots->connect($owner, $store, $token);
        $secret = $bot->plaintextWebhookSecret();
        $this->assertNotNull($secret);

        // Owner one-time notify link → chat link
        $issued = $this->notifyLinks->issueForOwner($owner, $store, (string) $bot->username);
        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 97001,
            'message' => [
                'text' => '/start '.$issued['start_payload'],
                'chat' => ['id' => 88001, 'type' => 'private'],
                'from' => ['id' => 88001],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $this->assertDatabaseHas('telegram_chat_links', [
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'telegram_chat_id' => 88001,
        ]);

        // Customer /start capture
        $customer = User::factory()->customer()->create([
            'name' => 'Release Customer',
            'telegram_user_id' => 88002,
        ]);
        $this->fakeTelegramOk();
        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 97002,
            'message' => [
                'text' => '/start',
                'chat' => ['id' => 88002, 'type' => 'private'],
                'from' => ['id' => 88002, 'first_name' => 'Buyer'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $this->assertDatabaseHas('telegram_chat_links', [
            'store_id' => $store->id,
            'user_id' => $customer->id,
            'telegram_chat_id' => 88002,
        ]);

        $this->shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);
        $this->configureStoreCardDestination($store);

        $product = $this->catalog->create($owner, [
            'name' => 'Release Item',
            'slug' => 'release-item',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 25000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 10,
        ]);
        $product = $this->catalog->publish($owner, $product);

        $this->fakeTelegramOk();
        TelegramNotificationDelivery::query()->delete();

        $this->carts->addItem($customer, $store, $product->id, 1);
        $order = $this->orders->checkout($customer, $store);

        $orderNewKey = sprintf('tg:order_new:%d:%d:%d', $store->id, $order->id, $owner->id);
        $orderNew = TelegramNotificationDelivery::query()->where('idempotency_key', $orderNewKey)->first();
        $this->assertNotNull($orderNew);
        $this->assertSame(TelegramOperationalEventType::ORDER_NEW, $orderNew->event_type);
        $this->assertSame('sent', $orderNew->fresh()->status);
        $this->assertGreaterThan(0, $owner->fresh()->notifications()->count());

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'sendMessage')
            && ($r->data()['chat_id'] ?? null) == 88001);

        $this->fakeTelegramOk();
        $admin = User::factory()->platformAdmin()->create();
        $payment = $this->payments->createForOrder($customer, $order->fresh(), PaymentMethod::CardToCard, 'release-pay-ok');
        $receipt = UploadedFile::fake()->create('receipt.jpg', 40, 'image/jpeg');
        $payment = $this->payments->submitCardToCardEvidence($customer, $payment, [
            'payer_name' => 'Buyer',
            'transfer_reference' => 'TRX-REL-1',
            'transferred_at' => now()->toIso8601String(),
        ], $receipt);
        $approved = $this->payments->approveManualPayment($admin, $payment);

        $payKey = sprintf(
            'tg:payment:%d:%d:%s:%d',
            $store->id,
            $approved->id,
            PaymentStatus::Succeeded->value,
            $customer->id,
        );
        $payDelivery = TelegramNotificationDelivery::query()->where('idempotency_key', $payKey)->first();
        $this->assertNotNull($payDelivery);
        $this->assertSame('sent', $payDelivery->fresh()->status);
        $this->assertGreaterThan(0, $customer->fresh()->notifications()->count());

        // Payment failure path (second order)
        $this->fakeTelegramOk();
        $this->carts->addItem($customer, $store, $product->id, 1);
        $orderFail = $this->orders->checkout($customer, $store);
        $failPayment = $this->payments->createForOrder($customer, $orderFail, PaymentMethod::CardToCard, 'release-pay-fail');
        $failReceipt = UploadedFile::fake()->create('receipt-fail.jpg', 40, 'image/jpeg');
        $failPayment = $this->payments->submitCardToCardEvidence($customer, $failPayment, [
            'payer_name' => 'Buyer',
            'transfer_reference' => 'TRX-REL-2',
            'transferred_at' => now()->toIso8601String(),
        ], $failReceipt);
        $failed = $this->payments->rejectManualPayment($admin, $failPayment, 'Mismatch');
        $failKey = sprintf(
            'tg:payment:%d:%d:%s:%d',
            $store->id,
            $failed->id,
            PaymentStatus::Failed->value,
            $customer->id,
        );
        $failDelivery = TelegramNotificationDelivery::query()->where('idempotency_key', $failKey)->first();
        $this->assertNotNull($failDelivery);
        $this->assertSame('sent', $failDelivery->fresh()->status);

        $this->fakeTelegramOk();
        $this->orders->transitionStatus($owner, $order->fresh(), OrderStatus::Processing);

        $statusKey = sprintf(
            'tg:order_status:%d:%d:%s:%d',
            $store->id,
            $order->id,
            OrderStatus::Processing->value,
            $customer->id,
        );
        $statusDelivery = TelegramNotificationDelivery::query()->where('idempotency_key', $statusKey)->first();
        $this->assertNotNull($statusDelivery);
        $this->assertSame('sent', $statusDelivery->fresh()->status);
        $this->assertSame((int) $customer->id, (int) $statusDelivery->user_id);

        // Preference disable → skipped, no HTTP sendMessage
        $this->preferences->updateFor($store, $owner, [
            'order_new' => false,
            'order_status' => true,
            'payment_outcome' => true,
            'billing_warning' => true,
        ]);

        $this->fakeTelegramOk();
        $skipped = app(TelegramOperationalNotifier::class)->enqueue(
            $store,
            $owner,
            TelegramOperationalEventType::ORDER_NEW,
            'tg:release:pref-skip:1',
            'Should be skipped',
        );
        $this->assertSame('skipped', $skipped->status);
        $this->assertSame('preference_disabled', $skipped->last_error);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'sendMessage'));
    }

    private function fakeTelegramOk(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'getMe')) {
                return Http::response([
                    'ok' => true,
                    'result' => [
                        'id' => 980100,
                        'is_bot' => true,
                        'first_name' => 'Release',
                        'username' => 'release_qa_bot',
                    ],
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });
    }
}
