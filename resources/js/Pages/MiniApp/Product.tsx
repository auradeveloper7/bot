import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import { ProductDiscountDetails } from '@/Components/ProductDiscount';
import ProductGallery from '@/Components/ProductGallery';
import { useI18n } from '@/i18n';
import { calcProductDiscount } from '@/lib/productMoney';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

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
    currency: string;
    product_type: string;
    in_stock: boolean;
    images?: ProductImage[];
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
    const discount = calcProductDiscount(
        product.base_price,
        product.compare_at_price,
    );
    const form = useForm({
        product_id: product.product_id,
        quantity: 1,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('miniapp.cart.items.store', store.slug));
    };

    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={product.name} />
            <ProductGallery
                images={product.images ?? []}
                alt={product.name}
                discountPercent={discount?.percent}
            />
            <h2 className="mt-4 text-xl font-semibold">{product.name}</h2>
            <p className="mt-1 text-sm opacity-70">{enumLabel(product.product_type)}</p>
            {appearance.product_grid.show_price && (
                <div className="mt-3">
                    <p
                        className="text-lg font-semibold"
                        style={{ color: appearance.theme.primary_color }}
                    >
                        {formatCurrency(product.base_price, product.currency)}
                    </p>
                    <ProductDiscountDetails
                        basePrice={product.base_price}
                        compareAtPrice={product.compare_at_price}
                        currency={product.currency}
                    />
                </div>
            )}
            {product.description && (
                <p className="mt-4 whitespace-pre-wrap text-sm">
                    {product.description}
                </p>
            )}
            {!product.in_stock && (
                <p className="mt-4 rounded bg-amber-50 px-3 py-2 text-sm text-amber-800">
                    {t('miniapp.outOfStock')}
                </p>
            )}
            <form onSubmit={submit} className="mt-6 space-y-3">
                <label className="block text-sm">
                    {t('common.quantity')}
                    <input
                        type="number"
                        min={1}
                        max={99}
                        className="mt-1 w-full rounded border px-3 py-2"
                        value={form.data.quantity}
                        onChange={(e) =>
                            form.setData('quantity', Number(e.target.value))
                        }
                    />
                </label>
                {form.errors.product_id && (
                    <p className="text-sm text-red-600">
                        {errorMessage(form.errors.product_id)}
                    </p>
                )}
                {form.errors.quantity && (
                    <p className="text-sm text-red-600">{errorMessage(form.errors.quantity)}</p>
                )}
                <button
                    type="submit"
                    disabled={!product.in_stock || form.processing}
                    className="w-full rounded px-4 py-2 text-white disabled:opacity-50"
                    style={{ backgroundColor: appearance.theme.primary_color }}
                >
                    {form.processing
                        ? t('miniapp.adding')
                        : product.in_stock
                          ? t('miniapp.addToCart')
                          : t('common.unavailable')}
                </button>
            </form>
        </MiniAppStorefrontLayout>
    );
}
