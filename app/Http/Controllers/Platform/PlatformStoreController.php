<?php

namespace App\Http\Controllers\Platform;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Models\Feature;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Platform\PlatformStoreAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlatformStoreController extends Controller
{
    public function __construct(
        private readonly PlatformStoreAdminService $stores,
    ) {}

    public function index(Request $request): Response
    {
        $items = $this->stores->listStores($request->user())
            ->map(fn (Store $store) => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
                'status' => $store->status?->value,
                'owner_email' => $store->owner?->email,
            ])
            ->values();

        return Inertia::render('Platform/Stores/Index', [
            'stores' => $items,
        ]);
    }

    public function show(Request $request, Store $store): Response
    {
        $payload = $this->stores->storeDetailPayload($request->user(), $store);
        $features = Feature::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'key', 'status'])
            ->map(fn (Feature $f) => [
                'id' => $f->id,
                'name' => $f->name,
                'key' => $f->key,
                'status' => $f->status?->value,
            ])
            ->values();

        return Inertia::render('Platform/Stores/Show', array_merge($payload, [
            'features' => $features,
            'status' => session('status'),
        ]));
    }

    public function updateStatus(Request $request, Store $store): RedirectResponse
    {
        $status = StoreStatus::from((string) $request->input('status'));
        $this->stores->setStatus($request->user(), $store, $status);

        return redirect()
            ->route('platform.stores.show', $store)
            ->with('status', 'Store status updated.');
    }

    public function resetTrial(Request $request, Store $store): RedirectResponse
    {
        $this->stores->resetTrialEligibility($request->user(), $store);

        return redirect()
            ->route('platform.stores.show', $store)
            ->with('status', 'Trial eligibility reset.');
    }

    public function giftEntitlement(Request $request, Store $store): RedirectResponse
    {
        $feature = Feature::query()->findOrFail((int) $request->input('feature_id'));
        $this->stores->giftFeatureEntitlement($request->user(), $store, $feature);

        return redirect()
            ->route('platform.stores.show', $store)
            ->with('status', 'Entitlement gifted.');
    }

    public function activateSubscription(Request $request, Store $store): RedirectResponse
    {
        $subscription = StoreSubscription::query()->findOrFail((int) $request->input('subscription_id'));
        if ((int) $subscription->store_id !== (int) $store->id) {
            abort(403);
        }

        $this->stores->activatePendingSubscription($request->user(), $subscription);

        return redirect()
            ->route('platform.stores.show', $store)
            ->with('status', 'Subscription activated.');
    }
}
