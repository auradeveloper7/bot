import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ProductDiscountDetails } from '@/Components/ProductDiscount';
import ProductGallery from '@/Components/ProductGallery';
import { useI18n } from '@/i18n';
import PrimaryButton from '@/Components/PrimaryButton';
import { calcProductDiscount } from '@/lib/productMoney';
import { PageProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';

type ProductImage = {
    id: number;
    url: string;
    is_primary: boolean;
};

type Product = {
    id: number;
    name: string;
    slug: string;
    short_description: string | null;
    description: string | null;
    product_type: string;
    product_structure: string;
    status: string;
    base_price: number;
    compare_at_price: number | null;
    currency: string;
    stock_mode: string;
    stock_quantity: number | null;
    published_at: string | null;
    images?: ProductImage[];
};

export default function Show({
    product,
    canUpdate,
    canPublish,
    canHide,
    canArchive,
    status,
}: PageProps<{
    product: Product;
    canUpdate: boolean;
    canPublish: boolean;
    canHide: boolean;
    canArchive: boolean;
    status?: string;
}>) {
    const { enumLabel, formatCurrency, t } = useI18n();
    const discount = calcProductDiscount(
        product.base_price,
        product.compare_at_price,
    );

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {product.name}
                </h2>
            }
        >
            <Head title={product.name} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="flex flex-wrap gap-3 text-sm">
                        <Link
                            href={route('store.products.index')}
                            className="text-indigo-600 hover:underline"
                        >
                            {t('common.backToProducts')}
                        </Link>
                        {canUpdate && product.status !== 'archived' && (
                            <Link
                                href={route('store.products.edit', product.id)}
                                className="text-indigo-600 hover:underline"
                            >
                                {t('common.edit')}
                            </Link>
                        )}
                        {product.product_type === 'digital' && (
                            <Link
                                href={route(
                                    'store.products.files.index',
                                    product.id,
                                )}
                                className="text-indigo-600 hover:underline"
                            >
                                {t('products.manageFiles')}
                            </Link>
                        )}
                    </div>

                    {status && (
                        <div className="text-sm font-medium text-green-600">
                            {status}
                        </div>
                    )}

                    <div className="space-y-4 bg-white p-6 shadow sm:rounded-lg">
                        <ProductGallery
                            images={product.images ?? []}
                            alt={product.name}
                            discountPercent={discount?.percent}
                        />
                        <dl className="grid gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt className="text-gray-500">{t('common.slug')}</dt>
                                <dd className="font-medium">{product.slug}</dd>
                            </div>
                            <div>
                                <dt className="text-gray-500">{t('common.status')}</dt>
                                <dd className="font-medium">{enumLabel(product.status)}</dd>
                            </div>
                            <div>
                                <dt className="text-gray-500">{t('common.type')}</dt>
                                <dd className="font-medium">
                                    {enumLabel(product.product_type)} /{' '}
                                    {enumLabel(product.product_structure)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-gray-500">{t('common.price')}</dt>
                                <dd className="font-medium">
                                    {formatCurrency(product.base_price, product.currency)}
                                    <ProductDiscountDetails
                                        basePrice={product.base_price}
                                        compareAtPrice={product.compare_at_price}
                                        currency={product.currency}
                                    />
                                </dd>
                            </div>
                            <div>
                                <dt className="text-gray-500">{t('products.stock')}</dt>
                                <dd className="font-medium">
                                    {enumLabel(product.stock_mode)}
                                    {product.stock_quantity !== null
                                        ? ` (${product.stock_quantity})`
                                        : ''}
                                </dd>
                            </div>
                        </dl>
                        {product.short_description && (
                            <p className="text-sm text-gray-700">
                                {product.short_description}
                            </p>
                        )}
                        {product.description && (
                            <p className="text-sm text-gray-600 whitespace-pre-wrap">
                                {product.description}
                            </p>
                        )}

                        <div className="flex flex-wrap gap-3">
                            {canPublish &&
                                product.status !== 'published' &&
                                product.status !== 'archived' && (
                                    <PrimaryButton
                                        type="button"
                                        onClick={() =>
                                            router.post(
                                                route(
                                                    'store.products.publish',
                                                    product.id,
                                                ),
                                            )
                                        }
                                    >
                                        {t('common.publish')}
                                    </PrimaryButton>
                                )}
                            {canHide && product.status === 'published' && (
                                <PrimaryButton
                                    type="button"
                                    onClick={() =>
                                        router.post(
                                            route(
                                                'store.products.hide',
                                                product.id,
                                            ),
                                        )
                                    }
                                >
                                    {t('common.hide')}
                                </PrimaryButton>
                            )}
                            {canArchive && product.status !== 'archived' && (
                                <PrimaryButton
                                    type="button"
                                    onClick={() =>
                                        router.post(
                                            route(
                                                'store.products.archive',
                                                product.id,
                                            ),
                                        )
                                    }
                                >
                                    {t('common.archive')}
                                </PrimaryButton>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
