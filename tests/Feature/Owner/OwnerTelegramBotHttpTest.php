<?php

namespace Tests\Feature\Owner;

use App\Models\TelegramBot;
use App\Models\User;
use App\Telegram\TelegramBotConnectionService;
use App\Tenancy\StoreProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OwnerTelegramBotHttpTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->stores = app(StoreProvisioningService::class);
    }

    public function test_owner_can_connect_via_http_and_token_never_in_props(): void
    {
        $this->fakeTelegramOk([
            'id' => 810001,
            'first_name' => 'HTTP Bot',
            'username' => 'http_bot',
        ]);

        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'HTTP Bot Store', 'http-bot-store');
        $token = '111000111:AAHhttpOwnerToken_xxxxxxxx';

        $this->actingAs($owner)
            ->post(route('owner.telegram-bot.connect'), ['bot_token' => $token])
            ->assertRedirect(route('owner.telegram-bot.show'));

        $this->actingAs($owner)
            ->get(route('owner.telegram-bot.show'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Owner/TelegramBot')
                ->where('bot.connection_status', 'connected')
                ->where('bot.username', 'http_bot')
                ->where('can_manage', true)
                ->missing('bot.bot_token')
                ->missing('bot.webhook_secret')
                ->where('mini_app_url', fn ($url) => is_string($url) && str_contains($url, '/m/http-bot-store'))
            );

        $page = $this->actingAs($owner)->get(route('owner.telegram-bot.show'));
        $this->assertStringNotContainsString($token, $page->getContent());

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'setWebhook'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'setChatMenuButton'));
    }

    public function test_invalid_token_rejected(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => false], 401),
        ]);

        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Bad Token Store');

        $this->actingAs($owner)
            ->from(route('owner.telegram-bot.show'))
            ->post(route('owner.telegram-bot.connect'), [
                'bot_token' => '111000111:AAHbadHttpToken_xxxxxxxxxx',
            ])
            ->assertRedirect(route('owner.telegram-bot.show'))
            ->assertSessionHasErrors('bot_token');

        $this->assertDatabaseCount('telegram_bots', 0);
    }

    public function test_store_admin_can_view_but_not_connect(): void
    {
        $this->fakeTelegramOk([
            'id' => 810002,
            'first_name' => 'Admin Bot',
            'username' => 'admin_http_bot',
        ]);

        $owner = User::factory()->storeOwner()->create();
        $admin = User::factory()->storeAdmin()->create();
        $store = $this->stores->createForOwner($owner, 'Admin HTTP Bot');
        $this->stores->assignAdmin($store, $admin);

        app(TelegramBotConnectionService::class)
            ->connect($owner, $store, '111000111:AAHadminHttpTok_xxxxxxxxx');

        $this->actingAs($admin)
            ->get(route('owner.telegram-bot.show'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('can_manage', false));

        $this->actingAs($admin)
            ->post(route('owner.telegram-bot.connect'), [
                'bot_token' => '111000111:AAHadminHttpTok_xxxxxxxxx',
            ])
            ->assertForbidden();
    }

    public function test_customer_denied(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Cust Deny');
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)
            ->get(route('owner.telegram-bot.show'))
            ->assertForbidden();
    }

    public function test_disconnect_deletes_webhook(): void
    {
        $this->fakeTelegramOk([
            'id' => 810003,
            'first_name' => 'Disc',
            'username' => 'disc_bot',
        ]);

        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Disconnect HTTP');
        app(TelegramBotConnectionService::class)
            ->connect($owner, $store, '111000111:AAHdiscHttpToken_xxxxxxxx');

        $this->actingAs($owner)
            ->post(route('owner.telegram-bot.disconnect'))
            ->assertRedirect(route('owner.telegram-bot.show'));

        $bot = TelegramBot::query()->where('store_id', $store->id)->first();
        $this->assertSame('disconnected', $bot->connection_status->value);
        $this->assertFalse($bot->hasStoredToken());
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'deleteWebhook'));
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
}
