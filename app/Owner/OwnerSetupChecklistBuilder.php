<?php

namespace App\Owner;

use App\Enums\ProductStatus;
use App\Enums\ProductStructure;
use App\Enums\Role;
use App\Enums\StockMode;
use App\Enums\StoreStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Enums\TrialStatus;
use App\Enums\VariantStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\StoreTemplateAssignment;
use App\Models\StoreTrial;
use App\Models\TelegramBot;
use App\Models\User;
use App\Payments\CardToCardDestination;

/**
 * Computes Owner guided setup checklist from live store data (not session/manual).
 */
final class OwnerSetupChecklistBuilder
{
    /**
     * @return array{
     *     visible: bool,
     *     ready: bool,
     *     completed_count: int,
     *     total_count: int,
     *     percent: int,
     *     next_step_key: string|null,
     *     steps: list<array{
     *         key: string,
     *         complete: bool,
     *         href: string
     *     }>
     * }|null
     */
    public function forActor(?User $actor, Store $store): ?array
    {
        if ($actor === null || ! $actor->hasRole(Role::StoreOwner)) {
            return null;
        }

        if ((int) $store->owner_user_id !== (int) $actor->id) {
            return null;
        }

        $flags = $this->completionFlags($store);

        $steps = [
            $this->step('store', $flags['store'], route('owner.dashboard', absolute: false)),
            $this->step('billing', $flags['billing'], route('store.billing.trial', absolute: false)),
            $this->step('template', $flags['template'], route('store.templates.catalog', absolute: false)),
            $this->step('settings', $flags['settings'], route('owner.settings.edit', absolute: false)),
            $this->step('card', $flags['card'], route('owner.settings.edit', absolute: false)),
            $this->step('bot', $flags['bot'], route('owner.telegram-bot.show', absolute: false)),
            $this->step('telegram_ready', $flags['telegram_ready'], route('owner.telegram-bot.show', absolute: false)),
            $this->step('category', $flags['category'], route('owner.categories.index', absolute: false)),
            $this->step('product', $flags['product'], route('owner.products.index', absolute: false)),
            $this->step('store_open', $flags['store_open'], route('owner.settings.edit', absolute: false)),
        ];

        $completed = count(array_filter($steps, fn (array $step): bool => $step['complete']));
        $total = count($steps);
        $percent = $total === 0 ? 0 : (int) round(($completed / $total) * 100);

        $next = null;
        foreach ($steps as $step) {
            if (! $step['complete']) {
                $next = $step['key'];
                break;
            }
        }

        return [
            'visible' => true,
            'ready' => $completed === $total,
            'completed_count' => $completed,
            'total_count' => $total,
            'percent' => $percent,
            'next_step_key' => $next,
            'steps' => $steps,
        ];
    }

    /**
     * Live completion flags derived from store data (shared with setup wizard).
     *
     * @return array{
     *     store: bool,
     *     billing: bool,
     *     template: bool,
     *     settings: bool,
     *     card: bool,
     *     bot: bool,
     *     telegram_ready: bool,
     *     category: bool,
     *     product: bool,
     *     store_open: bool
     * }
     */
    public function completionFlags(Store $store): array
    {
        return [
            'store' => $this->isStoreCreated($store),
            'billing' => $this->hasActiveBilling($store),
            'template' => $this->hasActiveTemplate($store),
            'settings' => $this->hasCoreSettings($store),
            'card' => CardToCardDestination::storeIsConfigured($store),
            'bot' => $this->hasConnectedBot($store),
            'telegram_ready' => $this->hasTelegramReady($store),
            'category' => $this->hasCategory($store),
            'product' => $this->hasSellableProduct($store),
            'store_open' => $store->status === StoreStatus::Active,
        ];
    }

    /**
     * @return array{key: string, complete: bool, href: string}
     */
    private function step(string $key, bool $complete, string $href): array
    {
        return [
            'key' => $key,
            'complete' => $complete,
            'href' => $href,
        ];
    }

    private function isStoreCreated(Store $store): bool
    {
        return $store->exists && trim((string) $store->name) !== '' && trim((string) $store->slug) !== '';
    }

    private function hasActiveBilling(Store $store): bool
    {
        $hasTrial = StoreTrial::query()
            ->where('store_id', $store->id)
            ->where('status', TrialStatus::Active)
            ->exists();

        if ($hasTrial) {
            return true;
        }

        return StoreSubscription::query()
            ->where('store_id', $store->id)
            ->where('status', SubscriptionStatus::Active)
            ->exists();
    }

    private function hasActiveTemplate(Store $store): bool
    {
        return StoreTemplateAssignment::query()
            ->where('store_id', $store->id)
            ->whereNotNull('template_id')
            ->exists();
    }

    private function hasCoreSettings(Store $store): bool
    {
        if (trim((string) $store->name) === '') {
            return false;
        }

        $phone = trim((string) ($store->support_phone ?? ''));
        $email = trim((string) ($store->support_email ?? ''));

        return $phone !== '' || $email !== '';
    }

    private function hasConnectedBot(Store $store): bool
    {
        $bot = TelegramBot::query()->where('store_id', $store->id)->first();

        return $bot !== null
            && $bot->connection_status === TelegramBotConnectionStatus::Connected
            && $bot->hasStoredToken();
    }

    private function hasTelegramReady(Store $store): bool
    {
        $bot = TelegramBot::query()->where('store_id', $store->id)->first();

        return $bot !== null
            && $bot->connection_status === TelegramBotConnectionStatus::Connected
            && $bot->hasStoredToken()
            && $bot->webhook_synced_at !== null
            && $bot->menu_button_synced_at !== null;
    }

    private function hasCategory(Store $store): bool
    {
        return ProductCategory::query()->where('store_id', $store->id)->exists();
    }

    private function hasSellableProduct(Store $store): bool
    {
        $products = Product::query()
            ->where('store_id', $store->id)
            ->where('status', ProductStatus::Published)
            ->with(['variants' => function ($query): void {
                $query->where('status', VariantStatus::Active);
            }])
            ->get();

        foreach ($products as $product) {
            if ($product->product_structure === ProductStructure::Variable) {
                foreach ($product->variants as $variant) {
                    if ($this->hasAvailableStock($variant->stock_mode, $variant->stock_quantity)) {
                        return true;
                    }
                }

                continue;
            }

            if ($this->hasAvailableStock($product->stock_mode, $product->stock_quantity)) {
                return true;
            }
        }

        return false;
    }

    private function hasAvailableStock(?StockMode $mode, mixed $quantity): bool
    {
        if ($mode === StockMode::Unlimited) {
            return true;
        }

        return is_numeric($quantity) && (int) $quantity > 0;
    }
}
