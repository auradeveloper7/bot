<?php

namespace App\Http\Controllers\Owner;

use App\Catalog\ProductCatalogService;
use App\Catalog\ProductImageService;
use App\Catalog\ProductVariantService;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\OwnerProductPriceRequest;
use App\Http\Requests\Owner\OwnerProductStockRequest;
use App\Http\Requests\Owner\OwnerProductUpsertRequest;
use App\Models\Product;
use App\Models\User;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OwnerProductController extends Controller
{
    public function __construct(
        private readonly ProductCatalogService $catalog,
        private readonly ProductImageService $images,
        private readonly ProductVariantService $variants,
        private readonly CurrentStoreResolver $stores,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $store = $this->catalog->resolveCurrentStore($user);
        $this->authorize('viewAny', [Product::class, $store]);

        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'status' => $request->string('status')->trim()->toString(),
            'category_id' => $request->input('category_id'),
            'sort' => $request->string('sort')->trim()->toString() ?: 'newest',
            'per_page' => (int) $request->input('per_page', 15),
        ];

        $paginator = $this->catalog->paginateForActor($user, $filters);

        $products = collect($paginator->items())
            ->map(fn (Product $product) => $this->listPayload($user, $product))
            ->values();

        return Inertia::render('Owner/Products/Index', [
            ...$this->shellProps($request),
            'products' => $products,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'filters' => [
                'search' => $filters['search'],
                'status' => $filters['status'],
                'category_id' => $filters['category_id'] === null || $filters['category_id'] === ''
                    ? ''
                    : (string) $filters['category_id'],
                'sort' => $filters['sort'],
            ],
            'categories' => $this->catalog->categoriesForActor($user)->map->toPayload()->values(),
            'statusOptions' => array_map(
                fn (ProductStatus $status) => $status->value,
                ProductStatus::cases(),
            ),
            'canCreate' => $user->can('create', [Product::class, $store]),
            'canManageCategories' => $user->can('manageCategories', [Product::class, $store]),
            'status' => session('status'),
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        $store = $this->catalog->resolveCurrentStore($user);
        $this->authorize('create', [Product::class, $store]);

        return Inertia::render('Owner/Products/Form', [
            ...$this->shellProps($request),
            'mode' => 'create',
            'product' => null,
            'categories' => $this->catalog->categoriesForActor($user)->map->toPayload()->values(),
            'currency' => $store->default_currency ?: 'IRR',
            'priceDisplayUnit' => $store->price_display_unit === 'rial' ? 'rial' : 'toman',
            'canEdit' => true,
            'variantConfiguration' => null,
            'status' => session('status'),
        ]);
    }

    public function store(OwnerProductUpsertRequest $request): RedirectResponse
    {
        $user = $request->user();
        $product = null;

        DB::transaction(function () use ($request, $user, &$product): void {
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
        });

        if ($product !== null && $product->isVariable()) {
            return redirect()
                ->route('owner.products.edit', $product)
                ->with('status', 'product_created');
        }

        return redirect()
            ->route('owner.products.index')
            ->with('status', 'product_created');
    }

    public function edit(Request $request, Product $product): Response
    {
        $user = $request->user();
        $store = $this->catalog->resolveCurrentStore($user);
        $resolved = $this->catalog->findForActor($user, $product->id);
        $this->authorize('view', $resolved);

        $canUpdate = $user->can('update', $resolved) && ! $resolved->isArchived();

        $variantConfiguration = null;
        if ($resolved->isVariable()) {
            $variantConfiguration = $this->variants->configurationFor($user, $resolved);
        }

        return Inertia::render('Owner/Products/Form', [
            ...$this->shellProps($request),
            'mode' => 'edit',
            'product' => $resolved->toPayload(),
            'categories' => $this->catalog->categoriesForActor($user)->map->toPayload()->values(),
            'currency' => $resolved->currency ?: ($store->default_currency ?: 'IRR'),
            'priceDisplayUnit' => $store->price_display_unit === 'rial' ? 'rial' : 'toman',
            'canEdit' => $canUpdate,
            'variantConfiguration' => $variantConfiguration,
            'status' => session('status'),
        ]);
    }

    public function update(OwnerProductUpsertRequest $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        $resolved = $this->catalog->findForActor($user, $product->id);

        DB::transaction(function () use ($request, $user, $resolved): void {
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
        });

        $fresh = $resolved->fresh() ?? $resolved;

        return redirect()
            ->route('owner.products.edit', $fresh)
            ->with('status', 'product_updated');
    }

    public function updatePrice(OwnerProductPriceRequest $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        $resolved = $this->catalog->findForActor($user, $product->id);
        $this->catalog->update($user, $resolved, $request->productInput());

        return redirect()
            ->route('owner.products.index', $this->preservedListQuery($request))
            ->with('status', 'price_updated');
    }

    public function updateStock(OwnerProductStockRequest $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        $resolved = $this->catalog->findForActor($user, $product->id);
        $this->catalog->update($user, $resolved, $request->productInput());

        return redirect()
            ->route('owner.products.index', $this->preservedListQuery($request))
            ->with('status', 'stock_updated');
    }

    public function publish(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        $resolved = $this->catalog->findForActor($user, $product->id);
        $this->catalog->publish($user, $resolved);

        return redirect()
            ->route('owner.products.index', $this->preservedListQuery($request))
            ->with('status', 'product_published');
    }

    public function hide(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        $resolved = $this->catalog->findForActor($user, $product->id);
        $this->catalog->hide($user, $resolved);

        return redirect()
            ->route('owner.products.index', $this->preservedListQuery($request))
            ->with('status', 'product_hidden');
    }

    public function archive(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        $resolved = $this->catalog->findForActor($user, $product->id);
        $this->catalog->archive($user, $resolved);

        return redirect()
            ->route('owner.products.index', $this->preservedListQuery($request))
            ->with('status', 'product_archived');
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

    /**
     * @return array<string, mixed>
     */
    private function listPayload(User $user, Product $product): array
    {
        $payload = $product->toPayload();

        return [
            'id' => $payload['id'],
            'name' => $payload['name'],
            'slug' => $payload['slug'],
            'sku' => $payload['sku'],
            'status' => $payload['status'],
            'is_active' => $payload['status'] === ProductStatus::Published->value,
            'is_archived' => $payload['status'] === ProductStatus::Archived->value,
            'category_name' => $payload['category']['name'] ?? null,
            'base_price' => $payload['base_price'],
            'compare_at_price' => $payload['compare_at_price'],
            'currency' => $payload['currency'],
            'stock_mode' => $payload['stock_mode'],
            'stock_quantity' => $payload['stock_quantity'],
            'primary_image_url' => $payload['primary_image_url'],
            'can_update' => $user->can('update', $product) && ! $product->isArchived(),
            'can_publish' => $user->can('publish', $product) && ! $product->isArchived(),
            'can_hide' => $user->can('hide', $product) && ! $product->isArchived(),
            'can_toggle' => ($user->can('publish', $product) || $user->can('hide', $product))
                && ! $product->isArchived(),
            'can_archive' => $user->can('archive', $product) && ! $product->isArchived(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function preservedListQuery(Request $request): array
    {
        return array_filter([
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
            'category_id' => $request->string('category_id')->toString(),
            'sort' => $request->string('sort')->toString(),
            'page' => $request->string('page')->toString(),
        ], fn (string $value) => $value !== '');
    }
}
