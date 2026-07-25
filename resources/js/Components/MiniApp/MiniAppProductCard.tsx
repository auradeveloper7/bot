import { ProductDiscountDetails } from '@/Components/ProductDiscount';
import { ProductThumb } from '@/Components/ProductThumb';
import { StorefrontAppearance } from '@/Layouts/MiniAppStorefrontLayout';
import { useI18n } from '@/i18n';
import {
    isMiniAppFeaturedProduct,
    resolveMiniAppProductImage,
} from '@/lib/miniappProductImage';
import { calcProductDiscount } from '@/lib/productMoney';
import { Link } from '@inertiajs/react';

type ProductCardData = {
    slug: string;
    name: string;
    base_price: number;
    compare_at_price?: number | null;
    price_is_from?: boolean;
    currency: string;
    primary_image_url?: string | null;
    product_type?: string;
    product_structure?: string;
    in_stock?: boolean;
    category?: { id?: number; name: string; slug: string } | null;
    short_description?: string | null;
};

export default function MiniAppProductCard({
    product,
    storeSlug,
    appearance,
    showType = false,
    showAvailability = false,
}: {
    product: ProductCardData;
    storeSlug: string;
    appearance: StorefrontAppearance;
    showType?: boolean;
    showAvailability?: boolean;
}) {
    const { enumLabel, formatCurrency, t } = useI18n();
    const discount = calcProductDiscount(product.base_price, product.compare_at_price);
    const outOfStock = showAvailability && product.in_stock === false;
    const imageUrl = resolveMiniAppProductImage(product.primary_image_url, product.slug);
    const featured = isMiniAppFeaturedProduct(product.slug);
    const categoryLabel = product.category?.name
        ?? (showType && product.product_type ? enumLabel(product.product_type) : null);

    return (
        <article className="miniapp-product-card flex h-full flex-col overflow-hidden rounded-2xl border border-public-border/80 bg-public-elevated shadow-[0_8px_24px_-16px_rgba(15,23,42,0.35)] transition hover:-translate-y-0.5 hover:shadow-[0_14px_28px_-18px_rgba(15,23,42,0.4)]">
            <Link
                href={route('miniapp.products.show', [storeSlug, product.slug])}
                className="block flex-1"
            >
                <div className="relative">
                    <ProductThumb
                        image={imageUrl}
                        alt={product.name}
                        className="h-36 w-full object-cover sm:h-40"
                        discountPercent={discount?.percent}
                    />
                    {featured && !discount && (
                        <span className="absolute start-2 top-2 z-10 rounded-md bg-public-fg/90 px-2 py-0.5 text-[10px] font-bold text-public-bg shadow-sm">
                            {t('miniapp.featuredBadge')}
                        </span>
                    )}
                    {featured && discount && (
                        <span className="absolute end-2 top-2 z-10 rounded-md bg-public-fg/90 px-2 py-0.5 text-[10px] font-bold text-public-bg shadow-sm">
                            {t('miniapp.featuredBadge')}
                        </span>
                    )}
                </div>
                <div className="flex flex-1 flex-col gap-1 px-3 pb-2 pt-3">
                    {categoryLabel && (
                        <p className="text-[10px] font-semibold uppercase tracking-wide text-public-muted">
                            {categoryLabel}
                        </p>
                    )}
                    <h3 className="line-clamp-2 min-h-[2.5rem] text-[13px] font-semibold leading-snug tracking-tight text-public-fg">
                        {product.name}
                    </h3>
                    {showAvailability && outOfStock && (
                        <p className="text-[11px] font-semibold text-public-danger">
                            {t('miniapp.outOfStock')}
                        </p>
                    )}
                    {appearance.product_grid.show_price && (
                        <div className="mt-auto pt-1">
                            <p
                                className="text-[15px] font-bold tabular-nums leading-none tracking-tight"
                                style={{ color: appearance.theme.primary_color }}
                            >
                                {product.price_is_from
                                    ? `${t('miniapp.priceFrom')} ${formatCurrency(
                                          product.base_price,
                                          product.currency,
                                      )}`
                                    : formatCurrency(
                                          product.base_price,
                                          product.currency,
                                      )}
                            </p>
                            {!product.price_is_from && discount && (
                                <ProductDiscountDetails
                                    basePrice={product.base_price}
                                    compareAtPrice={product.compare_at_price}
                                    currency={product.currency}
                                    compact
                                />
                            )}
                        </div>
                    )}
                </div>
            </Link>
            <div className="px-3 pb-3 pt-1">
                <Link
                    href={route('miniapp.products.show', [storeSlug, product.slug])}
                    className="flex min-h-10 items-center justify-center rounded-xl text-[12px] font-bold tracking-wide text-white shadow-sm transition active:scale-[0.98] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-public-ring"
                    style={{ backgroundColor: appearance.theme.primary_color }}
                >
                    {outOfStock ? t('common.details') : t('miniapp.addToCart')}
                </Link>
            </div>
        </article>
    );
}
