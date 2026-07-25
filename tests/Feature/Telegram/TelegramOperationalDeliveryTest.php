<?php

namespace Tests\Feature\Telegram;

use App\Enums\TelegramBotConnectionStatus;
use App\Jobs\SendTelegramOperationalNotification;
use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\TelegramChatLink;
use App\Models\TelegramNotificationDelivery;
use App\Models\TelegramNotificationPreference;
use App\Models\User;
use App\Telegram\TelegramBotApiClient;
use App\Telegram\TelegramBotConnectionService;
use App\Telegram\TelegramOperationalEventType;
use App\Telegram\TelegramOperationalNotifier;
use App\Tenancy\StoreProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class TelegramOperationalDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private TelegramBotConnectionService $bots;

    private TelegramOperationalNotifier $notifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stores = app(StoreProvisioningService::class);
        $this->bots = app(TelegramBotConnectionService::class);
        $this->notifier = app(TelegramOperationalNotifier::class);
    }

    public function test_successful_queued_send(): void
    {
        [$store, $owner, $bot] = $this->readyStoreWithOwnerLink();
        $this->fakeTelegramSendOk();

        $delivery = $this->notifier->enqueue(
            $store,
            $owner,
            TelegramOperationalEventType::ORDER_NEW,
            'tg:order_new:'.$store->id.':1:'.$owner->id,
            'New order #1',
            'order',
            1,
        );

        $this->assertNotNull($delivery);
        $this->assertSame('sent', $delivery->fresh()->status);
        $this->assertSame(1, (int) $delivery->fresh()->attempts);
        $this->assertNotNull($delivery->fresh()->sent_at);

        Http::assertSent(function (Request $request) {
            return str_contains($request->url(), 'sendMessage')
                && ($request->data()['text'] ?? null) === 'New order #1'
                && ($request->data()['chat_id'] ?? null) == 70001;
        });
    }

    public function test_duplicate_idempotency_key_sends_once(): void
    {
        [$store, $owner] = $this->readyStoreWithOwnerLink();
        $this->fakeTelegramSendOk();

        $key = 'tg:dup:'.$store->id.':9:'.$owner->id;
        $first = $this->notifier->enqueue($store, $owner, TelegramOperationalEventType::ORDER_NEW, $key, 'Once');
        $second = $this->notifier->enqueue($store, $owner, TelegramOperationalEventType::ORDER_NEW, $key, 'Once again');

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('telegram_notification_deliveries', 1);

        $sent = 0;
        Http::assertSent(function (Request $request) use (&$sent) {
            if (! str_contains($request->url(), 'sendMessage')) {
                return false;
            }
            $sent++;

            return true;
        });
        $this->assertSame(1, $sent);
    }

    public function test_missing_bot_is_skipped(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'No Bot', 'no-bot-ops');
        TelegramChatLink::query()->create([
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'telegram_chat_id' => 1,
            'telegram_user_id' => 1,
            'linked_at' => now(),
        ]);

        Http::fake();

        $delivery = $this->notifier->enqueue(
            $store,
            $owner,
            TelegramOperationalEventType::ORDER_NEW,
            'tg:nobot:1',
            'Hello',
        );

        $this->assertSame('skipped', $delivery->status);
        $this->assertSame('missing_bot', $delivery->last_error);
        Http::assertNothingSent();
    }

    public function test_disconnected_bot_is_skipped(): void
    {
        [$store, $owner, $bot] = $this->readyStoreWithOwnerLink();
        $bot->connection_status = TelegramBotConnectionStatus::Disconnected;
        $bot->save();

        Http::fake();

        $delivery = $this->notifier->enqueue(
            $store,
            $owner,
            TelegramOperationalEventType::ORDER_STATUS,
            'tg:disc:1',
            'Hello',
        );

        $this->assertSame('skipped', $delivery->status);
        $this->assertSame('bot_not_connected', $delivery->last_error);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'sendMessage'));
    }

    public function test_missing_chat_link_is_skipped(): void
    {
        $this->fakeTelegramOk();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'No Link', 'no-link-ops');
        $this->bots->connect($owner, $store, '111000111:AAHopsNoLinkToken_xxxxxxx');
        $this->fakeTelegramSendOk();

        $delivery = $this->notifier->enqueue(
            $store,
            $owner,
            TelegramOperationalEventType::PAYMENT_OUTCOME,
            'tg:nolink:1',
            'Pay',
        );

        $this->assertSame('skipped', $delivery->status);
        $this->assertSame('missing_chat_link', $delivery->last_error);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'sendMessage'));
    }

    public function test_disabled_preference_is_skipped(): void
    {
        [$store, $owner] = $this->readyStoreWithOwnerLink();
        TelegramNotificationPreference::query()->create([
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'order_new' => false,
            'order_status' => true,
            'payment_outcome' => true,
            'billing_warning' => true,
        ]);
        $this->fakeTelegramSendOk();

        $delivery = $this->notifier->enqueue(
            $store,
            $owner,
            TelegramOperationalEventType::ORDER_NEW,
            'tg:pref:1',
            'Nope',
        );

        $this->assertSame('skipped', $delivery->status);
        $this->assertSame('preference_disabled', $delivery->last_error);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'sendMessage'));
    }

    public function test_tenant_isolation_rejects_foreign_bot_context(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'getMe')) {
                if (str_contains($request->url(), '111000111:')) {
                    return Http::response([
                        'ok' => true,
                        'result' => ['id' => 950001, 'is_bot' => true, 'first_name' => 'A', 'username' => 'ops_a'],
                    ]);
                }

                return Http::response([
                    'ok' => true,
                    'result' => ['id' => 950002, 'is_bot' => true, 'first_name' => 'B', 'username' => 'ops_b'],
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });

        $ownerA = User::factory()->storeOwner()->create();
        $storeA = $this->stores->createForOwner($ownerA, 'Ops A', 'ops-a');
        $this->bots->connect($ownerA, $storeA, '111000111:AAHopsAToken_xxxxxxxxxxxx');
        TelegramChatLink::query()->create([
            'store_id' => $storeA->id,
            'user_id' => $ownerA->id,
            'telegram_chat_id' => 11,
            'telegram_user_id' => 11,
            'linked_at' => now(),
        ]);

        $ownerB = User::factory()->storeOwner()->create();
        $storeB = $this->stores->createForOwner($ownerB, 'Ops B', 'ops-b');
        $this->bots->connect($ownerB, $storeB, '111000222:AAHopsBToken_xxxxxxxxxxxx');

        $this->fakeTelegramSendOk();

        // Recipient linked only to A; enqueue for store B → missing chat link for B
        $delivery = $this->notifier->enqueue(
            $storeB,
            $ownerA,
            TelegramOperationalEventType::BILLING_WARNING,
            'tg:tenant:1',
            'Warn',
        );

        $this->assertSame('skipped', $delivery->status);
        $this->assertSame('missing_chat_link', $delivery->last_error);
        $this->assertSame((int) $storeB->id, (int) $delivery->store_id);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'sendMessage'));
    }

    public function test_invalid_event_type_is_rejected(): void
    {
        [$store, $owner] = $this->readyStoreWithOwnerLink();

        $this->expectException(InvalidArgumentException::class);
        $this->notifier->enqueue($store, $owner, 'marketing_blast', 'tg:bad:1', 'No');
    }

    public function test_retryable_failure_increments_attempts_and_rethrows(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'sendMessage')) {
                return Http::response(['ok' => false, 'description' => 'upstream'], 500);
            }

            if (str_contains($request->url(), 'getMe')) {
                return Http::response([
                    'ok' => true,
                    'result' => [
                        'id' => 950100,
                        'is_bot' => true,
                        'first_name' => 'Ops',
                        'username' => 'ops_bot',
                    ],
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });

        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Retry Store', 'retry-ops-store');
        $bot = $this->bots->connect($owner, $store, '111000111:AAHopsRetryToken_xxxxxxxx');
        TelegramChatLink::query()->create([
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'telegram_chat_id' => 70001,
            'telegram_user_id' => 70001,
            'linked_at' => now(),
        ]);

        $delivery = TelegramNotificationDelivery::query()->create([
            'idempotency_key' => 'tg:retry:manual:1',
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'telegram_bot_id' => $bot->id,
            'telegram_chat_id' => 70001,
            'event_type' => TelegramOperationalEventType::ORDER_NEW,
            'reference_type' => 'order',
            'reference_id' => 1,
            'status' => 'pending',
            'attempts' => 0,
        ]);

        $job = new SendTelegramOperationalNotification($delivery->id, 'Retry me');
        $threw = false;
        try {
            $job->handle(app(TelegramBotApiClient::class));
        } catch (RuntimeException) {
            $threw = true;
        }

        $this->assertTrue($threw);
        $this->assertSame('sending', $delivery->fresh()->status);
        $this->assertSame(1, (int) $delivery->fresh()->attempts);
    }

    public function test_exhausted_retries_mark_failed_without_token_in_error(): void
    {
        [$store, $owner] = $this->readyStoreWithOwnerLink();
        Queue::fake();

        $delivery = $this->notifier->enqueue(
            $store,
            $owner,
            TelegramOperationalEventType::ORDER_NEW,
            'tg:fail:1',
            'Fail me',
        );

        $job = new SendTelegramOperationalNotification($delivery->id, 'Fail me');
        $job->failed(new RuntimeException('boom with token 111000111:AAHsecretToken_xxxxxxxx'));

        $fresh = $delivery->fresh();
        $this->assertSame('failed', $fresh->status);
        $this->assertStringNotContainsString('AAHsecretToken', (string) $fresh->last_error);
        $this->assertStringNotContainsString('111000111:', (string) $fresh->last_error);
        $this->assertStringContainsString('[redacted]', (string) $fresh->last_error);
    }

    public function test_already_sent_job_is_noop(): void
    {
        [$store, $owner] = $this->readyStoreWithOwnerLink();
        $this->fakeTelegramSendOk();

        $delivery = $this->notifier->enqueue(
            $store,
            $owner,
            TelegramOperationalEventType::ORDER_NEW,
            'tg:noop:1',
            'First',
        );
        $this->assertSame('sent', $delivery->fresh()->status);

        $this->fakeTelegramSendOk();
        $job = new SendTelegramOperationalNotification($delivery->id, 'First');
        $job->handle(app(TelegramBotApiClient::class));

        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'sendMessage'));
        $this->assertSame(1, (int) $delivery->fresh()->attempts);
    }

    public function test_double_job_prevention_under_lock(): void
    {
        [$store, $owner] = $this->readyStoreWithOwnerLink();
        Queue::fake();

        $delivery = $this->notifier->enqueue(
            $store,
            $owner,
            TelegramOperationalEventType::ORDER_NEW,
            'tg:lock:1',
            'Lock',
        );

        $this->fakeTelegramSendOk();
        $jobA = new SendTelegramOperationalNotification($delivery->id, 'Lock');
        $jobB = new SendTelegramOperationalNotification($delivery->id, 'Lock');
        $jobA->handle(app(TelegramBotApiClient::class));
        $jobB->handle(app(TelegramBotApiClient::class));

        $sent = 0;
        Http::assertSent(function (Request $request) use (&$sent) {
            if (! str_contains($request->url(), 'sendMessage')) {
                return false;
            }
            $sent++;

            return true;
        });
        $this->assertSame(1, $sent);
        $this->assertSame('sent', $delivery->fresh()->status);
    }

    public function test_sanitize_redacts_bot_token_patterns(): void
    {
        $safe = TelegramOperationalNotifier::sanitizeErrorStatic(
            'fail https://api.telegram.org/bot111000111:AAHsecretToken_xxxxxxxx/sendMessage and 111000111:AAHsecretToken_xxxxxxxx',
        );

        $this->assertStringNotContainsString('AAHsecretToken', $safe);
        $this->assertStringNotContainsString('111000111:', $safe);
        $this->assertStringContainsString('[redacted]', $safe);
    }

    /**
     * @return array{0: Store, 1: User, 2: TelegramBot}
     */
    private function readyStoreWithOwnerLink(): array
    {
        $this->fakeTelegramOk();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Ops Store', 'ops-store');
        $bot = $this->bots->connect($owner, $store, '111000111:AAHopsOwnerToken_xxxxxxxx');
        TelegramChatLink::query()->create([
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'telegram_chat_id' => 70001,
            'telegram_user_id' => 70001,
            'linked_at' => now(),
        ]);

        return [$store->fresh(), $owner, $bot->fresh()];
    }

    private function fakeTelegramOk(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'getMe')) {
                return Http::response([
                    'ok' => true,
                    'result' => [
                        'id' => 950100,
                        'is_bot' => true,
                        'first_name' => 'Ops',
                        'username' => 'ops_bot',
                    ],
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });
    }

    private function fakeTelegramSendOk(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'getMe')) {
                return Http::response([
                    'ok' => true,
                    'result' => [
                        'id' => 950100,
                        'is_bot' => true,
                        'first_name' => 'Ops',
                        'username' => 'ops_bot',
                    ],
                ]);
            }

            return Http::response(['ok' => true, 'result' => true]);
        });
    }
}
