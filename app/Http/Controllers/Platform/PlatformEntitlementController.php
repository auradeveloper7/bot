<?php

namespace App\Http\Controllers\Platform;

use App\Enums\EntitlementType;
use App\Entitlements\StoreEntitlementService;
use App\Http\Controllers\Controller;
use App\Models\Feature;
use App\Models\Store;
use App\Models\StoreEntitlement;
use App\Platform\PlatformAdminGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlatformEntitlementController extends Controller
{
    public function __construct(
        private readonly StoreEntitlementService $entitlements,
    ) {}

    public function index(Request $request): Response
    {
        PlatformAdminGate::assert($request->user());

        $items = StoreEntitlement::query()
            ->with(['feature', 'store'])
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (StoreEntitlement $row) => array_merge($row->toPayload(), [
                'store_name' => $row->store?->name,
            ]))
            ->values();

        $features = Feature::query()
            ->orderBy('name')
            ->get(['id', 'name', 'key'])
            ->map(fn (Feature $f) => [
                'id' => $f->id,
                'name' => $f->name,
                'key' => $f->key,
            ])
            ->values();

        $stores = Store::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Store $s) => [
                'id' => $s->id,
                'name' => $s->name,
            ])
            ->values();

        return Inertia::render('Platform/Entitlements/Index', [
            'entitlements' => $items,
            'features' => $features,
            'stores' => $stores,
            'status' => session('status'),
        ]);
    }

    public function gift(Request $request): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());

        $store = Store::query()->findOrFail((int) $request->input('store_id'));
        $feature = Feature::query()->findOrFail((int) $request->input('feature_id'));

        $this->entitlements->grant(
            actor: $request->user(),
            store: $store,
            entitlementKey: $feature->key,
            type: EntitlementType::Gifted,
            feature: $feature,
            source: 'platform_gift',
            meta: ['gifted_by_user_id' => $request->user()->id],
        );

        return redirect()
            ->route('platform.entitlements.index')
            ->with('status', 'Entitlement gifted.');
    }
}
