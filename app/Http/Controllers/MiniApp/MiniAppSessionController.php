<?php

namespace App\Http\Controllers\MiniApp;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Storefront\StorefrontBootstrapService;
use App\Storefront\StorefrontContextService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class MiniAppSessionController extends Controller
{
    public function __construct(
        private readonly StorefrontBootstrapService $bootstrap,
        private readonly StorefrontContextService $context,
    ) {}

    public function boot(Request $request, Store $store): Response|RedirectResponse
    {
        try {
            $this->bootstrap->assertStoreEligible($store);
        } catch (RuntimeException) {
            abort(404);
        }

        if ($request->user() !== null) {
            try {
                $this->context->requireContext($request, $store);

                return redirect()->route('miniapp.home', $store);
            } catch (AuthorizationException) {
                // Fall through to boot UI.
            }
        }

        return Inertia::render('MiniApp/Boot', [
            'store' => [
                'name' => $store->name,
                'slug' => $store->slug,
            ],
            'sessionUrl' => route('miniapp.session', $store),
            'homeUrl' => route('miniapp.home', $store),
        ]);
    }

    public function open(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'init_data' => ['required', 'string', 'max:8192'],
        ]);

        try {
            $this->bootstrap->open($store, $validated['init_data']);
            $request->session()->forget(StorefrontBootstrapService::SESSION_LOCAL_PREVIEW_KEY);
        } catch (RuntimeException $e) {
            return redirect()
                ->route('miniapp.boot', $store)
                ->withErrors(['init_data' => 'Unable to open Mini App session.']);
        }

        return redirect()->route('miniapp.home', $store);
    }
}
