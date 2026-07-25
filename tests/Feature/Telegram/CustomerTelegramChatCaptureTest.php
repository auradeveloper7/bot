<?php

namespace Tests\Feature\Telegram;

use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\TelegramChatLink;
use App\Models\User;
use App\Telegram\TelegramBotConnectionService;
use App\Tenancy\StoreProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerTelegramChatCaptureTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private TelegramBotConnectionService $bots;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stores = app(StoreProvisioningService::class);
        $this->bots = app(TelegramBotConnectionService::class);
        Cache::flush();
    }

    public function test_start_links_customer_when_telegram_user_id_matches(): void
    {
        $this->fakeTelegramOk();
        [, $store, $bot, $secret] = $this->connectedStore();

        $customer = User::factory()->customer()->create([
            'telegram_user_id' => 55001,
        ]);

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 92001,
            'message' => [
                'text' => '/start',
                'chat' => ['id' => 55001, 'type' => 'private'],
                'from' => ['id' => 55001, 'first_name' => 'Buyer'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $this->assertDatabaseCount('telegram_chat_links', 1);
        $link = TelegramChatLink::query()->first();
        $this->assertSame((int) $store->id, (int) $link->store_id);
        $this->assertSame((int) $customer->id, (int) $link->user_id);
        $this->assertSame(55001, (int) $link->telegram_chat_id);
        $this->assertSame(55001, (int) $link->telegram_user_id);
        $this->assertNotNull($link->linked_at);

        Http::assertSent(function (Request $request) use ($store) {
            if (! str_contains($request->url(), 'sendMessage')) {
                return false;
            }
            $url = data_get($request->data(), 'reply_markup.inline_keyboard.0.0.web_app.url');

            return ($request->data()['chat_id'] ?? null) == 55001
                && is_string($url)
                && str_contains($url, '/m/'.$store->slug);
        });
    }

    public function test_start_shop_payload_also_captures_customer(): void
    {
        $this->fakeTelegramOk();
        [, $store, $bot, $secret] = $this->connectedStore();

        $customer = User::factory()->customer()->create([
            'telegram_user_id' => 55002,
        ]);

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 92002,
            'message' => [
                'text' => '/start shop',
                'chat' => ['id' => 88002, 'type' => 'private'],
                'from' => ['id' => 55002],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $link = TelegramChatLink::query()->where('store_id', $store->id)->first();
        $this->assertNotNull($link);
        $this->assertSame((int) $customer->id, (int) $link->user_id);
        $this->assertSame(88002, (int) $link->telegram_chat_id);
        $this->assertSame(55002, (int) $link->telegram_user_id);
    }

    public function test_restart_upserts_same_row_without_duplicate(): void
    {
        $this->fakeTelegramOk();
        [, $store, $bot, $secret] = $this->connectedStore();

        $customer = User::factory()->customer()->create([
            'telegram_user_id' => 55003,
        ]);

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 92003,
            'message' => [
                'text' => '/start',
                'chat' => ['id' => 100, 'type' => 'private'],
                'from' => ['id' => 55003],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $firstLinkedAt = TelegramChatLink::query()->value('linked_at');

        $this->travel(2)->seconds();
        $this->fakeTelegramOk();

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 92004,
            'message' => [
                'text' => '/start',
                'chat' => ['id' => 200, 'type' => 'private'],
                'from' => ['id' => 55003],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $this->assertDatabaseCount('telegram_chat_links', 1);
        $link = TelegramChatLink::query()->first();
        $this->assertSame((int) $customer->id, (int) $link->user_id);
        $this->assertSame((int) $store->id, (int) $link->store_id);
        $this->assertSame(200, (int) $link->telegram_chat_id);
        $this->assertTrue($link->linked_at->greaterThan($firstLinkedAt));
    }

    public function test_unknown_telegram_user_keeps_start_reply_without_link(): void
    {
        $this->fakeTelegramOk();
        [, $store, $bot, $secret] = $this->connectedStore();

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 92005,
            'message' => [
                'text' => '/start',
                'chat' => ['id' => 999001, 'type' => 'private'],
                'from' => ['id' => 999001],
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

    public function test_missing_from_id_does_not_throw_and_still_replies(): void
    {
        $this->fakeTelegramOk();
        [, $store, $bot, $secret] = $this->connectedStore();

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 92006,
            'message' => [
                'text' => '/start',
                'chat' => ['id' => 42, 'type' => 'private'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $this->assertDatabaseCount('telegram_chat_links', 0);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'sendMessage'));
    }

    public function test_customer_link_is_store_scoped_tenant_isolation(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'getMe')) {
                if (str_contains($request->url(), '111000111:')) {
                    return Http::response([
                        'ok' => true,
                        'result' => [
                            'id' => 940001,
                            'is_bot' => true,
                            'first_name' => 'A',
                            'username' => 'capture_a_bot',
                        ],
                    ]);
                }

                return Http::response([
                    'ok' => true,
                    'result' => [
                        'id' => 940002,
                        'is_bot' => true,
                        'first_name' => 'B',
                        'username' => 'capture_b_bot',
                    ],
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });

        $ownerA = User::factory()->storeOwner()->create();
        $storeA = $this->stores->createForOwner($ownerA, 'Cap A', 'cap-a');
        $botA = $this->bots->connect($ownerA, $storeA, '111000111:AAHcaptureAToken_xxxxxxxx');
        $secretA = (string) $botA->plaintextWebhookSecret();

        $ownerB = User::factory()->storeOwner()->create();
        $storeB = $this->stores->createForOwner($ownerB, 'Cap B', 'cap-b');
        $botB = $this->bots->connect($ownerB, $storeB, '111000222:AAHcaptureBToken_xxxxxxxx');
        $secretB = (string) $botB->plaintextWebhookSecret();

        $customer = User::factory()->customer()->create([
            'telegram_user_id' => 66001,
        ]);

        $this->postJson(route('telegram.webhook', $botA->webhook_public_id), [
            'update_id' => 92007,
            'message' => [
                'text' => '/start',
                'chat' => ['id' => 66001, 'type' => 'private'],
                'from' => ['id' => 66001],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secretA,
        ])->assertOk();

        $this->assertSame(1, TelegramChatLink::query()->where('store_id', $storeA->id)->count());
        $this->assertSame(0, TelegramChatLink::query()->where('store_id', $storeB->id)->count());
        $this->assertSame((int) $customer->id, (int) TelegramChatLink::query()->where('store_id', $storeA->id)->value('user_id'));

        $this->postJson(route('telegram.webhook', $botB->webhook_public_id), [
            'update_id' => 92008,
            'message' => [
                'text' => '/start',
                'chat' => ['id' => 66001, 'type' => 'private'],
                'from' => ['id' => 66001],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secretB,
        ])->assertOk();

        $this->assertSame(1, TelegramChatLink::query()->where('store_id', $storeA->id)->count());
        $this->assertSame(1, TelegramChatLink::query()->where('store_id', $storeB->id)->count());
        $this->assertDatabaseCount('telegram_chat_links', 2);
    }

    /**
     * @return array{0: User, 1: Store, 2: TelegramBot, 3: string}
     */
    private function connectedStore(): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Capture Store', 'capture-store');
        $bot = $this->bots->connect($owner, $store, '111000111:AAHcaptureToken_xxxxxxxxx');
        $secret = (string) $bot->plaintextWebhookSecret();
        $this->fakeTelegramOk();

        return [$owner, $store->fresh(), $bot->fresh(), $secret];
    }

    private function fakeTelegramOk(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'getMe')) {
                return Http::response([
                    'ok' => true,
                    'result' => [
                        'id' => 940100,
                        'is_bot' => true,
                        'first_name' => 'Capture Bot',
                        'username' => 'capture_bot',
                    ],
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });
    }
}
