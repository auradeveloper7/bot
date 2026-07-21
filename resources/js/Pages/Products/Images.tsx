import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import { ProductThumb } from '@/Components/ProductThumb';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';

type ProductRef = {
    id: number;
    name: string;
};

type ImageItem = {
    id: number;
    url: string;
    is_primary: boolean;
    sort_order: number;
    original_name: string | null;
};

export default function Images({
    product,
    images,
    canManage,
    status,
}: PageProps<{
    product: ProductRef;
    images: ImageItem[];
    canManage: boolean;
    status?: string;
}>) {
    const { errorMessage, t } = useI18n();
    const [ordered, setOrdered] = useState(images);
    const { data, setData, post, errors, processing, reset, progress } = useForm<{
        images: File[];
    }>({
        images: [],
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('store.products.images.store', product.id), {
            forceFormData: true,
            onSuccess: () => reset('images'),
        });
    };

    const move = (index: number, direction: -1 | 1) => {
        const nextIndex = index + direction;
        if (nextIndex < 0 || nextIndex >= ordered.length) {
            return;
        }
        const next = [...ordered];
        const [item] = next.splice(index, 1);
        next.splice(nextIndex, 0, item);
        setOrdered(next);
        router.post(
            route('store.products.images.reorder', product.id),
            { ordered_ids: next.map((image) => image.id) },
            { preserveScroll: true },
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('products.imagesTitle')} - {product.name}
                </h2>
            }
        >
            <Head title={`${t('products.imagesTitle')} - ${product.name}`} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <Link
                        href={route('store.products.show', product.id)}
                        className="text-sm text-indigo-600 hover:underline"
                    >
                        {t('common.backToProduct')}
                    </Link>

                    {status && (
                        <div className="text-sm font-medium text-green-600">
                            {status}
                        </div>
                    )}

                    {canManage && (
                        <form
                            onSubmit={submit}
                            className="space-y-3 bg-white p-6 shadow sm:rounded-lg"
                        >
                            <InputLabel
                                htmlFor="images"
                                value={t('products.uploadImages')}
                            />
                            <input
                                id="images"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                                className="block w-full text-sm"
                                onChange={(e) =>
                                    setData(
                                        'images',
                                        e.target.files
                                            ? Array.from(e.target.files)
                                            : [],
                                    )
                                }
                            />
                            <p className="text-xs text-gray-500">
                                {t('products.imagesRules')}
                            </p>
                            {progress && (
                                <div className="text-xs text-gray-500">
                                    {progress.percentage}%
                                </div>
                            )}
                            <InputError
                                className="mt-2"
                                message={errorMessage(
                                    errors.images ??
                                        (errors as Record<string, string>)[
                                            'images.0'
                                        ],
                                )}
                            />
                            <PrimaryButton
                                disabled={processing || data.images.length === 0}
                            >
                                {t('common.upload')}
                            </PrimaryButton>
                        </form>
                    )}

                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        {ordered.length === 0 ? (
                            <div className="space-y-3">
                                <ProductThumb
                                    image={null}
                                    alt={product.name}
                                    className="h-32 w-32 rounded"
                                />
                                <p className="text-sm text-gray-500">
                                    {t('products.noImages')}
                                </p>
                            </div>
                        ) : (
                            <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {ordered.map((image, index) => (
                                    <li
                                        key={image.id}
                                        className="space-y-2 rounded border border-gray-100 p-3"
                                    >
                                        <img
                                            src={image.url}
                                            alt={
                                                image.original_name ??
                                                product.name
                                            }
                                            loading="lazy"
                                            className="h-40 w-full rounded object-cover"
                                        />
                                        <div className="flex flex-wrap items-center gap-2 text-xs">
                                            {image.is_primary ? (
                                                <span className="rounded bg-indigo-50 px-2 py-1 text-indigo-700">
                                                    {t('products.primary')}
                                                </span>
                                            ) : (
                                                canManage && (
                                                    <button
                                                        type="button"
                                                        className="text-indigo-600 hover:underline"
                                                        onClick={() =>
                                                            router.post(
                                                                route(
                                                                    'store.products.images.primary',
                                                                    [
                                                                        product.id,
                                                                        image.id,
                                                                    ],
                                                                ),
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        {t('products.setPrimary')}
                                                    </button>
                                                )
                                            )}
                                            {canManage && (
                                                <>
                                                    <button
                                                        type="button"
                                                        className="text-gray-600 hover:underline"
                                                        onClick={() =>
                                                            move(index, -1)
                                                        }
                                                        disabled={index === 0}
                                                    >
                                                        {t('products.moveEarlier')}
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="text-gray-600 hover:underline"
                                                        onClick={() =>
                                                            move(index, 1)
                                                        }
                                                        disabled={
                                                            index ===
                                                            ordered.length - 1
                                                        }
                                                    >
                                                        {t('products.moveLater')}
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="text-red-600 hover:underline"
                                                        onClick={() =>
                                                            router.delete(
                                                                route(
                                                                    'store.products.images.destroy',
                                                                    [
                                                                        product.id,
                                                                        image.id,
                                                                    ],
                                                                ),
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        {t('common.delete')}
                                                    </button>
                                                </>
                                            )}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
