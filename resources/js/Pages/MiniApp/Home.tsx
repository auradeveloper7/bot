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
    primary_image_url?: string | null;
};

export default function Home({
    store,
    appearance,
    featured,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    featured: Product[];
}) {
    const { formatCurrency, t } = useI18n();
    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={store.name} />
            {store.description ? (
                <p className="mb-4 text-sm opacity-80">{store.description}</p>
            ) : (
                <p className="mb-4 text-sm opacity-60">
                    {t('miniapp.welcomeToStore', { store: store.name })}
                </p>
            )}
            <h2 className="mb-3 text-lg font-semibold">{t('miniapp.featured')}</h2>
            {featured.length === 0 ? (
                <div className="rounded-lg border border-dashed p-6 text-center text-sm opacity-70">
                    {t('miniapp.noFeatured')}
                    <div className="mt-3">
                        <Link
                            href={route('miniapp.catalog', store.slug)}
                            className="underline"
                            style={{ color: appearance.theme.primary_color }}
                        >
                            {t('miniapp.openProducts')}
                        </Link>
                    </div>
                </div>
            ) : (
                <div
                    className="grid gap-3"
                    style={{
                        gridTemplateColumns: `repeat(${appearance.product_grid.columns}, minmax(0, 1fr))`,
                    }}
                >
                    {featured.map((p) => {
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
                                    borderRadius:
                                        appearance.theme.border_radius === 'none'
                                            ? 0
                                            : '0.5rem',
                                    border:
                                        appearance.product_grid.card_style ===
                                        'outlined'
                                            ? `1px solid ${appearance.theme.secondary_color}`
                                            : 'none',
                                    backgroundColor:
                                        appearance.product_grid.card_style ===
                                        'flat'
                                            ? appearance.theme.secondary_color +
                                              '22'
                                            : '#ffffffaa',
                                }}
                            >
                                <ProductThumb
                                    image={p.primary_image_url}
                                    alt={p.name}
                                    className="mb-2 h-28 w-full rounded object-cover"
                                    discountPercent={discount?.percent}
                                />
                                <div className="text-sm font-medium">{p.name}</div>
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
            <Link
                href={route('miniapp.catalog', store.slug)}
                className="mt-6 inline-block text-sm underline"
            >
                {t('miniapp.browseAllProducts')}
            </Link>
        </MiniAppStorefrontLayout>
    );
}
