import MiniAppStorefrontLayout, {
    NAV_BOTTOM,
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import MiniAppStatusBadge from '@/Components/MiniApp/MiniAppStatusBadge';
import MiniAppSurface from '@/Components/MiniApp/MiniAppSurface';
import { ProductDiscountDetails } from '@/Components/ProductDiscount';
import ProductGallery from '@/Components/ProductGallery';
import { useI18n } from '@/i18n';
import {
    extractProductFeatures,
    isMiniAppFeaturedProduct,
    productDescriptionBody,
    resolveMiniAppProductImage,
} from '@/lib/miniappProductImage';
import { calcProductDiscount } from '@/lib/productMoney';
import {
    emptySelections,
    findMatchingVariant,
    isValuePossible,
    pruneImpossibleSelections,
    selectionComplete,
    SelectionMap,
    StorefrontOption,
    StorefrontVariant,
} from '@/lib/miniappVariantSelection';
import { telegramHapticImpact } from '@/lib/telegramWebApp';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent, useEffect, useState } from 'react';

type ProductImage = {
    id: number;
    url: string;
    is_primary?: boolean;
};

type Product = {
    product_id: number;
    slug: string;
    name: string;
    description: string | null;
    short_description: string | null;
    base_price: number;
    compare_at_price?: number | null;
    price_is_from?: boolean;
    currency: string;
    product_type: string;
    product_structure?: string;
    in_stock: boolean;
    max_quantity: number;
    sku?: string | null;
    images?: ProductImage[];
    category?: { id?: number; name: string; slug: string } | null;
    options?: StorefrontOption[];
    variants?: StorefrontVariant[];
};

export default function Product({
    store,
    appearance,
    product,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    product: Product;
}) {
    const { enumLabel, errorMessage, formatCurrency, t } = useI18n();
    const isVariable = product.product_structure === 'variable';
    const options = product.options ?? [];
    const variants = product.variants ?? [];

    const [selections, setSelections] = useState<SelectionMap>(() =>
        emptySelections(options),
    );

    useEffect(() => {
        setSelections(emptySelections(options));
    }, [product.product_id]);

    const matchedVariant = isVariable
        ? findMatchingVariant(variants, options, selections)
        : null;

    const displayPrice = matchedVariant?.price ?? product.base_price;
    const displayCompare = matchedVariant
        ? matchedVariant.compare_at_price
        : product.compare_at_price;
    const discount = calcProductDiscount(displayPrice, displayCompare);
    const inStock = matchedVariant
        ? matchedVariant.in_stock
        : !isVariable && product.in_stock;
    const maxQty = matchedVariant
        ? Math.max(0, matchedVariant.max_quantity ?? 0)
        : Math.max(0, product.max_quantity ?? 99);
    const displaySku = matchedVariant?.sku ?? (!isVariable ? product.sku : null);

    const form = useForm({
        product_id: product.product_id,
        variant_id: matchedVariant?.id ?? ('' as number | ''),
        quantity: 1,
    });

    useEffect(() => {
        form.setData('variant_id', matchedVariant?.id ?? '');
        if (maxQty > 0 && form.data.quantity > maxQty) {
            form.setData('quantity', maxQty);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps -- sync selection-derived cart fields only
    }, [matchedVariant?.id, maxQty]);

    const features = extractProductFeatures(product.description);
    const descriptionBody = productDescriptionBody(product.description);
    const featured = isMiniAppFeaturedProduct(product.slug);
    const accent = appearance.theme.primary_color;

    const selectionIncomplete =
        isVariable && !selectionComplete(options, selections);
    const combinationInvalid =
        isVariable && !selectionIncomplete && matchedVariant === null;
    const canAdd =
        !selectionIncomplete &&
        !combinationInvalid &&
        Boolean(matchedVariant || !isVariable) &&
        inStock &&
        maxQty >= 1;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (!canAdd || form.processing) {
            return;
        }
        if (isVariable && !matchedVariant) {
            return;
        }
        form.transform((data) => ({
            product_id: data.product_id,
            quantity: data.quantity,
            ...(isVariable && matchedVariant
                ? { variant_id: matchedVariant.id }
                : {}),
        }));
        form.post(route('miniapp.cart.items.store', store.slug), {
            onSuccess: () => telegramHapticImpact('light'),
        });
    };

    const adjustQty = (delta: number) => {
        const next = Math.min(maxQty || 1, Math.max(1, form.data.quantity + delta));
        form.setData('quantity', next);
    };

    const selectValue = (optionId: number, valueId: number | '') => {
        const next = pruneImpossibleSelections(
            variants,
            options,
            {
                ...selections,
                [optionId]: valueId,
            },
            optionId,
        );
        setSelections(next);
    };

    const galleryImages =
        product.images && product.images.length > 0
            ? product.images
            : [
                  {
                      id: 0,
                      url: resolveMiniAppProductImage(null, product.slug),
                      is_primary: true,
                  },
              ];

    let availabilityLabel = t('miniapp.outOfStock');
    let availabilityVariant: 'success' | 'warning' | 'neutral' = 'warning';
    if (selectionIncomplete) {
        availabilityLabel = t('miniapp.selectOptions');
        availabilityVariant = 'neutral';
    } else if (combinationInvalid) {
        availabilityLabel = t('miniapp.combinationUnavailable');
        availabilityVariant = 'warning';
    } else if (!inStock) {
        availabilityLabel = t('miniapp.outOfStock');
        availabilityVariant = 'warning';
    } else {
        availabilityLabel = t('miniapp.inStock');
        availabilityVariant = 'success';
    }

    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={product.name} />

            <form onSubmit={submit} className="pb-28">
                <ProductGallery
                    images={galleryImages}
                    alt={product.name}
                    discountPercent={discount?.percent}
                    accentColor={accent}
                />

                <div className="mt-4 space-y-3">
                    <div className="flex flex-wrap items-center gap-2">
                        {product.category?.name && (
                            <MiniAppStatusBadge variant="neutral">
                                {product.category.name}
                            </MiniAppStatusBadge>
                        )}
                        <MiniAppStatusBadge variant="neutral">
                            {enumLabel(product.product_type)}
                        </MiniAppStatusBadge>
                        {featured && (
                            <MiniAppStatusBadge variant="primary">
                                {t('miniapp.featuredBadge')}
                            </MiniAppStatusBadge>
                        )}
                        <MiniAppStatusBadge variant={availabilityVariant}>
                            {availabilityLabel}
                        </MiniAppStatusBadge>
                    </div>

                    <h1 className="text-[1.4rem] font-bold leading-tight tracking-tight text-public-fg">
                        {product.name}
                    </h1>

                    {displaySku && (
                        <p className="text-[11px] text-public-muted/80" dir="ltr">
                            SKU: {displaySku}
                        </p>
                    )}

                    {product.short_description && (
                        <p className="text-[14px] leading-relaxed text-public-muted">
                            {product.short_description}
                        </p>
                    )}

                    {appearance.product_grid.show_price && (
                        <div className="rounded-2xl border border-public-border bg-public-elevated p-3.5 shadow-public-sm">
                            <p
                                className="text-[1.5rem] font-bold tabular-nums tracking-tight"
                                style={{ color: accent }}
                            >
                                {isVariable && !matchedVariant
                                    ? `${t('miniapp.priceFrom')} ${formatCurrency(
                                          product.base_price,
                                          product.currency,
                                      )}`
                                    : formatCurrency(
                                          displayPrice,
                                          product.currency,
                                      )}
                            </p>
                            {matchedVariant && (
                                <ProductDiscountDetails
                                    basePrice={displayPrice}
                                    compareAtPrice={displayCompare}
                                    currency={product.currency}
                                />
                            )}
                            {!isVariable && (
                                <ProductDiscountDetails
                                    basePrice={product.base_price}
                                    compareAtPrice={product.compare_at_price}
                                    currency={product.currency}
                                />
                            )}
                        </div>
                    )}
                </div>

                {isVariable && (
                    <MiniAppSurface className="mt-4 space-y-4">
                        <h2 className="text-sm font-bold text-public-fg">
                            {t('miniapp.chooseOptions')}
                        </h2>
                        {options.map((option) => (
                            <div key={option.id}>
                                <label
                                    className="public-label"
                                    htmlFor={`option-${option.id}`}
                                >
                                    {option.name}
                                </label>
                                <select
                                    id={`option-${option.id}`}
                                    className="public-input mt-1.5"
                                    value={selections[option.id] ?? ''}
                                    onChange={(e) =>
                                        selectValue(
                                            option.id,
                                            e.target.value === ''
                                                ? ''
                                                : Number(e.target.value),
                                        )
                                    }
                                >
                                    <option value="">
                                        {t('miniapp.selectOptionValue')}
                                    </option>
                                    {[...option.values]
                                        .sort(
                                            (a, b) =>
                                                a.sort_order - b.sort_order ||
                                                a.id - b.id,
                                        )
                                        .map((value) => {
                                            const possible = isValuePossible(
                                                variants,
                                                options,
                                                selections,
                                                option.id,
                                                value.id,
                                            );
                                            return (
                                                <option
                                                    key={value.id}
                                                    value={value.id}
                                                    disabled={!possible}
                                                >
                                                    {value.value}
                                                    {!possible
                                                        ? ` (${t('miniapp.combinationUnavailable')})`
                                                        : ''}
                                                </option>
                                            );
                                        })}
                                </select>
                            </div>
                        ))}
                        {selectionIncomplete && (
                            <p className="text-xs text-public-muted">
                                {t('miniapp.selectOptionsHint')}
                            </p>
                        )}
                        {combinationInvalid && (
                            <p className="text-sm text-public-danger" role="alert">
                                {t('miniapp.combinationUnavailable')}
                            </p>
                        )}
                    </MiniAppSurface>
                )}

                {descriptionBody && (
                    <MiniAppSurface className="mt-4">
                        <h2 className="text-sm font-bold text-public-fg">
                            {t('common.description')}
                        </h2>
                        <p className="mt-2 whitespace-pre-wrap text-sm leading-relaxed text-public-muted">
                            {descriptionBody}
                        </p>
                    </MiniAppSurface>
                )}

                {features.length > 0 && (
                    <MiniAppSurface className="mt-3">
                        <h2 className="text-sm font-bold text-public-fg">
                            {t('miniapp.productFeatures')}
                        </h2>
                        <ul className="mt-2 space-y-2">
                            {features.map((feature) => (
                                <li
                                    key={feature}
                                    className="flex items-start gap-2 text-sm text-public-muted"
                                >
                                    <span
                                        className="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full"
                                        style={{ backgroundColor: accent }}
                                        aria-hidden
                                    />
                                    <span>{feature}</span>
                                </li>
                            ))}
                        </ul>
                    </MiniAppSurface>
                )}

                <MiniAppSurface className="mt-3">
                    <label className="public-label" htmlFor="product-qty">
                        {t('common.quantity')}
                    </label>
                    <div className="mt-2 flex items-center gap-3">
                        <button
                            type="button"
                            className="flex h-11 w-11 items-center justify-center rounded-xl border border-public-border bg-public-bg text-lg font-semibold transition hover:bg-public-overlay disabled:opacity-40"
                            onClick={() => adjustQty(-1)}
                            disabled={
                                form.data.quantity <= 1 || !canAdd
                            }
                            aria-label="-"
                        >
                            −
                        </button>
                        <input
                            id="product-qty"
                            type="number"
                            min={1}
                            max={maxQty || 1}
                            className="public-input max-w-20 text-center"
                            value={form.data.quantity}
                            onChange={(e) => {
                                const raw = Number(e.target.value);
                                const capped = Math.min(
                                    maxQty || 1,
                                    Math.max(1, Number.isFinite(raw) ? raw : 1),
                                );
                                form.setData('quantity', capped);
                            }}
                            disabled={!canAdd}
                        />
                        <button
                            type="button"
                            className="flex h-11 w-11 items-center justify-center rounded-xl border border-public-border bg-public-bg text-lg font-semibold transition hover:bg-public-overlay disabled:opacity-40"
                            onClick={() => adjustQty(1)}
                            disabled={
                                form.data.quantity >= maxQty || !canAdd
                            }
                            aria-label="+"
                        >
                            +
                        </button>
                    </div>
                </MiniAppSurface>

                {form.errors.product_id && (
                    <p className="mt-3 text-sm text-public-danger" role="alert">
                        {errorMessage(form.errors.product_id)}
                    </p>
                )}
                {form.errors.variant_id && (
                    <p className="mt-3 text-sm text-public-danger" role="alert">
                        {errorMessage(form.errors.variant_id)}
                    </p>
                )}
                {form.errors.quantity && (
                    <p className="mt-3 text-sm text-public-danger" role="alert">
                        {errorMessage(form.errors.quantity)}
                    </p>
                )}

                <div
                    className="fixed inset-x-0 z-20 mx-auto max-w-md border-t border-public-border bg-public-elevated/95 px-3.5 py-3 shadow-[0_-8px_24px_-18px_rgba(15,23,42,0.35)] backdrop-blur-sm sm:max-w-lg sm:px-4"
                    style={{ bottom: NAV_BOTTOM }}
                >
                    <div className="mb-2 flex items-center justify-between gap-3 text-sm">
                        <span className="text-public-muted">{t('common.total')}</span>
                        <span
                            className="font-bold tabular-nums"
                            style={{ color: accent }}
                        >
                            {formatCurrency(
                                displayPrice * Math.max(1, form.data.quantity || 1),
                                product.currency,
                            )}
                        </span>
                    </div>
                    <button
                        type="submit"
                        disabled={!canAdd || form.processing}
                        className="flex min-h-12 w-full items-center justify-center rounded-xl px-4 text-sm font-bold text-white shadow-public-sm transition active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-public-ring"
                        style={{ backgroundColor: accent }}
                    >
                        {form.processing
                            ? t('miniapp.adding')
                            : selectionIncomplete
                              ? t('miniapp.selectOptions')
                              : canAdd
                                ? t('miniapp.addToCart')
                                : t('common.unavailable')}
                    </button>
                </div>
            </form>
        </MiniAppStorefrontLayout>
    );
}
