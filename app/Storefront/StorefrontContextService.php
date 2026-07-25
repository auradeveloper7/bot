<?php

namespace App\Storefront;

use App\Enums\PaymentMethod;
use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Models\Store;
use App\Models\StoreTemplateAssignment;
use App\Models\TelegramBot;
use App\Models\TelegramMiniAppSession;
use App\Models\User;
use App\Payments\CardToCardDestination;
use App\Payments\PaymentGateway;
use App\Payments\UnavailablePaymentGateway;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Telegram\MiniApp\TelegramMiniAppSessionService;
use App\Templates\TemplateConfiguration;
use App\Tenancy\StoreLogoStorage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

/**
 * Resolves validated Mini App storefront context (store, appearance, payment methods).
 */
final class StorefrontContextService
{
    public function __construct(
        private readonly TelegramMiniAppSessionService $miniApp,
        private readonly BusinessRuleEngine $rules,
        private readonly StoreLogoStorage $logos,
        private readonly PaymentGateway $gateway,
    ) {}

    /**
     * @return array{store: Store, session: TelegramMiniAppSession, customer: User}
     */
    public function requireContext(Request $request, Store $store): array
    {
        $customer = $request->user();
        if ($customer === null || ! $customer instanceof User) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $sessionStoreId = (int) $request->session()->get(StorefrontBootstrapService::SESSION_STORE_KEY);
        $sessionId = (int) $request->session()->get(StorefrontBootstrapService::SESSION_ID_KEY);
        $telegramUserId = (int) $request->session()->get(StorefrontBootstrapService::SESSION_TG_KEY);

        if ($sessionStoreId !== (int) $store->id || $sessionId <= 0 || $telegramUserId <= 0) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ((int) $customer->telegram_user_id !== $telegramUserId) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($store->status !== StoreStatus::Active) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $bot = TelegramBot::query()->where('store_id', $store->id)->first();
        if ($bot === null || $bot->connection_status !== TelegramBotConnectionStatus::Connected) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $session = TelegramMiniAppSession::query()
            ->whereKey($sessionId)
            ->where('store_id', $store->id)
            ->where('telegram_user_id', $telegramUserId)
            ->where('customer_user_id', $customer->id)
            ->first();

        if ($session === null || $session->isExpired()) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $this->miniApp->touch($session);

        return [
            'store' => $store,
            'session' => $session->fresh(),
            'customer' => $customer,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function storefrontPayload(Store $store): array
    {
        return [
            'name' => $store->name,
            'slug' => $store->slug,
            'description' => $store->description,
            'logo_url' => $this->logos->publicUrl($store->logo_path),
            'primary_color' => $store->primary_color,
            'default_language' => $store->default_language,
            'default_currency' => $store->default_currency,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function appearancePayload(Store $store): array
    {
        $assignment = StoreTemplateAssignment::query()
            ->with('template')
            ->where('store_id', $store->id)
            ->first();

        if ($assignment?->template !== null) {
            $props = $assignment->template->appearanceConfiguration()->toRendererProps();
            if (is_string($store->primary_color) && $store->primary_color !== '') {
                $props['theme']['primary_color'] = $store->primary_color;
            }

            return $props;
        }

        return TemplateConfiguration::fromArray([
            'schema_version' => 1,
            'layout' => 'classic',
            'theme' => [
                'primary_color' => $store->primary_color ?: '#0F766E',
                'secondary_color' => '#134E4A',
                'background_color' => '#F8FAFC',
                'text_color' => '#0F172A',
                'font_family' => 'sans',
                'border_radius' => 'md',
            ],
            'header' => [
                'show_logo' => true,
                'show_store_name' => true,
                'style' => 'simple',
            ],
            'product_grid' => [
                'columns' => 2,
                'show_price' => true,
                'card_style' => 'outlined',
            ],
        ])->toRendererProps();
    }

    /**
     * @return list<string>
     */
    public function enabledPaymentMethods(Store $store): array
    {
        $ctx = new EvaluationContext(storeId: $store->id);
        $prefs = is_array($store->payment_preferences) ? $store->payment_preferences : [];
        $methods = [];

        $cardEnabled = (bool) $this->rules->effectiveValue('pay.card_to_card_enabled', $ctx)
            && (bool) ($prefs['card_to_card'] ?? true)
            && CardToCardDestination::storeIsConfigured($store);

        if ($cardEnabled) {
            $methods[] = PaymentMethod::CardToCard->value;
        }

        // V1: online gateway is not integrated (UnavailablePaymentGateway outside testing).
        $onlineEnabled = ! ($this->gateway instanceof UnavailablePaymentGateway)
            && (bool) $this->rules->effectiveValue('pay.online_gateway_enabled', $ctx)
            && (bool) ($prefs['online_gateway'] ?? true);

        if ($onlineEnabled) {
            $methods[] = PaymentMethod::OnlineGateway->value;
        }

        return $methods;
    }

    /**
     * Explain why card-to-card is missing from enabled methods (for clear UI copy).
     */
    public function cardToCardUnavailableReason(Store $store): ?string
    {
        $ctx = new EvaluationContext(storeId: $store->id);
        $prefs = is_array($store->payment_preferences) ? $store->payment_preferences : [];

        if (! (bool) $this->rules->effectiveValue('pay.card_to_card_enabled', $ctx)) {
            return null;
        }

        if (! (bool) ($prefs['card_to_card'] ?? true)) {
            return null;
        }

        if (CardToCardDestination::storeIsConfigured($store)) {
            return null;
        }

        return 'card_destination_missing';
    }
}
