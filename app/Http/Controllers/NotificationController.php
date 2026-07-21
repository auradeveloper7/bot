<?php

namespace App\Http\Controllers;

use App\Notifications\NotificationCenterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationCenterService $notifications,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $rows = $this->notifications->listForUser($user);

        return Inertia::render('Notifications/Index', [
            'notifications' => $rows
                ->map(fn ($n) => $this->notifications->toPayload($n))
                ->values()
                ->all(),
            'unread_count' => $this->notifications->unreadCount($user),
            'status' => session('status'),
        ]);
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        // Ownership enforced inside service via auth user's notification relation.
        $this->notifications->markRead($request->user(), $notification);

        return redirect()
            ->route('notifications.index')
            ->with('status', 'Notification marked as read.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->notifications->markAllRead($request->user());

        return redirect()
            ->route('notifications.index')
            ->with('status', 'All notifications marked as read.');
    }
}
