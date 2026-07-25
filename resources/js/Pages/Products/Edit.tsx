import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import ProductForm, {
    ExistingProductImage,
} from '@/Components/ProductForm/ProductForm';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type Category = { id: number; name: string };

type Product = {
    id: number;
    name: string;
    slug: string;
    short_description: string | null;
    description: string | null;
    category_id: number | null;
    product_type: string;
    product_structure: string;
    base_price: number;
    compare_at_price: number | null;
    currency: string;
    sku: string | null;
    stock_mode: string;
    stock_quantity: number | null;
    sort_order: number;
    requires_shipping: boolean;
    images?: ExistingProductImage[];
};

export default function Edit({
    product,
    categories,
    priceDisplayUnit = 'toman',
}: PageProps<{
    product: Product;
    categories: Category[];
    priceDisplayUnit?: 'rial' | 'toman';
}>) {
    const { t } = useI18n();

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('products.editTitle')}
                </h2>
            }
        >
            <Head title={`${t('products.editTitle')} ${product.name}`} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <ProductForm
                        mode="edit"
                        submitUrl={route('store.products.update', product.id)}
                        submitMethod="put"
                        categories={categories}
                        storePriceUnit={priceDisplayUnit}
                        existingImages={product.images ?? []}
                        backLink={
                            <Link
                                href={route('store.products.show', product.id)}
                                className="mb-4 inline-block text-sm text-indigo-600 hover:underline"
                            >
                                {t('common.backToProduct')}
                            </Link>
                        }
                        initial={{
                            name: product.name,
                            slug: product.slug,
                            short_description: product.short_description ?? '',
                            description: product.description ?? '',
                            category_id: product.category_id ?? '',
                            product_type: product.product_type,
                            product_structure: product.product_structure,
                            base_price: product.base_price,
                            compare_at_price: product.compare_at_price ?? '',
                            currency: product.currency,
                            sku: product.sku ?? '',
                            stock_mode: product.stock_mode,
                            stock_quantity: product.stock_quantity ?? 0,
                            sort_order: product.sort_order,
                            requires_shipping: product.requires_shipping,
                        }}
                    />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
