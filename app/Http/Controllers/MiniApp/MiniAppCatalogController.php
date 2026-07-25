<?php

namespace App\Http\Controllers\MiniApp;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Storefront\StorefrontCatalogService;
use App\Storefront\StorefrontContextService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MiniAppCatalogController extends Controller
{
    public function __construct(
        private readonly StorefrontContextService $context,
        private readonly StorefrontCatalogService $catalog,
    ) {}

    public function __invoke(Request $request, Store $store): Response
    {
        $this->context->requireContext($request, $store);

        $browse = $this->catalog->browse($store, [
            'q' => $request->query('q'),
            'category' => $request->query('category'),
            'sort' => $request->query('sort'),
            'page' => $request->query('page'),
        ]);

        return Inertia::render('MiniApp/Catalog', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'products' => $browse['products'],
            'categories' => $browse['categories'],
            'filters' => $browse['filters'],
            'pagination' => $browse['pagination'],
        ]);
    }
}
