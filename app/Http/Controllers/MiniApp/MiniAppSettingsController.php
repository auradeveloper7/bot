<?php

namespace App\Http\Controllers\MiniApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\TelegramNotificationPreferenceUpdateRequest;
use App\Models\Store;
use App\Storefront\StorefrontContextService;
use App\Telegram\TelegramNotificationPreferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MiniAppSettingsController extends Controller
{
    public function __construct(
        private readonly StorefrontContextService $context,
        private readonly TelegramNotificationPreferenceService $preferences,
    ) {}

    public function show(Request $request, Store $store): Response
    {
        $ctx = $this->context->requireContext($request, $store);

        return Inertia::render('MiniApp/Settings', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'telegram_preferences' => $this->preferences->getFor($store, $ctx['customer']),
            'status' => session('status'),
        ]);
    }

    public function update(
        TelegramNotificationPreferenceUpdateRequest $request,
        Store $store,
    ): RedirectResponse {
        $ctx = $this->context->requireContext($request, $store);
        $this->preferences->updateFor($store, $ctx['customer'], $request->preferences());

        return redirect()
            ->route('miniapp.settings.show', $store)
            ->with('status', 'telegram_preferences_saved');
    }
}
