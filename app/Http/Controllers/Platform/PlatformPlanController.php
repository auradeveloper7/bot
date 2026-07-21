<?php

namespace App\Http\Controllers\Platform;

use App\Billing\SubscriptionPlanService;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Platform\PlatformAdminGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlatformPlanController extends Controller
{
    public function __construct(
        private readonly SubscriptionPlanService $plans,
    ) {}

    public function index(Request $request): Response
    {
        PlatformAdminGate::assert($request->user());

        $items = $this->plans->listAllForPlatform($request->user())
            ->map(fn (SubscriptionPlan $plan) => $plan->toPayload())
            ->values();

        return Inertia::render('Platform/Plans/Index', [
            'plans' => $items,
            'status' => session('status'),
        ]);
    }

    public function publish(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $this->plans->publish($request->user(), $plan);

        return redirect()
            ->route('platform.plans.index')
            ->with('status', 'Plan published.');
    }

    public function hide(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $this->plans->hide($request->user(), $plan);

        return redirect()
            ->route('platform.plans.index')
            ->with('status', 'Plan hidden.');
    }

    public function archive(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $this->plans->archive($request->user(), $plan);

        return redirect()
            ->route('platform.plans.index')
            ->with('status', 'Plan archived.');
    }
}
