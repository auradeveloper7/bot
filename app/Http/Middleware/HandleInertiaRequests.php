<?php

namespace App\Http\Middleware;

use App\Commerce\CartService;
use App\Models\Store;
use App\Notifications\NotificationCenterService;
use App\Storefront\StorefrontBootstrapService;
use App\Storefront\StorefrontContextService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $unread = 0;
        if ($user !== null) {
            try {
                $unread = app(NotificationCenterService::class)->unreadCount($user);
            } catch (\Throwable) {
                $unread = 0;
            }
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
            ],
            'notifications' => [
                'unread_count' => $unread,
            ],
            'miniapp' => [
                'local_preview' => (bool) $request->session()->get(
                    StorefrontBootstrapService::SESSION_LOCAL_PREVIEW_KEY,
                    false,
                ),
                'cart_item_count' => $this->miniAppCartItemCount($request),
            ],
        ];
    }

    private function miniAppCartItemCount(Request $request): int
    {
        $store = $request->route('store');
        if (! $store instanceof Store || $request->user() === null) {
            return 0;
        }

        if ((int) $request->session()->get(StorefrontBootstrapService::SESSION_STORE_KEY) !== (int) $store->id) {
            return 0;
        }

        try {
            $ctx = app(StorefrontContextService::class)->requireContext($request, $store);
            $summary = app(CartService::class)->summary($ctx['customer'], $store);

            return (int) ($summary['item_count'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }
}
