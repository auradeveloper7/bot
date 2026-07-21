<?php

namespace App\Http\Controllers;

use App\Enums\CustomerRewardType;
use App\Enums\ReferralRewardTarget;
use App\Referral\ReferralService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoreReferralController extends Controller
{
    public function __construct(
        private readonly ReferralService $referrals,
    ) {}

    public function settings(Request $request): Response
    {
        $store = $this->referrals->resolveCurrentStore($request->user());
        $this->authorize('viewReferrals', $store);

        $program = $this->referrals->ensureProgram($store);

        return Inertia::render('Referrals/Settings', [
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
            ],
            'program' => $program->toPayload(),
            'can_manage' => $request->user()->can('manageReferrals', $store),
            'status' => session('status'),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $store = $this->referrals->resolveCurrentStore($request->user());
        $this->authorize('manageReferrals', $store);

        $validated = $request->validate([
            'enabled' => ['sometimes', 'boolean'],
            'allow_self_referral' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->referrals->updateProgramForActor($request->user(), [
            'enabled' => $request->boolean('enabled'),
            'allow_self_referral' => $request->boolean('allow_self_referral'),
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('store.referrals.settings')
            ->with('status', 'Referral settings saved.');
    }

    public function rewards(Request $request): Response
    {
        $store = $this->referrals->resolveCurrentStore($request->user());
        $this->authorize('viewReferrals', $store);

        $program = $this->referrals->ensureProgram($store);

        return Inertia::render('Referrals/Rewards', [
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
            ],
            'program' => $program->toPayload(),
            'store_targets' => array_map(
                fn (ReferralRewardTarget $t) => $t->value,
                ReferralRewardTarget::cases(),
            ),
            'customer_targets' => array_map(
                fn (CustomerRewardType $t) => $t->value,
                CustomerRewardType::cases(),
            ),
            'can_manage' => $request->user()->can('manageReferrals', $store),
            'status' => session('status'),
        ]);
    }

    public function updateRewards(Request $request): RedirectResponse
    {
        $store = $this->referrals->resolveCurrentStore($request->user());
        $this->authorize('manageReferrals', $store);

        $validated = $request->validate([
            'reward_referrer' => ['nullable', 'array'],
            'reward_referrer.schema_version' => ['required_with:reward_referrer', 'integer'],
            'reward_referrer.target' => ['required_with:reward_referrer', 'string'],
            'reward_referrer.key' => ['required_with:reward_referrer', 'string', 'max:128'],
            'reward_referrer.duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'reward_referred_customer' => ['nullable', 'array'],
            'reward_referred_customer.schema_version' => ['required_with:reward_referred_customer', 'integer'],
            'reward_referred_customer.target' => ['required_with:reward_referred_customer', 'string'],
            'reward_referred_customer.key' => ['required_with:reward_referred_customer', 'string', 'max:128'],
            'reward_referred_customer.duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        $this->referrals->updateProgramForActor($request->user(), [
            'reward_referrer' => $validated['reward_referrer'] ?? null,
            'reward_referred_customer' => $validated['reward_referred_customer'] ?? null,
        ]);

        return redirect()
            ->route('store.referrals.rewards')
            ->with('status', 'Referral rewards saved.');
    }

    public function history(Request $request): Response
    {
        $store = $this->referrals->resolveCurrentStore($request->user());
        $this->authorize('viewReferrals', $store);

        $rows = $this->referrals->historyForActor($request->user());

        return Inertia::render('Referrals/History', [
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
            ],
            'referrals' => array_map(fn ($r) => $r->toPayload(), $rows),
            'can_manage' => $request->user()->can('manageReferrals', $store),
            'status' => session('status'),
        ]);
    }
}
