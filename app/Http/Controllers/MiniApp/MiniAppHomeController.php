<?php

namespace App\Http\Controllers\MiniApp;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Storefront\StorefrontCatalogService;
use App\Storefront\StorefrontContextService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MiniAppHomeController extends Controller
{
    public function __construct(
        private readonly StorefrontContextService $context,
        private readonly StorefrontCatalogService $catalog,
    ) {}

    public function __invoke(Request $request, Store $store): Response
    {
        $ctx = $this->context->requireContext($request, $store);
        $customer = $ctx['customer'];

        return Inertia::render('MiniApp/Home', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'featured' => $this->catalog->listPublished($store)->take(6)->values(),
            'categories' => $this->catalog->listCategories($store)->values(),
            'account' => [
                'name' => $customer->name,
                'mobile' => $customer->mobile,
                'photo_url' => null,
            ],
        ]);
    }
}
