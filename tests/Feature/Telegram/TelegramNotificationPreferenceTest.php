<?php

namespace Tests\Feature\Telegram;

use App\Enums\StoreStatus;
use App\Models\Store;
use App\Models\TelegramChatLink;
use App\Models\User;
use App\Telegram\TelegramBotConnectionService;
use App\Telegram\TelegramNotificationPreferenceService;
use App\Telegram\TelegramOperationalEventType;
use App\Telegram\TelegramOperationalNotifier;
use App\Tenancy\StoreProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TelegramNotificationPreferenceTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private TelegramBotConnectionService $bots;

    private TelegramNotificationPreferenceService $preferences;

    private TelegramOperationalNotifier $notifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->stores = app(StoreProvisioningService::class);
        $this->bots = app(TelegramBotConnectionService::class);
        $this->preferences = app(TelegramNotificationPreferenceService::class);
        $this->notifier = app(TelegramOperationalNotifier::class);
    }

    public function test_defaults_are_all_enabled_when_row_missing(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Pref Store', 'pref-store');

        $prefs = $this->preferences->getFor($store, $owner);

        $this->assertSame([
            'order_new' => true,
            'order_status' => true,
            'payment_outcome' => true,
            'billing_warning' => true,
        ], $prefs);
        $this->assertTrue($this->preferences->isEnabled($store, $owner, TelegramOperationalEventType::ORDER_NEW));
        $this->assertDatabaseCount('telegram_notification_preferences', 0);
    }

    public function test_owner_can_save_and_toggle_preferences(): void
    {
        [$owner, $store] = $this->seedOwnerStore();

        $this->actingAs($owner)
            ->get(route('owner.telegram-bot.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Owner/TelegramBot')
                ->where('telegram_preferences.order_new', true)
                ->where('telegram_preferences.billing_warning', true));

        $this->actingAs($owner)
            ->post(route('owner.telegram-bot.notification-preferences'), [
                'order_new' => false,
                'order_status' => true,
                'payment_outcome' => false,
                'billing_warning' => true,
            ])
            ->assertRedirect(route('owner.telegram-bot.show'));

        $this->assertDatabaseHas('telegram_notification_preferences', [
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'order_new' => 0,
            'order_status' => 1,
            'payment_outcome' => 0,
            'billing_warning' => 1,
        ]);

        $this->actingAs($owner)
            ->post(route('owner.telegram-bot.notification-preferences'), [
                'order_new' => true,
                'order_status' => true,
                'payment_outcome' => true,
                'billing_warning' => true,
            ])
            ->assertRedirect(route('owner.telegram-bot.show'));

        $this->assertTrue($this->preferences->isEnabled($store->fresh(), $owner->fresh(), TelegramOperationalEventType::ORDER_NEW));
        $this->assertTrue($this->preferences->isEnabled($store, $owner, TelegramOperationalEventType::PAYMENT_OUTCOME));
    }

    public function test_owner_validation_rejects_incomplete_payload(): void
    {
        [$owner] = $this->seedOwnerStore();

        $this->actingAs($owner)
            ->from(route('owner.telegram-bot.show'))
            ->post(route('owner.telegram-bot.notification-preferences'), [
                'order_new' => true,
            ])
            ->assertRedirect(route('owner.telegram-bot.show'))
            ->assertSessionHasErrors(['order_status', 'payment_outcome', 'billing_warning']);
    }

    public function test_customer_can_save_preferences_in_mini_app(): void
    {
        [$owner, $store, $token] = $this->seedOwnerStoreWithBot();
        $customer = User::factory()->customer()->create(['telegram_user_id' => 55001]);
        $this->openMiniAppSession($store, $token, 55001);

        $this->get(route('miniapp.settings.show', $store))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('MiniApp/Settings')
                ->where('telegram_preferences.order_status', true));

        $this->post(route('miniapp.settings.telegram-preferences', $store), [
            'order_new' => true,
            'order_status' => false,
            'payment_outcome' => false,
            'billing_warning' => true,
        ])->assertRedirect(route('miniapp.settings.show', $store));

        $this->assertDatabaseHas('telegram_notification_preferences', [
            'store_id' => $store->id,
            'user_id' => $customer->id,
            'order_status' => 0,
            'payment_outcome' => 0,
        ]);

        $this->post(route('miniapp.settings.telegram-preferences', $store), [
            'order_new' => true,
            'order_status' => true,
            'payment_outcome' => true,
            'billing_warning' => true,
        ])->assertRedirect(route('miniapp.settings.show', $store));

        $this->assertTrue($this->preferences->isEnabled($store, $customer->fresh(), TelegramOperationalEventType::ORDER_STATUS));
    }

    public function test_tenant_isolation_and_user_scoped_preferences(): void
    {
        [$ownerA, $storeA] = $this->seedOwnerStore('Iso A', 'pref-iso-a');
        $ownerB = User::factory()->storeOwner()->create();
        $storeB = $this->stores->createForOwner($ownerB, 'Iso B', 'pref-iso-b');

        $this->preferences->updateFor($storeA, $ownerA, [
            'order_new' => false,
            'order_status' => true,
            'payment_outcome' => true,
            'billing_warning' => true,
        ]);

        $this->assertFalse($this->preferences->isEnabled($storeA, $ownerA, TelegramOperationalEventType::ORDER_NEW));
        $this->assertTrue($this->preferences->isEnabled($storeB, $ownerB, TelegramOperationalEventType::ORDER_NEW));

        $this->actingAs($ownerB)
            ->post(route('owner.telegram-bot.notification-preferences'), [
                'order_new' => false,
                'order_status' => false,
                'payment_outcome' => false,
                'billing_warning' => false,
            ])
            ->assertRedirect(route('owner.telegram-bot.show'));

        $this->assertDatabaseHas('telegram_notification_preferences', [
            'store_id' => $storeB->id,
            'user_id' => $ownerB->id,
            'order_new' => 0,
        ]);
        $this->assertDatabaseMissing('telegram_notification_preferences', [
            'store_id' => $storeA->id,
            'user_id' => $ownerB->id,
        ]);
        $this->assertFalse($this->preferences->getFor($storeA, $ownerA)['order_new']);
    }

    public function test_customer_cannot_change_owner_preferences(): void
    {
        [$owner, $store, $token] = $this->seedOwnerStoreWithBot();
        $customer = User::factory()->customer()->create(['telegram_user_id' => 55002]);

        $this->preferences->updateFor($store, $owner, [
            'order_new' => true,
            'order_status' => true,
            'payment_outcome' => true,
            'billing_warning' => true,
        ]);

        $this->openMiniAppSession($store, $token, 55002);
        $this->post(route('miniapp.settings.telegram-preferences', $store), [
            'order_new' => false,
            'order_status' => false,
            'payment_outcome' => false,
            'billing_warning' => false,
        ])->assertRedirect(route('miniapp.settings.show', $store));

        $this->assertTrue($this->preferences->getFor($store, $owner)['order_new']);
        $this->assertFalse($this->preferences->getFor($store, $customer->fresh())['order_new']);
    }

    public function test_owner_cannot_change_customer_preferences_via_owner_route(): void
    {
        [$owner, $store] = $this->seedOwnerStore();
        $customer = User::factory()->customer()->create();

        $this->preferences->updateFor($store, $customer, [
            'order_new' => true,
            'order_status' => false,
            'payment_outcome' => true,
            'billing_warning' => true,
        ]);

        $this->actingAs($owner)
            ->post(route('owner.telegram-bot.notification-preferences'), [
                'order_new' => false,
                'order_status' => true,
                'payment_outcome' => false,
                'billing_warning' => false,
            ])
            ->assertRedirect(route('owner.telegram-bot.show'));

        $this->assertFalse($this->preferences->getFor($store, $owner)['order_new']);
        $this->assertFalse($this->preferences->getFor($store, $customer)['order_status']);
        $this->assertTrue($this->preferences->getFor($store, $customer)['order_new']);
    }

    public function test_notifier_reads_preference_service_and_skips_without_http(): void
    {
        [$owner, $store] = $this->seedOwnerStoreWithBot();
        TelegramChatLink::query()->create([
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'telegram_chat_id' => 77001,
            'telegram_user_id' => 77001,
            'linked_at' => now(),
        ]);

        $this->preferences->updateFor($store, $owner, [
            'order_new' => false,
            'order_status' => true,
            'payment_outcome' => true,
            'billing_warning' => true,
        ]);

        Http::fake(fn () => Http::response(['ok' => true, 'result' => true]));

        $delivery = $this->notifier->enqueue(
            $store,
            $owner,
            TelegramOperationalEventType::ORDER_NEW,
            'tg:pref-svc:1',
            'Should skip',
        );

        $this->assertSame('skipped', $delivery->status);
        $this->assertSame('preference_disabled', $delivery->last_error);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'sendMessage'));

        $enabled = $this->notifier->enqueue(
            $store,
            $owner,
            TelegramOperationalEventType::BILLING_WARNING,
            'tg:pref-svc:2',
            'Should send',
        );
        $this->assertContains($enabled->fresh()->status, ['pending', 'sent']);
    }

    public function test_disable_each_event_independently(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Each Event', 'each-event');

        foreach (TelegramNotificationPreferenceService::EVENT_KEYS as $key) {
            $payload = [
                'order_new' => true,
                'order_status' => true,
                'payment_outcome' => true,
                'billing_warning' => true,
            ];
            $payload[$key] = false;
            $this->preferences->updateFor($store, $owner, $payload);

            foreach (TelegramNotificationPreferenceService::EVENT_KEYS as $check) {
                $this->assertSame(
                    $check !== $key,
                    $this->preferences->isEnabled($store, $owner, $check),
                    "Expected {$check} enabled=".($check !== $key ? 'true' : 'false'),
                );
            }
        }
    }

    /**
     * @return array{0: User, 1: Store}
     */
    private function seedOwnerStore(string $name = 'Pref Owner', string $slug = 'pref-owner'): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, $name, $slug);
        $store->status = StoreStatus::Active;
        $store->save();

        return [$owner, $store->fresh()];
    }

    /**
     * @return array{0: User, 1: Store, 2: string}
     */
    private function seedOwnerStoreWithBot(string $name = 'Pref Bot', string $slug = 'pref-bot'): array
    {
        $this->fakeTelegramOk();
        [$owner, $store] = $this->seedOwnerStore($name, $slug);
        $token = '333000333:AAHprefToken_'.substr(md5($slug), 0, 12);
        $this->bots->connect($owner, $store, $token);

        return [$owner, $store->fresh(), $token];
    }

    private function openMiniAppSession(Store $store, string $token, int $telegramUserId): void
    {
        $initData = $this->signedInitData($token, [
            'id' => $telegramUserId,
            'first_name' => 'Pref',
            'username' => 'pref_user',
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

    private function fakeTelegramOk(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'getMe')) {
                return Http::response([
                    'ok' => true,
                    'result' => [
                        'id' => 970000 + random_int(1, 20000),
                        'is_bot' => true,
                        'first_name' => 'Pref',
                        'username' => 'pref_ops_bot',
                    ],
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });
    }
}
