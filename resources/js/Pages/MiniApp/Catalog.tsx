import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import { ProductDiscountDetails } from '@/Components/ProductDiscount';
import { ProductThumb } from '@/Components/ProductThumb';
import { useI18n } from '@/i18n';
import { calcProductDiscount } from '@/lib/productMoney';
import { Head, Link } from '@inertiajs/react';

type Product = {
    slug: string;
    name: string;
    base_price: number;
    compare_at_price?: number | null;
    currency: string;
    short_description: string | null;
    product_type: string;
    primary_image_url?: string | null;
};

export default function Catalog({
    store,
    appearance,
    products,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    products: Product[];
}) {
    const { enumLabel, formatCurrency, t } = useI18n();
    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('miniapp.products')} · ${store.name}`} />
            <h2 className="mb-3 text-lg font-semibold">{t('miniapp.products')}</h2>
            {products.length === 0 ? (
                <div className="rounded-lg border border-dashed p-6 text-center text-sm opacity-70">
                    {t('miniapp.noPublishedProducts')}
                </div>
            ) : (
                <div
                    className="grid gap-3"
                    style={{
                        gridTemplateColumns: `repeat(${appearance.product_grid.columns}, minmax(0, 1fr))`,
                    }}
                >
                    {products.map((p) => {
                        const discount = calcProductDiscount(
                            p.base_price,
                            p.compare_at_price,
                        );

                        return (
                            <Link
                                key={p.slug}
                                href={route('miniapp.products.show', [
                                    store.slug,
                                    p.slug,
                                ])}
                                className="block p-3"
                                style={{
                                    borderRadius: '0.5rem',
                                    border:
                                        appearance.product_grid.card_style ===
                                        'outlined'
                                            ? `1px solid ${appearance.theme.secondary_color}`
                                            : 'none',
                                    backgroundColor: '#ffffffaa',
                                }}
                            >
                                <ProductThumb
                                    image={p.primary_image_url}
                                    alt={p.name}
                                    className="mb-2 h-28 w-full rounded object-cover"
                                    discountPercent={discount?.percent}
                                />
                                <div className="text-sm font-medium">{p.name}</div>
                                <div className="text-xs opacity-70">
                                    {enumLabel(p.product_type)}
                                </div>
                                {appearance.product_grid.show_price && (
                                    <div
                                        className="mt-1 text-sm font-semibold"
                                        style={{
                                            color: appearance.theme.primary_color,
                                        }}
                                    >
                                        {formatCurrency(p.base_price, p.currency)}
                                        {discount && (
                                            <ProductDiscountDetails
                                                basePrice={p.base_price}
                                                compareAtPrice={p.compare_at_price}
                                                currency={p.currency}
                                            />
                                        )}
                                    </div>
                                )}
                            </Link>
                        );
                    })}
                </div>
            )}
        </MiniAppStorefrontLayout>
    );
}
