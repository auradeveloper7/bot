<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActivateStoreFeatureRequest;
use App\Models\Feature;
use App\Models\StoreFeature;
use App\Entitlements\EntitlementEvaluationService;
use App\Features\FeatureAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoreFeatureController extends Controller
{
    public function __construct(
        private readonly FeatureAssignmentService $features,
        private readonly EntitlementEvaluationService $evaluator,
    ) {}

    public function catalog(Request $request): Response
    {
        $store = $this->features->resolveCurrentStore($request->user());
        $this->authorize('viewFeatureCatalog', $store);

        $this->evaluator->syncExpiredForStore($store);
        $activeKeys = $this->evaluator->activeKeys($store);

        $items = $this->features->catalogForActor($request->user())
            ->map(function (Feature $feature) use ($store, $activeKeys) {
                $assignment = in_array($feature->key, $activeKeys, true)
                    ? StoreFeature::query()
                        ->where('store_id', $store->id)
                        ->where('feature_id', $feature->id)
                        ->first()
                    : null;

                return $feature->toCatalogPayload($assignment);
            })
            ->values();

        return Inertia::render('Features/Catalog', [
            'features' => $items,
            'canActivate' => $request->user()->can('activateFeature', $store),
        ]);
    }

    public function active(Request $request): Response
    {
        $store = $this->features->resolveCurrentStore($request->user());
        $this->authorize('viewActiveFeatures', $store);

        $items = $this->features->activeForActor($request->user())
            ->map(fn (StoreFeature $row) => $row->feature?->toCatalogPayload($row))
            ->filter()
            ->values();

        return Inertia::render('Features/Active', [
            'features' => $items,
            'canActivate' => $request->user()->can('activateFeature', $store),
            'status' => session('status'),
        ]);
    }

    public function show(Request $request, Feature $feature): Response
    {
        $store = $this->features->resolveCurrentStore($request->user());
        $this->authorize('viewFeatureCatalog', $store);
        $details = $this->features->detailsForActor($request->user(), $feature);

        $assignment = StoreFeature::query()
            ->where('store_id', $store->id)
            ->where('feature_id', $feature->id)
            ->first();

        if ($assignment !== null && ! $this->evaluator->isActive($store, $feature->key)) {
            $assignment = null;
        }

        return Inertia::render('Features/Show', [
            'feature' => $details->toCatalogPayload($assignment),
            'canActivate' => $request->user()->can('activateFeature', $store),
        ]);
    }

    public function activate(ActivateStoreFeatureRequest $request): RedirectResponse
    {
        $feature = Feature::query()->findOrFail((int) $request->validated('feature_id'));
        $this->features->activateForActor($request->user(), $feature);

        return redirect()
            ->route('store.features.active')
            ->with('status', 'Feature activated.');
    }

    public function deactivate(ActivateStoreFeatureRequest $request): RedirectResponse
    {
        $feature = Feature::query()->findOrFail((int) $request->validated('feature_id'));
        $this->features->deactivateForActor($request->user(), $feature);

        return redirect()
            ->route('store.features.active')
            ->with('status', 'Feature deactivated.');
    }
}
