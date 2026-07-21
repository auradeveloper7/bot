<?php

namespace App\Http\Controllers\Platform;

use App\Billing\StoreTrialService;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\StoreTrial;
use App\Platform\PlatformAdminGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlatformTrialController extends Controller
{
    public function __construct(
        private readonly StoreTrialService $trials,
    ) {}

    public function index(Request $request): Response
    {
        PlatformAdminGate::assert($request->user());

        $items = StoreTrial::query()
            ->with(['plan', 'store'])
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (StoreTrial $row) => array_merge($row->toPayload(), [
                'store_name' => $row->store?->name,
            ]))
            ->values();

        return Inertia::render('Platform/Trials/Index', [
            'trials' => $items,
            'status' => session('status'),
        ]);
    }

    public function resetEligibility(Request $request): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());
        $store = Store::query()->findOrFail((int) $request->input('store_id'));
        $this->trials->resetEligibility($request->user(), $store);

        return redirect()
            ->route('platform.trials.index')
            ->with('status', 'Trial eligibility reset.');
    }
}
