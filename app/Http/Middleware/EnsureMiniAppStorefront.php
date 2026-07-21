<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Storefront\StorefrontContextService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires an authenticated Mini App customer session bound to the route store.
 */
final class EnsureMiniAppStorefront
{
    public function __construct(
        private readonly StorefrontContextService $context,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $store = $request->route('store');
        if (! $store instanceof Store) {
            abort(404);
        }

        try {
            $this->context->requireContext($request, $store);
        } catch (\Illuminate\Auth\Access\AuthorizationException) {
            return redirect()->route('miniapp.boot', $store);
        }

        return $next($request);
    }
}
