<?php

namespace App\Http\Controllers\Platform;

use App\Billing\SubscriptionPlanService;
use App\Enums\BillingPeriod;
use App\Enums\PlanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\PlatformPlanUpsertRequest;
use App\Models\Feature;
use App\Models\SubscriptionPlan;
use App\Platform\PlatformAdminGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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

    public function create(Request $request): Response
    {
        PlatformAdminGate::assert($request->user());

        return Inertia::render('Platform/Plans/Form', [
            'plan' => null,
            'features' => $this->featureOptions(),
            'billing_periods' => $this->billingPeriods(),
            'status' => session('status'),
        ]);
    }

    public function store(PlatformPlanUpsertRequest $request): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());

        $plan = $this->plans->create($request->user(), $request->planInput());

        return redirect()
            ->route('platform.plans.index')
            ->with('status', 'Plan created.');
    }

    public function edit(Request $request, SubscriptionPlan $plan): Response
    {
        PlatformAdminGate::assert($request->user());

        if ($plan->status === PlanStatus::Archived) {
            throw ValidationException::withMessages([
                'status' => 'Archived plans cannot be edited.',
            ]);
        }

        return Inertia::render('Platform/Plans/Form', [
            'plan' => $plan->toPayload(),
            'features' => $this->featureOptions(),
            'billing_periods' => $this->billingPeriods(),
            'status' => session('status'),
        ]);
    }

    public function update(PlatformPlanUpsertRequest $request, SubscriptionPlan $plan): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());

        $this->plans->update($request->user(), $plan, $request->planInput());

        return redirect()
            ->route('platform.plans.index')
            ->with('status', 'Plan updated.');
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

    /**
     * @return list<array{key: string, name: string}>
     */
    private function featureOptions(): array
    {
        return Feature::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['key', 'name'])
            ->map(fn (Feature $feature) => [
                'key' => $feature->key,
                'name' => $feature->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private function billingPeriods(): array
    {
        return array_map(
            static fn (BillingPeriod $period) => $period->value,
            BillingPeriod::cases(),
        );
    }
}
