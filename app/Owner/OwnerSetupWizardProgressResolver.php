<?php

namespace App\Owner;

use App\Enums\Role;
use App\Models\Store;
use App\Models\User;

/**
 * Resolves the 10-step Owner setup wizard from live store/account data.
 * No extra progress columns — completion is derived, same source as the dashboard checklist.
 */
final class OwnerSetupWizardProgressResolver
{
    /** @var list<string> */
    public const STEPS = [
        'register',
        'store',
        'template',
        'customize',
        'payment',
        'telegram',
        'category',
        'product',
        'billing',
        'finish',
    ];

    public function __construct(
        private readonly OwnerSetupChecklistBuilder $checklist,
    ) {}

    public function isValidStep(string $step): bool
    {
        return in_array($step, self::STEPS, true);
    }

    /**
     * @return array{
     *     eligible: bool,
     *     ready: bool,
     *     current_step: string,
     *     completed_count: int,
     *     total_count: int,
     *     percent: int,
     *     store: array{id: int, name: string, slug: string, status: string|null}|null,
     *     steps: list<array{
     *         key: string,
     *         index: int,
     *         complete: bool,
     *         current: bool,
     *         locked: bool,
     *         href: string,
     *         action_href: string|null,
     *         summary: array<string, mixed>
     *     }>
     * }|null
     */
    public function forActor(?User $actor): ?array
    {
        if ($actor === null || ! $actor->hasRole(Role::StoreOwner)) {
            return null;
        }

        $store = $actor->ownedStore;
        if ($store !== null && (int) $store->owner_user_id !== (int) $actor->id) {
            return null;
        }

        $flags = $store !== null
            ? $this->checklist->completionFlags($store)
            : [
                'store' => false,
                'billing' => false,
                'template' => false,
                'settings' => false,
                'card' => false,
                'bot' => false,
                'telegram_ready' => false,
                'category' => false,
                'product' => false,
                'store_open' => false,
            ];

        $completeByKey = [
            'register' => true,
            'store' => $flags['store'],
            'template' => $flags['template'],
            'customize' => $flags['settings'],
            'payment' => $flags['card'],
            'telegram' => $flags['bot'],
            'category' => $flags['category'],
            'product' => $flags['product'],
            'billing' => $flags['billing'],
            'finish' => $flags['store_open'],
        ];

        $currentStep = self::STEPS[0];
        foreach (self::STEPS as $key) {
            if (! $completeByKey[$key]) {
                $currentStep = $key;
                break;
            }
            $currentStep = $key;
        }

        $ready = ! in_array(false, $completeByKey, true);
        if ($ready) {
            $currentStep = 'finish';
        }

        $currentIndex = array_search($currentStep, self::STEPS, true);
        $currentIndex = $currentIndex === false ? 0 : $currentIndex;

        $steps = [];
        foreach (self::STEPS as $index => $key) {
            $complete = $completeByKey[$key];

            $steps[] = [
                'key' => $key,
                'index' => $index + 1,
                'complete' => $complete,
                'current' => $key === $currentStep,
                'locked' => $index > $currentIndex,
                'href' => route('owner.setup.show', ['step' => $key], absolute: false),
                'action_href' => $this->actionHref($key, $store),
                'summary' => $this->summaryFor($key, $actor, $store, $complete),
            ];
        }

        $completedCount = count(array_filter($completeByKey));
        $total = count(self::STEPS);

        return [
            'eligible' => true,
            'ready' => $ready,
            'current_step' => $currentStep,
            'completed_count' => $completedCount,
            'total_count' => $total,
            'percent' => (int) round(($completedCount / $total) * 100),
            'store' => $store === null ? null : [
                'id' => (int) $store->id,
                'name' => (string) $store->name,
                'slug' => (string) $store->slug,
                'status' => $store->status?->value,
            ],
            'steps' => $steps,
        ];
    }

    public function currentStepKey(?User $actor): ?string
    {
        $progress = $this->forActor($actor);

        return $progress['current_step'] ?? null;
    }

    private function actionHref(string $key, ?Store $store): ?string
    {
        return match ($key) {
            'register' => route('profile.edit', absolute: false),
            'store' => route('owner.onboarding', absolute: false),
            'template' => $store ? route('store.templates.catalog', absolute: false) : null,
            'customize', 'payment', 'finish' => $store ? route('owner.settings.edit', absolute: false) : null,
            'telegram' => $store ? route('owner.telegram-bot.show', absolute: false) : null,
            'category' => $store ? route('owner.categories.index', absolute: false) : null,
            'product' => $store ? route('owner.products.create', absolute: false) : null,
            'billing' => $store ? route('store.billing.trial', absolute: false) : null,
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function summaryFor(string $key, User $actor, ?Store $store, bool $complete): array
    {
        return match ($key) {
            'register' => [
                'name' => $actor->name,
                'email' => $actor->email,
                'mobile' => $actor->mobile,
                'status' => 'complete',
            ],
            'store' => [
                'created' => $store !== null,
                'name' => $store?->name,
                'slug' => $store?->slug,
                'status' => $complete ? 'complete' : 'incomplete',
            ],
            'template' => [
                'status' => $complete ? 'complete' : 'incomplete',
            ],
            'customize' => [
                'name' => $store?->name,
                'support_phone' => $store?->support_phone,
                'support_email' => $store?->support_email,
                'status' => $complete ? 'complete' : 'incomplete',
            ],
            'payment' => [
                'configured' => $complete,
                'status' => $complete ? 'complete' : 'incomplete',
            ],
            'telegram' => [
                'connected' => $complete,
                'status' => $complete ? 'complete' : 'incomplete',
            ],
            'category' => [
                'status' => $complete ? 'complete' : 'incomplete',
            ],
            'product' => [
                'status' => $complete ? 'complete' : 'incomplete',
            ],
            'billing' => [
                'status' => $complete ? 'complete' : 'incomplete',
            ],
            'finish' => [
                'store_status' => $store?->status?->value,
                'status' => $complete ? 'complete' : 'incomplete',
            ],
            default => ['status' => $complete ? 'complete' : 'incomplete'],
        };
    }
}
