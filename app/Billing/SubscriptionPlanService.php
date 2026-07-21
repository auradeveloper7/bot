<?php

namespace App\Billing;

use App\Enums\BillingPeriod;
use App\Enums\PlanStatus;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Platform-admin subscription plan catalog. No payments.
 */
final class SubscriptionPlanService
{
    public function __construct(
        private readonly BusinessRuleEngine $rules,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function create(User $actor, array $input): SubscriptionPlan
    {
        $this->authorizeManage($actor);
        $payload = $this->normalize($input, null);

        return SubscriptionPlan::query()->create(array_merge($payload, [
            'status' => PlanStatus::Draft,
        ]));
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function update(User $actor, SubscriptionPlan $plan, array $input): SubscriptionPlan
    {
        $this->authorizeManage($actor);

        if ($plan->status === PlanStatus::Archived) {
            throw ValidationException::withMessages([
                'status' => 'Archived plans cannot be edited.',
            ]);
        }

        $payload = $this->normalize($input, $plan);
        $plan->fill($payload);
        $plan->save();

        return $plan->refresh();
    }

    public function publish(User $actor, SubscriptionPlan $plan): SubscriptionPlan
    {
        $this->authorizeManage($actor);

        if ($plan->status === PlanStatus::Archived) {
            throw ValidationException::withMessages([
                'status' => 'Archived plans cannot be published.',
            ]);
        }

        PlanConfiguration::fromArray(
            is_array($plan->configuration) ? $plan->configuration : [],
            $this->rules,
        );

        $plan->status = PlanStatus::Published;
        $plan->save();

        return $plan->refresh();
    }

    public function hide(User $actor, SubscriptionPlan $plan): SubscriptionPlan
    {
        $this->authorizeManage($actor);
        $plan->status = PlanStatus::Hidden;
        $plan->save();

        return $plan->refresh();
    }

    public function archive(User $actor, SubscriptionPlan $plan): SubscriptionPlan
    {
        $this->authorizeManage($actor);
        $plan->status = PlanStatus::Archived;
        $plan->save();

        return $plan->refresh();
    }

    /**
     * Published plans enabled by M16 subscription.plans_enabled for a store context.
     *
     * @return Collection<int, SubscriptionPlan>
     */
    public function availableForStore(?int $storeId = null): Collection
    {
        $enabled = $this->rules->effectiveValue(
            'subscription.plans_enabled',
            new EvaluationContext(storeId: $storeId),
        );
        $enabledList = is_array($enabled) ? $enabled : [];

        return SubscriptionPlan::query()
            ->where('status', PlanStatus::Published)
            ->whereIn('slug', $enabledList)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Full plan catalog for Platform Admin console.
     *
     * @return Collection<int, SubscriptionPlan>
     */
    public function listAllForPlatform(User $actor): Collection
    {
        $this->authorizeManage($actor);

        return SubscriptionPlan::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function authorizeManage(User $actor): void
    {
        if (! Gate::forUser($actor)->allows('manage', SubscriptionPlan::class)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function normalize(array $input, ?SubscriptionPlan $existing): array
    {
        $payload = [];

        if (array_key_exists('name', $input) || $existing === null) {
            $name = trim((string) ($input['name'] ?? ''));
            if ($name === '') {
                throw ValidationException::withMessages(['name' => 'Plan name is required.']);
            }
            $payload['name'] = $name;
        }

        if (array_key_exists('slug', $input) || isset($payload['name']) || $existing === null) {
            $slugSource = array_key_exists('slug', $input)
                ? (string) $input['slug']
                : (string) ($payload['name'] ?? $existing?->name);
            $slug = Str::slug($slugSource);
            if ($slug === '') {
                throw ValidationException::withMessages(['slug' => 'Plan slug is required.']);
            }
            $dup = SubscriptionPlan::query()->where('slug', $slug);
            if ($existing !== null) {
                $dup->whereKeyNot($existing->id);
            }
            if ($dup->exists()) {
                throw ValidationException::withMessages(['slug' => 'This plan slug is already taken.']);
            }
            $payload['slug'] = $slug;
        }

        if (array_key_exists('description', $input)) {
            $payload['description'] = $input['description'] === null || $input['description'] === ''
                ? null
                : (string) $input['description'];
        }

        if (array_key_exists('billing_period', $input) || $existing === null) {
            $payload['billing_period'] = BillingPeriod::from(
                (string) ($input['billing_period'] ?? BillingPeriod::Monthly->value)
            );
        }

        if (array_key_exists('price_minor', $input) || $existing === null) {
            $payload['price_minor'] = $this->requireMinorUnits($input['price_minor'] ?? null);
        }

        if (array_key_exists('currency', $input) || $existing === null) {
            $currency = strtoupper(trim((string) ($input['currency'] ?? 'IRR')));
            $decision = $this->rules->evaluate(
                'money.platform_currency_catalog',
                new EvaluationContext(candidate: $currency),
            );
            if ($decision->denied()) {
                throw ValidationException::withMessages([
                    'currency' => 'The selected currency is not supported.',
                ]);
            }
            $payload['currency'] = $currency;
        }

        if (array_key_exists('trial_days', $input) || $existing === null) {
            $days = $input['trial_days'] ?? 0;
            if (! is_numeric($days) || (int) $days < 0) {
                throw ValidationException::withMessages([
                    'trial_days' => 'Trial days must be a non-negative integer.',
                ]);
            }
            $payload['trial_days'] = (int) $days;
        }

        if (array_key_exists('configuration', $input) || $existing === null) {
            $raw = $input['configuration'] ?? ['schema_version' => 1, 'feature_keys' => [], 'rule_keys' => []];
            if (! is_array($raw)) {
                throw ValidationException::withMessages([
                    'configuration' => 'Plan configuration must be an object.',
                ]);
            }
            $payload['configuration'] = PlanConfiguration::validateAndNormalize($raw, $this->rules);
        }

        if (array_key_exists('sort_order', $input)) {
            $payload['sort_order'] = (int) $input['sort_order'];
        }

        return $payload;
    }

    private function requireMinorUnits(mixed $value): int
    {
        if (is_int($value) && $value >= 0) {
            return $value;
        }

        if (is_string($value) && $value !== '' && ctype_digit($value)) {
            return (int) $value;
        }

        throw ValidationException::withMessages([
            'price_minor' => 'Money must be an integer amount in minor units.',
        ]);
    }
}
