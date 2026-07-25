<?php

namespace App\Http\Controllers\Owner;

use App\Catalog\ProductVariantService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\OwnerProductOptionUpsertRequest;
use App\Http\Requests\Owner\OwnerProductOptionValueUpsertRequest;
use App\Http\Requests\Owner\OwnerProductVariantSyncOptionsRequest;
use App\Http\Requests\Owner\OwnerProductVariantUpsertRequest;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OwnerProductVariantController extends Controller
{
    public function __construct(
        private readonly ProductVariantService $variants,
    ) {}

    public function show(Request $request, Product $product): JsonResponse
    {
        $configuration = $this->variants->configurationFor($request->user(), $product);

        return response()->json([
            'configuration' => $configuration,
        ]);
    }

    public function storeOption(OwnerProductOptionUpsertRequest $request, Product $product): RedirectResponse
    {
        $this->variants->createOption($request->user(), $product, $request->optionInput());

        return redirect()
            ->route('owner.products.edit', $product)
            ->with('status', 'product_option_created');
    }

    public function updateOption(
        OwnerProductOptionUpsertRequest $request,
        Product $product,
        ProductOption $option,
    ): RedirectResponse {
        $this->variants->updateOption($request->user(), $product, $option, $request->optionInput());

        return redirect()
            ->route('owner.products.edit', $product)
            ->with('status', 'product_option_updated');
    }

    public function destroyOption(Request $request, Product $product, ProductOption $option): RedirectResponse
    {
        $this->variants->deleteOption($request->user(), $product, $option);

        return redirect()
            ->route('owner.products.edit', $product)
            ->with('status', 'product_option_deleted');
    }

    public function storeOptionValue(
        OwnerProductOptionValueUpsertRequest $request,
        Product $product,
        ProductOption $option,
    ): RedirectResponse {
        $this->variants->createOptionValue($request->user(), $product, $option, $request->valueInput());

        return redirect()
            ->route('owner.products.edit', $product)
            ->with('status', 'product_option_value_created');
    }

    public function updateOptionValue(
        OwnerProductOptionValueUpsertRequest $request,
        Product $product,
        ProductOption $option,
        ProductOptionValue $value,
    ): RedirectResponse {
        $this->variants->updateOptionValue($request->user(), $product, $option, $value, $request->valueInput());

        return redirect()
            ->route('owner.products.edit', $product)
            ->with('status', 'product_option_value_updated');
    }

    public function destroyOptionValue(
        Request $request,
        Product $product,
        ProductOption $option,
        ProductOptionValue $value,
    ): RedirectResponse {
        $this->variants->deleteOptionValue($request->user(), $product, $option, $value);

        return redirect()
            ->route('owner.products.edit', $product)
            ->with('status', 'product_option_value_deleted');
    }

    public function storeVariant(OwnerProductVariantUpsertRequest $request, Product $product): RedirectResponse
    {
        $this->variants->createVariant($request->user(), $product, $request->variantInput());

        return redirect()
            ->route('owner.products.edit', $product)
            ->with('status', 'product_variant_created');
    }

    public function updateVariant(
        OwnerProductVariantUpsertRequest $request,
        Product $product,
        ProductVariant $variant,
    ): RedirectResponse {
        $this->variants->updateVariant($request->user(), $product, $variant, $request->variantInput());

        return redirect()
            ->route('owner.products.edit', $product)
            ->with('status', 'product_variant_updated');
    }

    public function destroyVariant(Request $request, Product $product, ProductVariant $variant): RedirectResponse
    {
        $this->variants->deleteVariant($request->user(), $product, $variant);

        return redirect()
            ->route('owner.products.edit', $product)
            ->with('status', 'product_variant_deleted');
    }

    public function syncVariantOptions(
        OwnerProductVariantSyncOptionsRequest $request,
        Product $product,
        ProductVariant $variant,
    ): RedirectResponse {
        $this->variants->syncVariantOptionValues(
            $request->user(),
            $product,
            $variant,
            $request->optionValueIds(),
        );

        return redirect()
            ->route('owner.products.edit', $product)
            ->with('status', 'product_variant_options_synced');
    }
}
