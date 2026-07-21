<?php

namespace App\Http\Controllers;

use App\Entitlements\StoreEntitlementService;
use App\Models\StoreEntitlement;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoreEntitlementController extends Controller
{
    public function __construct(
        private readonly StoreEntitlementService $entitlements,
    ) {}

    public function index(Request $request): Response
    {
        $store = $this->entitlements->resolveCurrentStore($request->user());
        $this->authorize('viewEntitlements', $store);

        $items = $this->entitlements->listActiveForActor($request->user())
            ->map(fn (StoreEntitlement $row) => $row->toPayload())
            ->values();

        return Inertia::render('Entitlements/Index', [
            'entitlements' => $items,
        ]);
    }

    public function show(Request $request, StoreEntitlement $entitlement): Response
    {
        $resolved = $this->entitlements->findForActor($request->user(), $entitlement->id);
        $this->authorize('view', $resolved);

        return Inertia::render('Entitlements/Show', [
            'entitlement' => $resolved->toPayload(),
        ]);
    }
}
