import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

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
};

export default function Edit({
    product,
    categories,
}: PageProps<{ product: Product; categories: Category[] }>) {
    const { errorMessage, t } = useI18n();
    const { data, setData, put, errors, processing } = useForm({
        name: product.name,
        slug: product.slug,
        short_description: product.short_description ?? '',
        description: product.description ?? '',
        category_id: product.category_id ?? ('' as string | number),
        product_type: product.product_type,
        product_structure: product.product_structure,
        base_price: product.base_price,
        compare_at_price: product.compare_at_price ?? ('' as string | number),
        currency: product.currency,
        sku: product.sku ?? '',
        stock_mode: product.stock_mode,
        stock_quantity: product.stock_quantity ?? 0,
        sort_order: product.sort_order,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put(route('store.products.update', product.id));
    };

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
                <div className="mx-auto max-w-3xl sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="space-y-4 bg-white p-6 shadow sm:rounded-lg"
                    >
                        <div>
                            <InputLabel htmlFor="name" value={t('common.name')} />
                            <TextInput
                                id="name"
                                className="mt-1 block w-full"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                required
                            />
                            <InputError className="mt-2" message={errorMessage(errors.name)} />
                        </div>

                        <div>
                            <InputLabel htmlFor="slug" value={t('common.slug')} />
                            <TextInput
                                id="slug"
                                className="mt-1 block w-full"
                                value={data.slug}
                                onChange={(e) => setData('slug', e.target.value)}
                            />
                            <InputError className="mt-2" message={errorMessage(errors.slug)} />
                        </div>

                        <div>
                            <InputLabel
                                htmlFor="base_price"
                                value={t('products.basePriceMinor')}
                            />
                            <TextInput
                                id="base_price"
                                type="number"
                                className="mt-1 block w-full"
                                value={data.base_price}
                                onChange={(e) =>
                                    setData('base_price', Number(e.target.value))
                                }
                            />
                            <InputError
                                className="mt-2"
                                message={errorMessage(errors.base_price)}
                            />
                        </div>

                        <div>
                            <InputLabel htmlFor="currency" value={t('common.currency')} />
                            <TextInput
                                id="currency"
                                className="mt-1 block w-full"
                                value={data.currency}
                                onChange={(e) =>
                                    setData('currency', e.target.value)
                                }
                            />
                            <InputError
                                className="mt-2"
                                message={errorMessage(errors.currency)}
                            />
                        </div>

                        <div>
                            <InputLabel htmlFor="product_type" value={t('common.type')} />
                            <select
                                id="product_type"
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                value={data.product_type}
                                onChange={(e) =>
                                    setData('product_type', e.target.value)
                                }
                            >
                                <option value="physical">{t('enums.physical')}</option>
                                <option value="digital">{t('enums.digital')}</option>
                            </select>
                            <InputError
                                className="mt-2"
                                message={errorMessage(errors.product_type)}
                            />
                        </div>

                        <div>
                            <InputLabel htmlFor="stock_mode" value={t('products.stockMode')} />
                            <select
                                id="stock_mode"
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                value={data.stock_mode}
                                onChange={(e) =>
                                    setData('stock_mode', e.target.value)
                                }
                            >
                                <option value="finite">{t('enums.finite')}</option>
                                <option value="unlimited">{t('enums.unlimited')}</option>
                                <option value="manual">{t('enums.manual')}</option>
                            </select>
                            <InputError
                                className="mt-2"
                                message={errorMessage(errors.stock_mode)}
                            />
                        </div>

                        <div>
                            <InputLabel htmlFor="category_id" value={t('common.category')} />
                            <select
                                id="category_id"
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                value={data.category_id}
                                onChange={(e) =>
                                    setData(
                                        'category_id',
                                        e.target.value === ''
                                            ? ''
                                            : Number(e.target.value),
                                    )
                                }
                            >
                                <option value="">{t('common.none')}</option>
                                {categories.map((category) => (
                                    <option key={category.id} value={category.id}>
                                        {category.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <PrimaryButton disabled={processing}>{t('common.save')}</PrimaryButton>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
