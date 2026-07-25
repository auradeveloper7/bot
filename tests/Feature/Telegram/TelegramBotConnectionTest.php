<?php

namespace Tests\Feature\Telegram;

use App\Enums\TelegramBotConnectionStatus;
use App\Models\TelegramBot;
use App\Models\User;
use App\Telegram\TelegramBotConnectionService;
use App\Tenancy\StoreProvisioningService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramBotConnectionTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private TelegramBotConnectionService $bots;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stores = app(StoreProvisioningService::class);
        $this->bots = app(TelegramBotConnectionService::class);
    }

    public function test_owner_can_connect_bot_and_token_is_hidden(): void
    {
        $this->fakeTelegramApi([
            '111000111:AAHsecretTokenValue_ForTestsOnly' => [
                'id' => 555001,
                'first_name' => 'Aura Bot',
                'username' => 'aura_v1_bot',
            ],
        ]);

        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Bot Store');
        $token = '111000111:AAHsecretTokenValue_ForTestsOnly';

        $bot = $this->bots->connect($owner, $store, $token);

        $this->assertSame(TelegramBotConnectionStatus::Connected, $bot->connection_status);
        $this->assertSame(555001, $bot->telegram_bot_id);
        $this->assertSame('aura_v1_bot', $bot->username);
        $this->assertSame('Aura Bot', $bot->display_name);
        $this->assertTrue($bot->hasStoredToken());
        $this->assertNotEmpty($bot->webhook_public_id);
        $this->assertTrue($bot->hasWebhookSecret());
        $this->assertNotNull($bot->webhook_synced_at);
        $this->assertNotNull($bot->menu_button_synced_at);
        $this->assertArrayNotHasKey('bot_token', $bot->toArray());
        $this->assertArrayNotHasKey('bot_token', $bot->safeStatus());
        $this->assertArrayNotHasKey('webhook_secret', $bot->safeStatus());
        $this->assertStringNotContainsString($token, $bot->toJson());
        $this->assertSame($token, $bot->plaintextToken());

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'setWebhook'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'setChatMenuButton'));
    }

    public function test_failed_get_me_does_not_persist_token(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Unauthorized'], 401),
        ]);

        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Fail Store');

        try {
            $this->bots->connect($owner, $store, '111000111:AAHbadTokenValue_xxxxxx');
            $this->fail('Expected RuntimeException');
        } catch (\RuntimeException $e) {
            $this->assertSame('Telegram rejected the bot token.', $e->getMessage());
        }

        $this->assertDatabaseCount('telegram_bots', 0);
    }

    public function test_one_bot_per_store_replace_is_atomic(): void
    {
        $this->fakeTelegramApi([
            '111000111:AAHfirstTokenValue_xxxxxx' => [
                'id' => 1001,
                'first_name' => 'First',
                'username' => 'first_bot',
            ],
            '222000222:AAHsecondTokenValue_xxxxx' => [
                'id' => 1002,
                'first_name' => 'Second',
                'username' => 'second_bot',
            ],
        ]);

        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Replace Store');

        $this->bots->connect($owner, $store, '111000111:AAHfirstTokenValue_xxxxxx');
        $this->bots->connect($owner, $store, '222000222:AAHsecondTokenValue_xxxxx');

        $this->assertDatabaseCount('telegram_bots', 1);
        $bot = TelegramBot::query()->where('store_id', $store->id)->first();
        $this->assertSame(1002, $bot->telegram_bot_id);
        $this->assertSame('second_bot', $bot->username);
    }

    public function test_telegram_bot_id_unique_across_platform(): void
    {
        $this->fakeTelegramApi([
            '111000111:AAHtokenAValue_xxxxxxxxx' => [
                'id' => 777001,
                'first_name' => 'Shared',
                'username' => 'shared_bot',
            ],
        ]);

        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $storeA = $this->stores->createForOwner($ownerA, 'A');
        $storeB = $this->stores->createForOwner($ownerB, 'B');

        $this->bots->connect($ownerA, $storeA, '111000111:AAHtokenAValue_xxxxxxxxx');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('This Telegram bot is already connected to another store.');
        $this->bots->connect($ownerB, $storeB, '111000111:AAHtokenAValue_xxxxxxxxx');
    }

    public function test_store_admin_can_view_status_but_cannot_manage(): void
    {
        $this->fakeTelegramApi([
            '111000111:AAHadminViewToken_xxxxxxx' => [
                'id' => 888001,
                'first_name' => 'Admin View',
                'username' => 'admin_view_bot',
            ],
        ]);

        $owner = User::factory()->storeOwner()->create();
        $admin = User::factory()->storeAdmin()->create();
        $store = $this->stores->createForOwner($owner, 'Admin View Store');
        $this->stores->assignAdmin($store, $admin);
        $this->bots->connect($owner, $store, '111000111:AAHadminViewToken_xxxxxxx');

        $status = $this->bots->safeStatusFor($admin, $store);
        $this->assertSame('connected', $status['connection_status']);
        $this->assertArrayNotHasKey('bot_token', $status);
        $this->assertArrayHasKey('mini_app_url', $status);
        $this->assertFalse($status['can_manage']);

        $this->expectException(AuthorizationException::class);
        $this->bots->disconnect($admin, $store);
    }

    public function test_customer_cannot_view_or_manage_bot(): void
    {
        $this->fakeTelegramApi([
            '111000111:AAHcustDenyToken_xxxxxxxx' => [
                'id' => 999001,
                'first_name' => 'Cust',
                'username' => 'cust_bot',
            ],
        ]);

        $owner = User::factory()->storeOwner()->create();
        $customer = User::factory()->customer()->create();
        $store = $this->stores->createForOwner($owner, 'Customer Deny Bot');
        $this->bots->connect($owner, $store, '111000111:AAHcustDenyToken_xxxxxxxx');

        try {
            $this->bots->safeStatusFor($customer, $store);
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException) {
            // expected
        }

        $this->expectException(AuthorizationException::class);
        $this->bots->connect($customer, $store, '111000111:AAHcustDenyToken_xxxxxxxx');
    }

    public function test_platform_admin_can_manage_any_store_bot(): void
    {
        $this->fakeTelegramApi([
            '111000111:AAHplatTokenValue_xxxxxxx' => [
                'id' => 444001,
                'first_name' => 'Plat',
                'username' => 'plat_bot',
            ],
        ]);

        $owner = User::factory()->storeOwner()->create();
        $platform = User::factory()->platformAdmin()->create();
        $store = $this->stores->createForOwner($owner, 'Platform Bot Store');

        $bot = $this->bots->connect($platform, $store, '111000111:AAHplatTokenValue_xxxxxxx');
        $this->assertSame(TelegramBotConnectionStatus::Connected, $bot->connection_status);

        $disconnected = $this->bots->disconnect($platform, $store);
        $this->assertSame(TelegramBotConnectionStatus::Disconnected, $disconnected->connection_status);
        $this->assertFalse($disconnected->hasStoredToken());
        $this->assertNull($disconnected->telegram_bot_id);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'deleteWebhook'));
    }

    public function test_owner_cannot_manage_another_stores_bot(): void
    {
        $this->fakeTelegramApi([
            '111000111:AAHcrossTenantToken_xxxxx' => [
                'id' => 333001,
                'first_name' => 'X',
                'username' => 'x_bot',
            ],
        ]);

        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $storeB = $this->stores->createForOwner($ownerB, 'Other');

        $this->expectException(AuthorizationException::class);
        $this->bots->connect($ownerA, $storeB, '111000111:AAHcrossTenantToken_xxxxx');
    }

    public function test_revalidate_marks_invalid_without_clearing_identity_on_soft_fail(): void
    {
        $getMeCount = 0;
        Http::fake(function (Request $request) use (&$getMeCount) {
            if (str_contains($request->url(), 'getMe')) {
                $getMeCount++;
                if ($getMeCount === 1) {
                    return Http::response([
                        'ok' => true,
                        'result' => ['id' => 222001, 'first_name' => 'Ok', 'username' => 'ok_bot'],
                    ]);
                }

                return Http::response(['ok' => false, 'description' => 'Unauthorized'], 401);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });

        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Revalidate Store');
        $this->bots->connect($owner, $store, '111000111:AAHrevalidateToken_xxxxxx');

        try {
            $this->bots->revalidate($owner, $store);
            $this->fail('Expected RuntimeException');
        } catch (\RuntimeException) {
            // expected
        }

        $bot = TelegramBot::query()->where('store_id', $store->id)->first();
        $this->assertSame(TelegramBotConnectionStatus::Invalid, $bot->connection_status);
        $this->assertTrue($bot->hasStoredToken());
        $this->assertSame(222001, $bot->telegram_bot_id);
    }

    public function test_identity_fields_come_from_get_me_not_caller(): void
    {
        $this->fakeTelegramApi([
            '111000111:AAHderiveIdentityToken_xxx' => [
                'id' => 666001,
                'first_name' => 'FromTelegram',
                'username' => 'from_telegram_bot',
            ],
        ]);

        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Derive Identity');
        $bot = $this->bots->connect($owner, $store, '111000111:AAHderiveIdentityToken_xxx');

        $this->assertSame('FromTelegram', $bot->display_name);
        $this->assertSame('from_telegram_bot', $bot->username);
        $this->assertSame(666001, $bot->telegram_bot_id);
    }

    public function test_menu_button_uses_store_mini_app_url(): void
    {
        $this->fakeTelegramApi([
            '111000111:AAHmenuButtonToken_xxxxxxx' => [
                'id' => 700001,
                'first_name' => 'Menu',
                'username' => 'menu_bot',
            ],
        ]);

        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Menu Store', 'menu-store-slug');
        $this->bots->connect($owner, $store, '111000111:AAHmenuButtonToken_xxxxxxx');

        Http::assertSent(function (Request $request) use ($store) {
            if (! str_contains($request->url(), 'setChatMenuButton')) {
                return false;
            }
            $data = $request->data();
            $url = $data['menu_button']['web_app']['url'] ?? '';

            return is_string($url) && str_contains($url, '/m/'.$store->slug);
        });
    }

    /**
     * @param  array<string, array{id:int, first_name:string, username:string}>  $identitiesByToken
     */
    private function fakeTelegramApi(array $identitiesByToken): void
    {
        Http::fake(function (Request $request) use ($identitiesByToken) {
            $url = $request->url();
            if (str_contains($url, 'getMe')) {
                foreach ($identitiesByToken as $token => $identity) {
                    if (str_contains($url, rawurlencode($token)) || str_contains($url, $token)) {
                        return Http::response([
                            'ok' => true,
                            'result' => array_merge(['is_bot' => true], $identity),
                        ]);
                    }
                }

                $first = reset($identitiesByToken);

                return Http::response([
                    'ok' => true,
                    'result' => array_merge(['is_bot' => true], $first ?: [
                        'id' => 1,
                        'first_name' => 'Bot',
                        'username' => 'bot',
                    ]),
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });
    }
}
