<?php

namespace App\Http\Controllers;

use App\CustomerRewards\CustomerRewardService;
use App\Models\Store;
use App\Referral\ReferralService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerReferralController extends Controller
{
    public function __construct(
        private readonly ReferralService $referrals,
        private readonly CustomerRewardService $customerRewards,
    ) {}

    public function show(Request $request, Store $store): Response
    {
        $code = $this->referrals->ensureCodeForCustomer($store, $request->user());
        $program = $this->referrals->programForStore($store);

        return Inertia::render('Referrals/Apply', [
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
            ],
            'my_code' => $code->toPayload(),
            'program_enabled' => (bool) ($program?->enabled),
            'program_description' => $program?->description,
            'status' => session('status'),
        ]);
    }

    public function apply(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        // Never trust client store_id/customer_id — use route model + auth user.
        $this->referrals->applyCode($request->user(), $store, $validated['code']);

        return redirect()
            ->route('customer.referrals.show', $store)
            ->with('status', 'Referral applied.');
    }

    public function rewards(Request $request, Store $store): Response
    {
        $rewards = $this->customerRewards->listForAuthenticatedCustomer(
            $request->user(),
            $store,
        );

        return Inertia::render('Referrals/MyRewards', [
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
            ],
            'rewards' => $rewards->map(fn ($r) => $r->toPayload())->values()->all(),
        ]);
    }
}
