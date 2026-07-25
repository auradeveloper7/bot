<?php

namespace App\Http\Controllers\Platform;

use App\Billing\StoreSubscriptionService;
use App\Http\Controllers\Controller;
use App\Models\StoreSubscription;
use App\Platform\PlatformAdminGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlatformSubscriptionController extends Controller
{
    public function __construct(
        private readonly StoreSubscriptionService $subscriptions,
    ) {}

    public function index(Request $request): Response
    {
        PlatformAdminGate::assert($request->user());

        $items = StoreSubscription::query()
            ->with(['plan', 'store'])
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(function (StoreSubscription $row): array {
                $meta = is_array($row->meta) ? $row->meta : [];
                $source = $meta['activation_source'] ?? null;

                return array_merge($row->toPayload(), [
                    'store_name' => $row->store?->name,
                    'activation_source' => is_string($source) && $source !== '' ? $source : null,
                ]);
            })
            ->values();

        return Inertia::render('Platform/Subscriptions/Index', [
            'subscriptions' => $items,
            'status' => session('status'),
        ]);
    }

    public function activate(Request $request, StoreSubscription $subscription): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());

        $this->subscriptions->activate(
            $request->user(),
            $subscription,
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
        );

        return redirect()
            ->route('platform.subscriptions.index')
            ->with('status', 'Subscription activated.');
    }
}
