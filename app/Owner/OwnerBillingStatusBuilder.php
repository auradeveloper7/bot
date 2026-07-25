<?php

namespace App\Owner;

use App\Billing\StoreSubscriptionService;
use App\Billing\StoreTrialService;
use App\Enums\SubscriptionStatus;
use App\Enums\TrialStatus;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\StoreTrial;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Read-only Owner dashboard billing snapshot. Does not activate or mutate billing.
 */
final class OwnerBillingStatusBuilder
{
    public function __construct(
        private readonly StoreSubscriptionService $subscriptions,
        private readonly StoreTrialService $trials,
    ) {}

    /**
     * @return array{
     *     state: string,
     *     plan_name: string|null,
     *     starts_at: string|null,
     *     ends_at: string|null,
     *     days_remaining: int|null,
     *     message: string,
     *     ctas: list<array{label: string, href: string}>
     * }
     */
    public function forActor(User $actor, Store $store): array
    {
        $this->subscriptions->syncExpiredForStore($store);
        $this->trials->syncExpiredForStore($store);

        $trial = StoreTrial::query()
            ->with('plan')
            ->where('store_id', $store->id)
            ->where('status', TrialStatus::Active)
            ->orderByDesc('id')
            ->first();

        if ($trial !== null) {
            return $this->fromTrial($trial);
        }

        $open = StoreSubscription::query()
            ->with('plan')
            ->where('store_id', $store->id)
            ->whereIn('status', [
                SubscriptionStatus::Pending->value,
                SubscriptionStatus::Active->value,
                SubscriptionStatus::Suspended->value,
            ])
            ->orderByDesc('id')
            ->first();

        if ($open !== null) {
            return $this->fromSubscription($open);
        }

        $closed = StoreSubscription::query()
            ->with('plan')
            ->where('store_id', $store->id)
            ->whereIn('status', [
                SubscriptionStatus::Expired->value,
                SubscriptionStatus::Cancelled->value,
            ])
            ->orderByDesc('id')
            ->first();

        if ($closed !== null) {
            return $this->fromSubscription($closed);
        }

        return [
            'state' => 'none',
            'plan_name' => null,
            'starts_at' => null,
            'ends_at' => null,
            'days_remaining' => null,
            'message' => 'هنوز اشتراکی برای این فروشگاه ثبت نشده است.',
            'ctas' => [
                [
                    'label' => 'انتخاب پلن',
                    'href' => route('store.billing.plans', absolute: false),
                ],
            ],
        ];
    }

    /**
     * @return array{
     *     state: string,
     *     plan_name: string|null,
     *     starts_at: string|null,
     *     ends_at: string|null,
     *     days_remaining: int|null,
     *     message: string,
     *     ctas: list<array{label: string, href: string}>
     * }
     */
    private function fromTrial(StoreTrial $trial): array
    {
        return [
            'state' => 'trial',
            'plan_name' => $trial->plan?->name,
            'starts_at' => $trial->starts_at?->toIso8601String(),
            'ends_at' => $trial->ends_at?->toIso8601String(),
            'days_remaining' => $this->daysRemaining($trial->ends_at),
            'message' => 'دوره آزمایشی فروشگاه فعال است.',
            'ctas' => [
                [
                    'label' => 'مشاهده دوره آزمایشی',
                    'href' => route('store.billing.trial', absolute: false),
                ],
                [
                    'label' => 'انتخاب پلن',
                    'href' => route('store.billing.plans', absolute: false),
                ],
            ],
        ];
    }

    /**
     * @return array{
     *     state: string,
     *     plan_name: string|null,
     *     starts_at: string|null,
     *     ends_at: string|null,
     *     days_remaining: int|null,
     *     message: string,
     *     ctas: list<array{label: string, href: string}>
     * }
     */
    private function fromSubscription(StoreSubscription $subscription): array
    {
        $state = $subscription->status?->value ?? 'none';
        $planName = $subscription->plan?->name;

        return match ($subscription->status) {
            SubscriptionStatus::Pending => [
                'state' => $state,
                'plan_name' => $planName,
                'starts_at' => $subscription->starts_at?->toIso8601String(),
                'ends_at' => $subscription->ends_at?->toIso8601String(),
                'days_remaining' => null,
                'message' => 'اشتراک در انتظار فعال‌سازی است.',
                'ctas' => [
                    [
                        'label' => 'مشاهده وضعیت اشتراک',
                        'href' => route('store.billing.subscription', absolute: false),
                    ],
                ],
            ],
            SubscriptionStatus::Active => [
                'state' => $state,
                'plan_name' => $planName,
                'starts_at' => $subscription->starts_at?->toIso8601String(),
                'ends_at' => $subscription->ends_at?->toIso8601String(),
                'days_remaining' => $this->daysRemaining($subscription->ends_at),
                'message' => 'اشتراک فروشگاه فعال است.',
                'ctas' => [
                    [
                        'label' => 'مشاهده اشتراک',
                        'href' => route('store.billing.subscription', absolute: false),
                    ],
                ],
            ],
            SubscriptionStatus::Suspended => [
                'state' => $state,
                'plan_name' => $planName,
                'starts_at' => $subscription->starts_at?->toIso8601String(),
                'ends_at' => $subscription->ends_at?->toIso8601String(),
                'days_remaining' => $this->daysRemaining($subscription->ends_at),
                'message' => 'اشتراک فروشگاه تعلیق شده است.',
                'ctas' => [
                    [
                        'label' => 'مشاهده وضعیت اشتراک',
                        'href' => route('store.billing.subscription', absolute: false),
                    ],
                ],
            ],
            SubscriptionStatus::Expired => [
                'state' => $state,
                'plan_name' => $planName,
                'starts_at' => $subscription->starts_at?->toIso8601String(),
                'ends_at' => $subscription->ends_at?->toIso8601String(),
                'days_remaining' => null,
                'message' => 'اشتراک فروشگاه منقضی شده است.',
                'ctas' => [
                    [
                        'label' => 'انتخاب پلن جدید',
                        'href' => route('store.billing.plans', absolute: false),
                    ],
                ],
            ],
            SubscriptionStatus::Cancelled => [
                'state' => $state,
                'plan_name' => $planName,
                'starts_at' => $subscription->starts_at?->toIso8601String(),
                'ends_at' => $subscription->ends_at?->toIso8601String(),
                'days_remaining' => null,
                'message' => 'اشتراک فروشگاه لغو شده است.',
                'ctas' => [
                    [
                        'label' => 'انتخاب پلن جدید',
                        'href' => route('store.billing.plans', absolute: false),
                    ],
                ],
            ],
            default => [
                'state' => 'none',
                'plan_name' => null,
                'starts_at' => null,
                'ends_at' => null,
                'days_remaining' => null,
                'message' => 'هنوز اشتراکی برای این فروشگاه ثبت نشده است.',
                'ctas' => [
                    [
                        'label' => 'انتخاب پلن',
                        'href' => route('store.billing.plans', absolute: false),
                    ],
                ],
            ],
        };
    }

    private function daysRemaining(?Carbon $endsAt): ?int
    {
        if ($endsAt === null) {
            return null;
        }

        $days = (int) now()->startOfDay()->diffInDays($endsAt->copy()->startOfDay(), false);

        return max(0, $days);
    }
}
