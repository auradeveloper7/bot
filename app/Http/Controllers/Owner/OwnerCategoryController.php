<?php

namespace App\Http\Controllers\Owner;

use App\Catalog\ProductCatalogService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\OwnerCategoryUpsertRequest;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OwnerCategoryController extends Controller
{
    public function __construct(
        private readonly ProductCatalogService $catalog,
        private readonly CurrentStoreResolver $stores,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $store = $this->catalog->resolveCurrentStore($user);
        $this->authorize('manageCategories', [Product::class, $store]);

        $categories = $this->catalog->categoriesForActor($user)
            ->loadCount([
                'products' => fn ($query) => $query->where('store_id', $store->id),
            ])
            ->map(function (ProductCategory $category) {
                $payload = $category->toPayload();
                $payload['product_count'] = (int) $category->products_count;

                return $payload;
            })
            ->values();

        return Inertia::render('Owner/Categories/Index', [
            ...$this->shellProps($request),
            'categories' => $categories,
            'canManage' => true,
            'status' => session('status'),
        ]);
    }

    public function store(OwnerCategoryUpsertRequest $request): RedirectResponse
    {
        $user = $request->user();
        $store = $this->catalog->resolveCurrentStore($user);
        $this->authorize('manageCategories', [Product::class, $store]);

        $this->catalog->createCategory($user, $request->categoryInput());

        return redirect()
            ->route('owner.categories.index')
            ->with('status', 'category_created');
    }

    public function update(OwnerCategoryUpsertRequest $request, ProductCategory $category): RedirectResponse
    {
        $user = $request->user();
        $store = $this->catalog->resolveCurrentStore($user);
        $this->authorize('manageCategories', [Product::class, $store]);

        $this->catalog->updateCategory($user, $category, $request->categoryInput());

        return redirect()
            ->route('owner.categories.index')
            ->with('status', 'category_updated');
    }

    public function destroy(Request $request, ProductCategory $category): RedirectResponse
    {
        $user = $request->user();
        $store = $this->catalog->resolveCurrentStore($user);
        $this->authorize('manageCategories', [Product::class, $store]);

        $this->catalog->deleteCategory($user, $category);

        return redirect()
            ->route('owner.categories.index')
            ->with('status', 'category_deleted');
    }

    /**
     * @return array{store: array{name: string, slug: string}, owner: array{name: string, email: string}}
     */
    private function shellProps(Request $request): array
    {
        $user = $request->user();
        $store = $user !== null ? $this->stores->resolve($user) : null;

        return [
            'store' => [
                'name' => $store?->name ?? 'فروشگاه دمو آورا',
                'slug' => $store?->slug ?? 'demo-store',
            ],
            'owner' => [
                'name' => $user?->name ?? 'مالک فروشگاه',
                'email' => $user?->email ?? 'owner@demo.test',
            ],
        ];
    }
}
