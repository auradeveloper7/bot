<?php

namespace App\Http\Controllers;

use App\Billing\StoreSubscriptionService;
use App\Billing\StoreTrialService;
use App\Billing\SubscriptionPlanService;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\StoreTrial;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoreBillingController extends Controller
{
    public function __construct(
        private readonly SubscriptionPlanService $plans,
        private readonly StoreSubscriptionService $subscriptions,
        private readonly StoreTrialService $trials,
    ) {}

    public function plans(Request $request): Response
    {
        $store = $this->subscriptions->resolveCurrentStore($request->user());
        $this->authorize('viewPlans', $store);

        $items = $this->plans->availableForStore($store->id)
            ->map(fn (SubscriptionPlan $plan) => $plan->toPayload())
            ->values();

        return Inertia::render('Billing/Plans', [
            ...$this->ownerShell($request->user(), $store),
            'plans' => $items,
            'canSelect' => $request->user()->can('selectSubscription', $store),
            'status' => session('status'),
        ]);
    }

    public function subscription(Request $request): Response
    {
        $store = $this->subscriptions->resolveCurrentStore($request->user());
        $this->authorize('viewSubscription', $store);

        $current = $this->subscriptions->currentForActor($request->user());

        return Inertia::render('Billing/Subscription', [
            ...$this->ownerShell($request->user(), $store),
            'subscription' => $current?->toPayload(),
            'canManage' => $request->user()->can('selectSubscription', $store),
            'status' => session('status'),
        ]);
    }

    public function trial(Request $request): Response
    {
        $store = $this->trials->resolveCurrentStore($request->user());
        $this->authorize('viewTrial', $store);

        $current = $this->trials->currentForActor($request->user());

        return Inertia::render('Billing/Trial', [
            ...$this->ownerShell($request->user(), $store),
            'trial' => $current?->toPayload(),
            'canManage' => $request->user()->can('startTrial', $store),
            'status' => session('status'),
        ]);
    }

    public function selectPlan(Request $request): RedirectResponse
    {
        $store = $this->subscriptions->resolveCurrentStore($request->user());
        $this->authorize('selectSubscription', $store);

        $plan = SubscriptionPlan::query()->findOrFail((int) $request->input('plan_id'));
        $this->subscriptions->selectPlan($request->user(), $plan);

        return redirect()
            ->route('store.billing.subscription')
            ->with('status', 'Plan selected (pending). Awaiting trusted activation.');
    }

    public function cancelSubscription(Request $request): RedirectResponse
    {
        $store = $this->subscriptions->resolveCurrentStore($request->user());
        $this->authorize('selectSubscription', $store);

        $subscription = StoreSubscription::query()->findOrFail((int) $request->input('subscription_id'));
        $this->subscriptions->cancel($request->user(), $subscription);

        return redirect()
            ->route('store.billing.subscription')
            ->with('status', 'Subscription cancelled.');
    }

    public function startTrial(Request $request): RedirectResponse
    {
        $store = $this->trials->resolveCurrentStore($request->user());
        $this->authorize('startTrial', $store);

        // Only plan_id is accepted; status/dates/source are never taken from the request.
        $planId = $request->input('plan_id');
        $plan = is_numeric($planId) ? SubscriptionPlan::query()->findOrFail((int) $planId) : null;
        $this->trials->start($request->user(), $plan);

        return redirect()
            ->route('store.billing.trial')
            ->with('status', 'Trial started.');
    }

    public function cancelTrial(Request $request): RedirectResponse
    {
        $store = $this->trials->resolveCurrentStore($request->user());
        $this->authorize('startTrial', $store);

        $trial = StoreTrial::query()->findOrFail((int) $request->input('trial_id'));
        $this->trials->cancel($request->user(), $trial);

        return redirect()
            ->route('store.billing.trial')
            ->with('status', 'Trial cancelled.');
    }

    /**
     * @return array{storeName: string, ownerName: string}
     */
    private function ownerShell(?User $user, Store $store): array
    {
        return [
            'storeName' => $store->name,
            'ownerName' => $user?->name ?? 'Owner',
        ];
    }
}
