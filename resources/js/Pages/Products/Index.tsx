import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ProductDiscountDetails } from '@/Components/ProductDiscount';
import { ProductThumb } from '@/Components/ProductThumb';
import { useI18n } from '@/i18n';
import PrimaryButton from '@/Components/PrimaryButton';
import { calcProductDiscount } from '@/lib/productMoney';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type ProductItem = {
    id: number;
    name: string;
    slug: string;
    status: string;
    product_type: string;
    base_price: number;
    compare_at_price?: number | null;
    currency: string;
    primary_image_url?: string | null;
};

export default function Index({
    products,
    canCreate,
}: PageProps<{
    products: ProductItem[];
    canCreate: boolean;
}>) {
    const { formatCurrency, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('products.title')}
                </h2>
            }
        >
            <Head title={t('products.title')} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    {canCreate && (
                        <Link href={route('store.products.create')}>
                            <PrimaryButton type="button">
                                {t('common.createProduct')}
                            </PrimaryButton>
                        </Link>
                    )}

                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('products.imagesTitle')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.name')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.type')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.price')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.status')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {products.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-gray-500"
                                        >
                                            {t('products.noProducts')}
                                        </td>
                                    </tr>
                                ) : (
                                    products.map((product) => {
                                        const discount = calcProductDiscount(
                                            product.base_price,
                                            product.compare_at_price,
                                        );

                                        return (
                                            <tr key={product.id}>
                                                <td className="px-4 py-3">
                                                    <ProductThumb
                                                        image={
                                                            product.primary_image_url
                                                        }
                                                        alt={product.name}
                                                        className="h-12 w-12 rounded object-cover"
                                                        discountPercent={
                                                            discount?.percent
                                                        }
                                                    />
                                                </td>
                                                <td className="px-4 py-3">
                                                    <Link
                                                        href={route(
                                                            'store.products.show',
                                                            product.id,
                                                        )}
                                                        className="font-medium text-indigo-600 hover:underline"
                                                    >
                                                        {product.name}
                                                    </Link>
                                                </td>
                                                <td className="px-4 py-3 text-gray-600">
                                                    {t(
                                                        `enums.${product.product_type}`,
                                                    ) ===
                                                    `enums.${product.product_type}`
                                                        ? product.product_type
                                                        : t(
                                                              `enums.${product.product_type}`,
                                                          )}
                                                </td>
                                                <td className="px-4 py-3 text-gray-600">
                                                    {formatCurrency(
                                                        product.base_price,
                                                        product.currency,
                                                    )}
                                                    {discount && (
                                                        <ProductDiscountDetails
                                                            basePrice={
                                                                product.base_price
                                                            }
                                                            compareAtPrice={
                                                                product.compare_at_price
                                                            }
                                                            currency={
                                                                product.currency
                                                            }
                                                        />
                                                    )}
                                                </td>
                                                <td className="px-4 py-3 text-gray-600">
                                                    {t(
                                                        `enums.${product.status}`,
                                                    ) ===
                                                    `enums.${product.status}`
                                                        ? product.status
                                                        : t(
                                                              `enums.${product.status}`,
                                                          )}
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
