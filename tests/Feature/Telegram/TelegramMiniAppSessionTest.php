<?php

namespace Tests\Feature\Telegram;

use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Models\TelegramBot;
use App\Models\User;
use App\Telegram\MiniApp\TelegramMiniAppSessionService;
use App\Telegram\MiniApp\TelegramWebAppDataValidator;
use App\Tenancy\StoreProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelegramMiniAppSessionTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private TelegramMiniAppSessionService $miniApp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stores = app(StoreProvisioningService::class);
        $this->miniApp = app(TelegramMiniAppSessionService::class);
    }

    public function test_opens_store_scoped_session_with_valid_init_data(): void
    {
        [$store, $token] = $this->activeStoreWithBot();
        $initData = $this->signedInitData($token, [
            'id' => 424242,
            'first_name' => 'Ada',
            'username' => 'ada_tg',
            'language_code' => 'en',
        ]);

        $session = $this->miniApp->open($store, $initData);

        $this->assertSame($store->id, $session->store_id);
        $this->assertSame(424242, $session->telegram_user_id);
        $this->assertSame('ada_tg', $session->telegram_username);
        $this->assertSame('Ada', $session->first_name);
        $this->assertFalse($session->isExpired());
        $this->assertArrayNotHasKey('bot_token', $session->safeSummary());
        $this->assertArrayNotHasKey('bot_token', $session->toArray());
        $this->assertDatabaseCount('telegram_mini_app_sessions', 1);
    }

    public function test_rejects_tampered_init_data(): void
    {
        [$store, $token] = $this->activeStoreWithBot();
        $initData = $this->signedInitData($token, ['id' => 1, 'first_name' => 'Bob']);
        $tampered = $initData.'&extra=1';

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('WebApp initData signature is invalid.');
        $this->miniApp->open($store, $tampered);
    }

    public function test_rejects_expired_init_data(): void
    {
        [$store, $token] = $this->activeStoreWithBot();
        $initData = $this->signedInitData(
            $token,
            ['id' => 9, 'first_name' => 'Old'],
            authDate: time() - TelegramWebAppDataValidator::DEFAULT_MAX_AGE_SECONDS - 10,
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('WebApp initData has expired.');
        $this->miniApp->open($store, $initData);
    }

    public function test_rejects_when_store_not_active(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Draft Shop');
        $this->attachConnectedBot($store->id, '111000111:AAHminiAppTokenForTests_1');

        $initData = $this->signedInitData('111000111:AAHminiAppTokenForTests_1', [
            'id' => 2,
            'first_name' => 'X',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Store is not available for Mini App.');
        $this->miniApp->open($store, $initData);
    }

    public function test_rejects_when_bot_not_connected(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'No Bot Shop');
        $store->status = StoreStatus::Active;
        $store->save();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Store has no connected Telegram bot.');
        $this->miniApp->open($store, 'user=%7B%22id%22%3A1%7D&auth_date=1&hash=abc');
    }

    public function test_upserts_same_store_and_telegram_user(): void
    {
        [$store, $token] = $this->activeStoreWithBot();
        $first = $this->signedInitData($token, ['id' => 77, 'first_name' => 'One', 'username' => 'u1']);
        $second = $this->signedInitData($token, ['id' => 77, 'first_name' => 'Two', 'username' => 'u2']);

        $a = $this->miniApp->open($store, $first);
        $b = $this->miniApp->open($store, $second);

        $this->assertSame($a->id, $b->id);
        $this->assertSame('Two', $b->first_name);
        $this->assertSame('u2', $b->telegram_username);
        $this->assertDatabaseCount('telegram_mini_app_sessions', 1);
    }

    public function test_sessions_are_isolated_per_store(): void
    {
        [$storeA, $tokenA] = $this->activeStoreWithBot('Store A', '111000111:AAHtokenStoreA_xxxxxx');
        [$storeB, $tokenB] = $this->activeStoreWithBot('Store B', '222000222:AAHtokenStoreB_xxxxxx');

        $initA = $this->signedInitData($tokenA, ['id' => 500, 'first_name' => 'A']);
        $initB = $this->signedInitData($tokenB, ['id' => 500, 'first_name' => 'B']);

        $sessionA = $this->miniApp->open($storeA, $initA);
        $sessionB = $this->miniApp->open($storeB, $initB);

        $this->assertNotSame($sessionA->id, $sessionB->id);
        $this->assertSame($storeA->id, $sessionA->store_id);
        $this->assertSame($storeB->id, $sessionB->store_id);
        $this->assertDatabaseCount('telegram_mini_app_sessions', 2);
    }

    public function test_find_active_and_touch(): void
    {
        [$store, $token] = $this->activeStoreWithBot();
        $initData = $this->signedInitData($token, ['id' => 88, 'first_name' => 'Touch']);
        $session = $this->miniApp->open($store, $initData);

        $found = $this->miniApp->findActive($store, 88);
        $this->assertNotNull($found);
        $this->assertSame($session->id, $found->id);

        $found->last_seen_at = now()->subMinute();
        $found->save();

        $touched = $this->miniApp->touch($found->fresh());
        $this->assertTrue($touched->last_seen_at->greaterThan(now()->subSeconds(5)));
    }

    public function test_wrong_bot_token_signature_fails_closed(): void
    {
        [$store] = $this->activeStoreWithBot('Wrong Sig', '111000111:AAHcorrectTokenValue_xx');
        $initData = $this->signedInitData('999000999:AAHwrongTokenValue_xxxxx', [
            'id' => 3,
            'first_name' => 'Nope',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('WebApp initData signature is invalid.');
        $this->miniApp->open($store, $initData);
    }

    /**
     * @return array{0: \App\Models\Store, 1: string}
     */
    private function activeStoreWithBot(
        string $name = 'Mini App Store',
        string $token = '111000111:AAHminiAppTokenForTests_0',
    ): array {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, $name);
        $store->status = StoreStatus::Active;
        $store->save();
        $this->attachConnectedBot($store->id, $token);

        return [$store->refresh(), $token];
    }

    private function attachConnectedBot(int $storeId, string $token): void
    {
        $bot = new TelegramBot(['store_id' => $storeId]);
        $bot->setRawToken($token);
        $bot->telegram_bot_id = fake()->unique()->numberBetween(1_000_000, 2_000_000_000);
        $bot->username = 'aura_test_bot';
        $bot->display_name = 'Aura Test';
        $bot->connection_status = TelegramBotConnectionStatus::Connected;
        $bot->verified_at = now();
        $bot->last_checked_at = now();
        $bot->save();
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
