<?php

namespace Tests\Feature\Telegram;

use App\Enums\TelegramBotConnectionStatus;
use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\User;
use App\Telegram\TelegramBotConnectionService;
use App\Tenancy\StoreProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class TelegramWebhookTest extends TestCase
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

    public function test_valid_secret_handles_start_once(): void
    {
        $this->fakeTelegramOk();
        [$store, $bot, $secret] = $this->connectedBot();

        $payload = [
            'update_id' => 90001,
            'message' => [
                'message_id' => 1,
                'text' => '/start',
                'chat' => ['id' => 424242, 'type' => 'private'],
                'from' => ['id' => 424242, 'first_name' => 'Buyer'],
            ],
        ];

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk()->assertSee('OK');

        Http::assertSent(function (Request $request) use ($store) {
            if (! str_contains($request->url(), 'sendMessage')) {
                return false;
            }
            $data = $request->data();
            $url = $data['reply_markup']['inline_keyboard'][0][0]['web_app']['url'] ?? '';

            return ($data['chat_id'] ?? null) == 424242
                && is_string($url)
                && str_contains($url, '/m/'.$store->slug);
        });

        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'getMe')) {
                return Http::response([
                    'ok' => true,
                    'result' => ['id' => 910001, 'first_name' => 'W', 'username' => 'w_bot'],
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });

        // Duplicate update_id must be ignored (no second sendMessage after re-fake baseline).
        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'sendMessage'));
    }

    public function test_invalid_secret_rejected(): void
    {
        $this->fakeTelegramOk();
        [, $bot] = $this->connectedBot();

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 1,
            'message' => ['text' => '/start', 'chat' => ['id' => 1]],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'wrong-secret',
        ])->assertUnauthorized();
    }

    public function test_unknown_webhook_id_not_found(): void
    {
        $this->postJson(route('telegram.webhook', (string) Str::uuid()), [
            'update_id' => 1,
        ])->assertNotFound();
    }

    public function test_start_shop_payload_and_unknown_payload_still_open_store(): void
    {
        $this->fakeTelegramOk();
        [$store, $bot, $secret] = $this->connectedBot();

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 90002,
            'message' => [
                'text' => '/start shop',
                'chat' => ['id' => 55],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 90003,
            'message' => [
                'text' => '/start weirdCampaign',
                'chat' => ['id' => 56],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        $sent = 0;
        Http::assertSent(function (Request $request) use ($store, &$sent) {
            if (! str_contains($request->url(), 'sendMessage')) {
                return false;
            }
            $url = data_get($request->data(), 'reply_markup.inline_keyboard.0.0.web_app.url');
            if (is_string($url) && str_contains($url, '/m/'.$store->slug)) {
                $sent++;

                return true;
            }

            return false;
        });
        $this->assertGreaterThanOrEqual(2, $sent);
    }

    public function test_update_without_message_is_noop_ok(): void
    {
        $this->fakeTelegramOk();
        [, $bot, $secret] = $this->connectedBot();

        $this->postJson(route('telegram.webhook', $bot->webhook_public_id), [
            'update_id' => 90004,
            'edited_message' => ['text' => 'x'],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ])->assertOk();

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'sendMessage'));
    }

    /**
     * @return array{0: Store, 1: TelegramBot, 2: string}
     */
    private function connectedBot(): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Webhook Store', 'webhook-store');
        $bot = $this->bots->connect($owner, $store, '111000111:AAHwebhookToken_xxxxxxxxx');
        $secret = (string) $bot->plaintextWebhookSecret();

        $this->assertSame(TelegramBotConnectionStatus::Connected, $bot->connection_status);
        $this->assertNotSame('', $secret);

        // Reset HTTP fake after connect so sendMessage assertions are clean.
        $this->fakeTelegramOk();

        return [$store->fresh(), $bot->fresh(), $secret];
    }

    private function fakeTelegramOk(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'getMe')) {
                return Http::response([
                    'ok' => true,
                    'result' => [
                        'id' => 910001,
                        'first_name' => 'Webhook Bot',
                        'username' => 'webhook_bot',
                    ],
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });
    }
}
