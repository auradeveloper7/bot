<?php

namespace App\Storefront;

use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\TelegramMiniAppSession;
use App\Models\User;
use App\Telegram\MiniApp\TelegramMiniAppSessionService;
use App\Telegram\MiniApp\TelegramWebAppUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Opens a Mini App session, links customer identity, and binds Laravel auth + session keys.
 */
final class StorefrontBootstrapService
{
    public const SESSION_STORE_KEY = 'mini_app.store_id';

    public const SESSION_ID_KEY = 'mini_app.session_id';

    public const SESSION_TG_KEY = 'mini_app.telegram_user_id';

    public const SESSION_LOCAL_PREVIEW_KEY = 'mini_app.local_preview';

    public function __construct(
        private readonly TelegramMiniAppSessionService $miniApp,
        private readonly TelegramCustomerIdentityService $identity,
    ) {}

    /**
     * @return array{store: Store, session: TelegramMiniAppSession, customer: User}
     */
    public function open(Store $store, string $initData): array
    {
        $this->assertStoreEligible($store);

        $session = $this->miniApp->open($store, $initData);

        $telegramUser = new TelegramWebAppUser(
            id: (int) $session->telegram_user_id,
            username: $session->telegram_username,
            firstName: $session->first_name,
            lastName: $session->last_name,
            languageCode: $session->language_code,
            isPremium: $session->is_premium,
        );

        $customer = $this->identity->findOrCreate($telegramUser);

        $session = DB::transaction(function () use ($session, $customer): TelegramMiniAppSession {
            $row = TelegramMiniAppSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();
            $row->customer_user_id = $customer->id;
            $row->save();

            return $row->refresh();
        });

        Auth::login($customer, false);
        request()->session()->regenerate();
        request()->session()->put([
            self::SESSION_STORE_KEY => $store->id,
            self::SESSION_ID_KEY => $session->id,
            self::SESSION_TG_KEY => $session->telegram_user_id,
        ]);

        return [
            'store' => $store,
            'session' => $session,
            'customer' => $customer,
        ];
    }

    public function assertStoreEligible(Store $store): void
    {
        if ($store->status !== StoreStatus::Active) {
            throw new RuntimeException('Store is not available for Mini App.');
        }

        $bot = TelegramBot::query()->where('store_id', $store->id)->first();
        if ($bot === null || $bot->connection_status !== TelegramBotConnectionStatus::Connected) {
            throw new RuntimeException('Store has no connected Telegram bot.');
        }
    }

    public function resolveStoreBySlug(string $slug): Store
    {
        $store = Store::query()->where('slug', $slug)->first();
        if ($store === null) {
            throw new RuntimeException('Store not found.');
        }

        return $store;
    }
}
