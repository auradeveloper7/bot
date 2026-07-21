<?php

namespace App\Http\Controllers\MiniApp;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Storefront\StorefrontCatalogService;
use App\Storefront\StorefrontContextService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MiniAppProductController extends Controller
{
    public function __construct(
        private readonly StorefrontContextService $context,
        private readonly StorefrontCatalogService $catalog,
    ) {}

    public function __invoke(Request $request, Store $store, string $product): Response
    {
        $this->context->requireContext($request, $store);

        try {
            $payload = $this->catalog->findPublished($store, $product);
        } catch (ValidationException) {
            abort(404);
        }

        return Inertia::render('MiniApp/Product', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'product' => $payload,
        ]);
    }
}
