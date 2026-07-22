<?php

namespace App\Http\Controllers;

use App\Catalog\ProductCatalogService;
use App\Catalog\ProductImageService;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StoreProductController extends Controller
{
    public function __construct(
        private readonly ProductCatalogService $catalog,
        private readonly ProductImageService $images,
    ) {}

    public function index(Request $request): Response
    {
        $store = $this->catalog->resolveCurrentStore($request->user());
        $this->authorize('viewAny', [Product::class, $store]);

        $products = $this->catalog->listForActor($request->user())
            ->map(fn (Product $p) => $p->toPayload())
            ->values();

        return Inertia::render('Products/Index', [
            'products' => $products,
            'canCreate' => $request->user()->can('create', [Product::class, $store]),
        ]);
    }

    public function create(Request $request): Response
    {
        $store = $this->catalog->resolveCurrentStore($request->user());
        $this->authorize('create', [Product::class, $store]);

        return Inertia::render('Products/Create', [
            'categories' => $this->catalog->categoriesForActor($request->user())->map->toPayload()->values(),
            'priceDisplayUnit' => $store->price_display_unit === 'rial' ? 'rial' : 'toman',
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $user = $request->user();

        $product = DB::transaction(function () use ($request, $user) {
            $product = $this->catalog->create($user, $request->productInput());

            if ($request->hasGalleryInput()) {
                $this->images->syncFromForm(
                    $user,
                    $product,
                    $request->newImages(),
                    $request->removeImageIds(),
                    $request->imageOrder(),
                    $request->primaryImageKey(),
                );
            }

            return $product->fresh(['category', 'images']);
        });

        return redirect()
            ->route('store.products.show', $product)
            ->with('status', 'Product created.');
    }

    public function show(Request $request, Product $product): Response
    {
        $resolved = $this->catalog->findForActor($request->user(), $product->id);
        $this->authorize('view', $resolved);

        return Inertia::render('Products/Show', [
            'product' => $resolved->toPayload(),
            'canUpdate' => $request->user()->can('update', $resolved),
            'canPublish' => $request->user()->can('publish', $resolved),
            'canHide' => $request->user()->can('hide', $resolved),
            'canArchive' => $request->user()->can('archive', $resolved),
            'status' => session('status'),
        ]);
    }

    public function edit(Request $request, Product $product): Response
    {
        $store = $this->catalog->resolveCurrentStore($request->user());
        $resolved = $this->catalog->findForActor($request->user(), $product->id);
        $this->authorize('update', $resolved);

        return Inertia::render('Products/Edit', [
            'product' => $resolved->toPayload(),
            'categories' => $this->catalog->categoriesForActor($request->user())->map->toPayload()->values(),
            'priceDisplayUnit' => $store->price_display_unit === 'rial' ? 'rial' : 'toman',
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        $resolved = $this->catalog->findForActor($user, $product->id);

        $updated = DB::transaction(function () use ($request, $user, $resolved) {
            $updated = $this->catalog->update($user, $resolved, $request->productInput());

            if ($request->hasGalleryInput()) {
                $this->images->syncFromForm(
                    $user,
                    $updated,
                    $request->newImages(),
                    $request->removeImageIds(),
                    $request->imageOrder(),
                    $request->primaryImageKey(),
                );
            }

            return $updated->fresh(['category', 'images']);
        });

        return redirect()
            ->route('store.products.show', $updated)
            ->with('status', 'Product updated.');
    }

    public function publish(Request $request, Product $product): RedirectResponse
    {
        $resolved = $this->catalog->findForActor($request->user(), $product->id);
        $this->catalog->publish($request->user(), $resolved);

        return redirect()
            ->route('store.products.show', $resolved)
            ->with('status', 'Product published.');
    }

    public function hide(Request $request, Product $product): RedirectResponse
    {
        $resolved = $this->catalog->findForActor($request->user(), $product->id);
        $this->catalog->hide($request->user(), $resolved);

        return redirect()
            ->route('store.products.show', $resolved)
            ->with('status', 'Product hidden.');
    }

    public function archive(Request $request, Product $product): RedirectResponse
    {
        $resolved = $this->catalog->findForActor($request->user(), $product->id);
        $this->catalog->archive($request->user(), $resolved);

        return redirect()
            ->route('store.products.show', $resolved)
            ->with('status', 'Product archived.');
    }
}
