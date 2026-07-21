<?php

namespace App\Features;

use App\Enums\FeatureStatus;
use App\Enums\Role;
use App\Entitlements\EntitlementEvaluationService;
use App\Entitlements\StoreEntitlementService;
use App\Models\Feature;
use App\Models\Store;
use App\Models\StoreFeature;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Store-scoped feature catalog + activation. Activation grants StoreEntitlement (SSoT). No payments.
 */
final class FeatureAssignmentService
{
    public function __construct(
        private readonly CurrentStoreResolver $stores,
        private readonly BusinessRuleEngine $rules,
        private readonly StoreEntitlementService $entitlements,
        private readonly EntitlementEvaluationService $evaluator,
    ) {}

    public function resolveCurrentStore(User $actor): Store
    {
        $store = $this->stores->resolve($actor);

        if ($store === null || ! Gate::forUser($actor)->allows('view', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    /**
     * @return Collection<int, Feature>
     */
    public function catalogForActor(User $actor): Collection
    {
        $store = $this->resolveCurrentStore($actor);
        $this->authorizeViewCatalog($actor, $store);

        return $this->visibleCatalogFeatures($store);
    }

    /**
     * Active features derived from effectively active entitlements.
     *
     * @return Collection<int, StoreFeature>
     */
    public function activeForActor(User $actor): Collection
    {
        $store = $this->resolveCurrentStore($actor);
        $this->authorizeViewActive($actor, $store);
        $this->evaluator->syncExpiredForStore($store);

        $activeFeatureIds = $this->evaluator->listEffectivelyActive($store)
            ->pluck('feature_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($activeFeatureIds === []) {
            return collect();
        }

        return StoreFeature::query()
            ->with(['feature.category'])
            ->where('store_id', $store->id)
            ->whereIn('feature_id', $activeFeatureIds)
            ->where('is_active', true)
            ->orderByDesc('activated_at')
            ->get();
    }

    public function detailsForActor(User $actor, Feature $feature): Feature
    {
        $store = $this->resolveCurrentStore($actor);
        $this->authorizeViewCatalog($actor, $store);
        $this->assertInCatalog($store, $feature);

        return $feature->loadMissing('category');
    }

    public function activateForActor(User $actor, Feature $feature): StoreFeature
    {
        $store = $this->resolveCurrentStore($actor);

        return $this->activateForStore($actor, $store, $feature);
    }

    public function activateForStore(User $actor, Store $store, Feature $feature): StoreFeature
    {
        if (! Gate::forUser($actor)->allows('activateFeature', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $this->assertInCatalog($store, $feature);

        $isPlatform = $actor->hasRole(Role::PlatformAdmin);
        if (! $isPlatform && ! $feature->isOwnerActivatable()) {
            throw ValidationException::withMessages([
                'feature' => 'This feature cannot be activated without a future payment/subscription flow.',
            ]);
        }

        if ($feature->isDisabled()) {
            throw ValidationException::withMessages([
                'feature' => 'This feature is disabled.',
            ]);
        }

        $this->entitlements->grantForFeature(
            actor: $actor,
            store: $store,
            feature: $feature,
            source: 'feature_activation',
        );

        $assignment = StoreFeature::query()
            ->with('feature.category')
            ->where('store_id', $store->id)
            ->where('feature_id', $feature->id)
            ->where('is_active', true)
            ->first();

        if ($assignment === null) {
            throw ValidationException::withMessages([
                'feature' => 'Feature entitlement was granted but projection is missing.',
            ]);
        }

        return $assignment;
    }

    public function deactivateForActor(User $actor, Feature $feature): StoreFeature
    {
        $store = $this->resolveCurrentStore($actor);

        if (! Gate::forUser($actor)->allows('activateFeature', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $this->entitlements->cancelForFeature($actor, $store, $feature);

        $assignment = StoreFeature::query()
            ->with('feature.category')
            ->where('store_id', $store->id)
            ->where('feature_id', $feature->id)
            ->first();

        if ($assignment === null) {
            throw ValidationException::withMessages([
                'feature' => 'Feature is not assigned to this store.',
            ]);
        }

        return $assignment->refresh()->load('feature.category');
    }

    public function isFeatureEntitled(Store $store, string $featureKey): bool
    {
        return $this->evaluator->isActive($store, $featureKey);
    }

    /**
     * @return Collection<int, Feature>
     */
    private function visibleCatalogFeatures(Store $store): Collection
    {
        $catalog = $this->rules->effectiveValue(
            'feature.catalog',
            new EvaluationContext(storeId: $store->id),
        );

        if (! is_array($catalog)) {
            return collect();
        }

        return Feature::query()
            ->with('category')
            ->where('is_visible', true)
            ->where('status', '!=', FeatureStatus::Disabled)
            ->whereIn('slug', $catalog)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function assertInCatalog(Store $store, Feature $feature): void
    {
        if (! $feature->isCatalogVisible()) {
            throw ValidationException::withMessages([
                'feature' => 'This feature is not available.',
            ]);
        }

        $decision = $this->rules->evaluate(
            'feature.catalog',
            new EvaluationContext(storeId: $store->id, candidate: $feature->slug),
        );

        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'feature' => 'This feature is not listed in the platform feature catalog.',
            ]);
        }
    }

    private function authorizeViewCatalog(User $actor, Store $store): void
    {
        if (! Gate::forUser($actor)->allows('viewFeatureCatalog', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    private function authorizeViewActive(User $actor, Store $store): void
    {
        if (! Gate::forUser($actor)->allows('viewActiveFeatures', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }
}
