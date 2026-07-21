<?php

namespace App\Http\Controllers;

use App\Catalog\ProductCatalogService;
use App\Catalog\ProductImageService;
use App\Http\Requests\ReorderProductImagesRequest;
use App\Http\Requests\StoreProductImagesRequest;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoreProductImageController extends Controller
{
    public function __construct(
        private readonly ProductCatalogService $catalog,
        private readonly ProductImageService $images,
    ) {}

    public function index(Request $request, Product $product): Response
    {
        $resolved = $this->catalog->findForActor($request->user(), $product->id);
        $this->authorize('view', $resolved);

        $list = $this->images->listForActor($request->user(), $resolved);

        return Inertia::render('Products/Images', [
            'product' => [
                'id' => $resolved->id,
                'name' => $resolved->name,
            ],
            'images' => $list->map->toSafePayload()->values(),
            'canManage' => $request->user()->can('manageImages', $resolved),
            'status' => session('status'),
        ]);
    }

    public function store(StoreProductImagesRequest $request, Product $product): RedirectResponse
    {
        $resolved = $this->catalog->findForActor($request->user(), $product->id);
        $this->authorize('manageImages', $resolved);

        $this->images->uploadMany($request->user(), $resolved, $request->images());

        return redirect()
            ->route('store.products.images.index', $resolved)
            ->with('status', 'Images uploaded.');
    }

    public function setPrimary(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        $resolved = $this->catalog->findForActor($request->user(), $product->id);
        $this->authorize('manageImages', $resolved);

        $this->images->setPrimary($request->user(), $resolved, $image);

        return redirect()
            ->route('store.products.images.index', $resolved)
            ->with('status', 'Primary image updated.');
    }

    public function reorder(ReorderProductImagesRequest $request, Product $product): RedirectResponse
    {
        $resolved = $this->catalog->findForActor($request->user(), $product->id);
        $this->authorize('manageImages', $resolved);

        $this->images->reorder($request->user(), $resolved, $request->orderedIds());

        return redirect()
            ->route('store.products.images.index', $resolved)
            ->with('status', 'Image order updated.');
    }

    public function destroy(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        $resolved = $this->catalog->findForActor($request->user(), $product->id);
        $this->authorize('manageImages', $resolved);

        $this->images->delete($request->user(), $resolved, $image);

        return redirect()
            ->route('store.products.images.index', $resolved)
            ->with('status', 'Image deleted.');
    }
}
