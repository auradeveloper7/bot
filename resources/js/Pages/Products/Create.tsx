import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import ProductForm from '@/Components/ProductForm/ProductForm';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head } from '@inertiajs/react';

type Category = { id: number; name: string };

export default function Create({
    categories,
}: PageProps<{ categories: Category[] }>) {
    const { t } = useI18n();

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('products.createTitle')}
                </h2>
            }
        >
            <Head title={t('products.createTitle')} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <ProductForm
                        mode="create"
                        submitUrl={route('store.products.store')}
                        submitMethod="post"
                        categories={categories}
                        initial={{
                            name: '',
                            slug: '',
                            short_description: '',
                            description: '',
                            category_id: '',
                            product_type: 'physical',
                            product_structure: 'simple',
                            base_price: 0,
                            compare_at_price: '',
                            currency: 'IRR',
                            sku: '',
                            stock_mode: 'finite',
                            stock_quantity: 0,
                            sort_order: 0,
                            requires_shipping: true,
                        }}
                    />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
