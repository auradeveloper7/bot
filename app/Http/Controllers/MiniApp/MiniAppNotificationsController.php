<?php

namespace App\Http\Controllers\MiniApp;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Notifications\NotificationCenterService;
use App\Storefront\StorefrontContextService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MiniAppNotificationsController extends Controller
{
    public function __construct(
        private readonly StorefrontContextService $context,
        private readonly NotificationCenterService $notifications,
    ) {}

    public function index(Request $request, Store $store): Response
    {
        $ctx = $this->context->requireContext($request, $store);
        $rows = $this->notifications->listForUser($ctx['customer'], storeId: $store->id);

        return Inertia::render('MiniApp/Notifications', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'notifications' => $rows
                ->map(fn ($n) => $this->notifications->toPayload($n))
                ->values()
                ->all(),
            'unread_count' => $this->notifications->unreadCount($ctx['customer'], storeId: $store->id),
            'status' => session('status'),
        ]);
    }

    public function markRead(Request $request, Store $store, string $notification): RedirectResponse
    {
        $ctx = $this->context->requireContext($request, $store);

        try {
            $this->notifications->markRead($ctx['customer'], $notification, storeId: $store->id);
        } catch (AuthorizationException) {
            abort(404);
        }

        return redirect()
            ->route('miniapp.notifications.index', $store)
            ->with('status', 'Notification marked as read.');
    }

    public function markAllRead(Request $request, Store $store): RedirectResponse
    {
        $ctx = $this->context->requireContext($request, $store);
        $this->notifications->markAllRead($ctx['customer'], storeId: $store->id);

        return redirect()
            ->route('miniapp.notifications.index', $store)
            ->with('status', 'All notifications marked as read.');
    }
}
