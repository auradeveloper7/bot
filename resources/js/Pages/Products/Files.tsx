import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

type ProductRef = {
    id: number;
    name: string;
    product_type: string;
};

type FileItem = {
    id: number;
    original_name: string;
    stored_name: string;
    mime_type: string;
    size_bytes: number;
    sort_order: number;
};

export default function Files({
    product,
    files,
    canManage,
    status,
}: PageProps<{
    product: ProductRef;
    files: FileItem[];
    canManage: boolean;
    status?: string;
}>) {
    const { errorMessage, t } = useI18n();
    const { data, setData, post, errors, processing, reset } = useForm<{
        file: File | null;
        sort_order: number;
    }>({
        file: null,
        sort_order: files.length,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('store.products.files.store', product.id), {
            forceFormData: true,
            onSuccess: () => reset('file'),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('products.filesTitle')} - {product.name}
                </h2>
            }
        >
            <Head title={`${t('products.filesTitle')} - ${product.name}`} />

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
                            className="space-y-4 bg-white p-6 shadow sm:rounded-lg"
                            encType="multipart/form-data"
                        >
                            <div>
                                <InputLabel htmlFor="file" value={t('products.uploadFile')} />
                                <input
                                    id="file"
                                    type="file"
                                    className="mt-2 block w-full text-sm"
                                    onChange={(e) =>
                                        setData(
                                            'file',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                                <InputError
                                    className="mt-2"
                                    message={errorMessage(errors.file)}
                                />
                            </div>
                            <PrimaryButton disabled={processing || !data.file}>
                                {t('common.upload')}
                            </PrimaryButton>
                        </form>
                    )}

                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.name')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.type')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('products.size')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.actions')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {files.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={4}
                                            className="px-4 py-6 text-gray-500"
                                        >
                                            {t('products.noFiles')}
                                        </td>
                                    </tr>
                                ) : (
                                    files.map((file) => (
                                        <tr key={file.id}>
                                            <td className="px-4 py-3">
                                                {file.original_name}
                                            </td>
                                            <td className="px-4 py-3 text-gray-600">
                                                {file.mime_type}
                                            </td>
                                            <td className="px-4 py-3 text-gray-600">
                                                {file.size_bytes} B
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex flex-wrap gap-3">
                                                    <a
                                                        href={route(
                                                            'store.products.files.download',
                                                            [
                                                                product.id,
                                                                file.id,
                                                            ],
                                                        )}
                                                        className="text-indigo-600 hover:underline"
                                                    >
                                                        {t('common.download')}
                                                    </a>
                                                    {canManage && (
                                                        <button
                                                            type="button"
                                                            className="text-red-600 hover:underline"
                                                            onClick={() =>
                                                                router.delete(
                                                                    route(
                                                                        'store.products.files.destroy',
                                                                        [
                                                                            product.id,
                                                                            file.id,
                                                                        ],
                                                                    ),
                                                                )
                                                            }
                                                        >
                                                            {t('common.delete')}
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
