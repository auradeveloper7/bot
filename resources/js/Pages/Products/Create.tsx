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

export default function Create({
    categories,
}: PageProps<{ categories: Category[] }>) {
    const { errorMessage, t } = useI18n();
    const { data, setData, post, errors, processing } = useForm({
        name: '',
        slug: '',
        short_description: '',
        description: '',
        category_id: '' as string | number,
        product_type: 'physical',
        product_structure: 'simple',
        base_price: 0,
        compare_at_price: '' as string | number,
        currency: 'IRR',
        sku: '',
        stock_mode: 'finite',
        stock_quantity: 0,
        sort_order: 0,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('store.products.store'));
    };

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
                                htmlFor="short_description"
                                value={t('store.shortDescription')}
                            />
                            <TextInput
                                id="short_description"
                                className="mt-1 block w-full"
                                value={data.short_description}
                                onChange={(e) =>
                                    setData('short_description', e.target.value)
                                }
                            />
                            <InputError
                                className="mt-2"
                                message={errorMessage(errors.short_description)}
                            />
                        </div>

                        <div>
                            <InputLabel htmlFor="description" value={t('common.description')} />
                            <textarea
                                id="description"
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                rows={4}
                                value={data.description}
                                onChange={(e) =>
                                    setData('description', e.target.value)
                                }
                            />
                            <InputError
                                className="mt-2"
                                message={errorMessage(errors.description)}
                            />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel
                                    htmlFor="product_type"
                                    value={t('products.productType')}
                                />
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
                                <InputLabel
                                    htmlFor="product_structure"
                                    value={t('products.structure')}
                                />
                                <select
                                    id="product_structure"
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                    value={data.product_structure}
                                    onChange={(e) =>
                                        setData(
                                            'product_structure',
                                            e.target.value,
                                        )
                                    }
                                >
                                    <option value="simple">{t('enums.simple')}</option>
                                    <option value="variable">{t('enums.variable')}</option>
                                </select>
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.product_structure)}
                                />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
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
                                        setData(
                                            'base_price',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.base_price)}
                                />
                            </div>
                            <div>
                                <InputLabel
                                    htmlFor="compare_at_price"
                                    value={t('products.compareAt')}
                                />
                                <TextInput
                                    id="compare_at_price"
                                    type="number"
                                    className="mt-1 block w-full"
                                    value={data.compare_at_price}
                                    onChange={(e) =>
                                        setData(
                                            'compare_at_price',
                                            e.target.value === ''
                                                ? ''
                                                : Number(e.target.value),
                                        )
                                    }
                                />
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.compare_at_price)}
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
                                    required
                                />
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.currency)}
                                />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div>
                                <InputLabel htmlFor="sku" value={t('products.sku')} />
                                <TextInput
                                    id="sku"
                                    className="mt-1 block w-full"
                                    value={data.sku}
                                    onChange={(e) =>
                                        setData('sku', e.target.value)
                                    }
                                />
                                <InputError className="mt-2" message={errorMessage(errors.sku)} />
                            </div>
                            <div>
                                <InputLabel
                                    htmlFor="stock_mode"
                                    value={t('products.stockMode')}
                                />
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
                                <InputLabel
                                    htmlFor="stock_quantity"
                                    value={t('products.stockQty')}
                                />
                                <TextInput
                                    id="stock_quantity"
                                    type="number"
                                    className="mt-1 block w-full"
                                    value={data.stock_quantity}
                                    onChange={(e) =>
                                        setData(
                                            'stock_quantity',
                                            Number(e.target.value),
                                        )
                                    }
                                />
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.stock_quantity)}
                                />
                            </div>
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
                            <InputError
                                className="mt-2"
                                message={errorMessage(errors.category_id)}
                            />
                        </div>

                        <PrimaryButton disabled={processing}>
                            {t('common.create')}
                        </PrimaryButton>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
