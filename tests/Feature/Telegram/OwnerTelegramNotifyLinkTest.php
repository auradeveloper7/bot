<?php

namespace Tests\Feature\Telegram;

use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\TelegramChatLink;
use App\Models\User;
use App\Telegram\OwnerTelegramNotifyLinkService;
use App\Telegram\TelegramBotConnectionService;
use App\Tenancy\StoreProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OwnerTelegramNotifyLinkTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private TelegramBotConnectionService $bots;

    private OwnerTelegramNotifyLinkService $notifyLinks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->stores = app(StoreProvisioningService::class);
        $this->bots = app(TelegramBotConnectionService::class);
        $this->notifyLinks = app(OwnerTelegramNotifyLinkService::class);
        Cache::flush();
    }

    public function test_owner_can_issue_notify_code_for_own_store(): void
    {
        $this->fakeTelegramOk();
        [$owner, $store] = $this->connectedOwnerStore();

        $issued = $this->notifyLinks->issueForOwner($owner, $store, 'webhook_bot');

        $this->assertStringStartsWith('notify_', $issued['start_payload']);
        $this->assertMatchesRegularExpression('/^notify_[a-f0-9]{32}$/', $issued['start_payload']);
        $this->assertSame(OwnerTelegramNotifyLinkService::TTL_SECONDS, $issued['expires_in']);
        $this->assertStringContainsString('https://t.me/webhook_bot?start=notify_', $issued['deep_link']);

        $code = substr($issued['start_payload'], strlen('notify_'));
        $this->assertTrue(Cache::has($this->notifyLinks->cacheKey($code)));
    }

    public function test_notify_code_expires(): void
    {
        $this->fakeTelegramOk();
        [$owner, $store] = $this->connectedOwnerStore();

        $issued = $this->notifyLinks->issueForOwner($owner, $store, 'webhook_bot');
        $code = substr($issued['start_payload'], strlen('notify_'));

        $this->travel(OwnerTelegramNotifyLinkService::TTL_SECONDS + 5)->seconds();

        $this->assertNull($this->notifyLinks->consume($code));
    }

    public function test_start_notify_code_links_owner_chat_once(): void
    {
        $this->fakeTelegramOk();
        [$owner, $store, $bot, $secret] = $this->connectedOwnerBot();

        $issued = $this->notifyLinks->issueForOwner($owner, $store, (string) $bot->username);
        $payload = $issued['start_payload'];
        $code = substr($payload, strlen('notify_'));

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 91001,
            'message' => [
                'text' => '/start '.$payload,
                'chat' => ['id' => 777001, 'type' => 'private'],
                'from' => ['id' => 777001, 'first_name' => 'Owner'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $this->assertDatabaseCount('telegram_chat_links', 1);
        $link = TelegramChatLink::query()->first();
        $this->assertSame((int) $store->id, (int) $link->store_id);
        $this->assertSame((int) $owner->id, (int) $link->user_id);
        $this->assertSame(777001, (int) $link->telegram_chat_id);
        $this->assertSame(777001, (int) $link->telegram_user_id);
        $this->assertNotNull($link->linked_at);
        $this->assertNull($this->notifyLinks->consume($code));

        Http::assertSent(function (Request $request) {
            if (! str_contains($request->url(), 'sendMessage')) {
                return false;
            }
            $data = $request->data();

            return ($data['chat_id'] ?? null) == 777001
                && is_string($data['text'] ?? null)
                && str_contains((string) $data['text'], 'برقرار');
        });
    }

    public function test_notify_code_is_one_time(): void
    {
        $this->fakeTelegramOk();
        [$owner, $store, $bot, $secret] = $this->connectedOwnerBot();

        $issued = $this->notifyLinks->issueForOwner($owner, $store, (string) $bot->username);
        $payload = $issued['start_payload'];

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 91002,
            'message' => [
                'text' => '/start '.$payload,
                'chat' => ['id' => 777002, 'type' => 'private'],
                'from' => ['id' => 777002],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $this->fakeTelegramOk();

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 91003,
            'message' => [
                'text' => '/start '.$payload,
                'chat' => ['id' => 777099, 'type' => 'private'],
                'from' => ['id' => 777099],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $this->assertDatabaseCount('telegram_chat_links', 1);
        $this->assertSame(777002, (int) TelegramChatLink::query()->value('telegram_chat_id'));
    }

    public function test_invalid_and_expired_codes_do_not_create_link(): void
    {
        $this->fakeTelegramOk();
        [, $store, $bot, $secret] = $this->connectedOwnerBot();

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 91004,
            'message' => [
                'text' => '/start notify_'.str_repeat('a', 32),
                'chat' => ['id' => 1, 'type' => 'private'],
                'from' => ['id' => 1],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $this->assertDatabaseCount('telegram_chat_links', 0);
        $this->assertSame(0, TelegramChatLink::query()->where('store_id', $store->id)->count());
    }

    public function test_relink_upserts_without_duplicate(): void
    {
        $this->fakeTelegramOk();
        [$owner, $store, $bot, $secret] = $this->connectedOwnerBot();

        $first = $this->notifyLinks->issueForOwner($owner, $store, (string) $bot->username);
        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 91005,
            'message' => [
                'text' => '/start '.$first['start_payload'],
                'chat' => ['id' => 111, 'type' => 'private'],
                'from' => ['id' => 111],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $this->fakeTelegramOk();
        $second = $this->notifyLinks->issueForOwner($owner, $store, (string) $bot->username);
        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 91006,
            'message' => [
                'text' => '/start '.$second['start_payload'],
                'chat' => ['id' => 222, 'type' => 'private'],
                'from' => ['id' => 222],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $this->assertDatabaseCount('telegram_chat_links', 1);
        $link = TelegramChatLink::query()->first();
        $this->assertSame(222, (int) $link->telegram_chat_id);
        $this->assertSame((int) $owner->id, (int) $link->user_id);
    }

    public function test_cross_tenant_notify_code_is_rejected(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'getMe')) {
                if (str_contains($request->url(), '111000111:')) {
                    return Http::response([
                        'ok' => true,
                        'result' => [
                            'id' => 930001,
                            'is_bot' => true,
                            'first_name' => 'Bot A',
                            'username' => 'notify_a_bot',
                        ],
                    ]);
                }

                return Http::response([
                    'ok' => true,
                    'result' => [
                        'id' => 930002,
                        'is_bot' => true,
                        'first_name' => 'Bot B',
                        'username' => 'notify_b_bot',
                    ],
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });

        $ownerA = User::factory()->storeOwner()->create();
        $storeA = $this->stores->createForOwner($ownerA, 'Store A', 'notify-a');
        $this->bots->connect($ownerA, $storeA, '111000111:AAHnotifyAToken_xxxxxxxxx');

        $ownerB = User::factory()->storeOwner()->create();
        $storeB = $this->stores->createForOwner($ownerB, 'Store B', 'notify-b');
        $botB = $this->bots->connect($ownerB, $storeB, '111000222:AAHnotifyBToken_xxxxxxxxx');
        $secretB = (string) $botB->plaintextWebhookSecret();

        $issuedForA = $this->notifyLinks->issueForOwner($ownerA, $storeA, 'notify_a_bot');

        $this->postJson(route('telegram.webhook', $botB->webhook_public_id), [
            'update_id' => 91007,
            'message' => [
                'text' => '/start '.$issuedForA['start_payload'],
                'chat' => ['id' => 333, 'type' => 'private'],
                'from' => ['id' => 333],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secretB,
        ])->assertOk();

        $this->assertDatabaseCount('telegram_chat_links', 0);
        $this->assertSame(0, TelegramChatLink::query()->where('store_id', $storeA->id)->count());
        $this->assertSame(0, TelegramChatLink::query()->where('store_id', $storeB->id)->count());
    }

    public function test_plain_start_still_opens_store_without_chat_link(): void
    {
        $this->fakeTelegramOk();
        [, $store, $bot, $secret] = $this->connectedOwnerBot();

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 91008,
            'message' => [
                'text' => '/start',
                'chat' => ['id' => 424242, 'type' => 'private'],
                'from' => ['id' => 424242],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $this->assertDatabaseCount('telegram_chat_links', 0);
        Http::assertSent(function (Request $request) use ($store) {
            if (! str_contains($request->url(), 'sendMessage')) {
                return false;
            }
            $url = data_get($request->data(), 'reply_markup.inline_keyboard.0.0.web_app.url');

            return is_string($url) && str_contains($url, '/m/'.$store->slug);
        });
    }

    public function test_http_create_notify_link_and_never_logs_code_in_flash_as_token(): void
    {
        $this->fakeTelegramOk();
        [$owner, $store, $bot] = $this->connectedOwnerBot();
        $token = '111000111:AAHwebhookToken_xxxxxxxxx';

        $response = $this->actingAs($owner)
            ->post(route('owner.telegram-bot.notify-link'))
            ->assertRedirect(route('owner.telegram-bot.show'));

        $response->assertSessionHas('notify_deep_link');
        $deepLink = session('notify_deep_link');
        $this->assertIsString($deepLink);
        $this->assertStringContainsString('https://t.me/'.$bot->username.'?start=notify_', $deepLink);

        $page = $this->actingAs($owner)
            ->withSession([
                'notify_deep_link' => $deepLink,
                'status' => 'notify_link_created',
            ])
            ->get(route('owner.telegram-bot.show'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Owner/TelegramBot')
                ->where('notify_deep_link', $deepLink)
                ->where('owner_notify_linked', false)
            );

        $this->assertStringNotContainsString($token, $page->getContent());
    }

    public function test_store_admin_cannot_create_notify_link(): void
    {
        $this->fakeTelegramOk();
        [$owner, $store] = $this->connectedOwnerStore();
        $admin = User::factory()->storeAdmin()->create();
        $this->stores->assignAdmin($store, $admin);

        $this->actingAs($admin)
            ->post(route('owner.telegram-bot.notify-link'))
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Store}
     */
    private function connectedOwnerStore(string $name = 'Notify Store', string $slug = 'notify-store'): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, $name, $slug);
        $this->bots->connect($owner, $store, '111000111:AAHwebhookToken_xxxxxxxxx');

        return [$owner, $store->fresh()];
    }

    /**
     * @return array{0: User, 1: Store, 2: TelegramBot, 3: string}
     */
    private function connectedOwnerBot(): array
    {
        [$owner, $store] = $this->connectedOwnerStore();
        $bot = TelegramBot::query()->where('store_id', $store->id)->firstOrFail();
        $secret = (string) $bot->plaintextWebhookSecret();
        $this->fakeTelegramOk();

        return [$owner, $store, $bot->fresh(), $secret];
    }

    /**
     * @param  array{id?:int, first_name?:string, username?:string}  $identity
     */
    private function fakeTelegramOk(array $identity = []): void
    {
        $identity = array_merge([
            'id' => 910001,
            'first_name' => 'Webhook Bot',
            'username' => 'webhook_bot',
        ], $identity);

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
