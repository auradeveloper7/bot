import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

type Row = {
    id: number;
    name: string;
    key: string;
    status: string;
    category?: { id: number; name: string } | null;
};

export default function Index({
    features,
    enable_statuses,
    status,
}: PageProps<{
    features: Row[];
    enable_statuses: string[];
    status?: string;
}>) {
    const { enumLabel, t } = useI18n();
    const [enableStatusById, setEnableStatusById] = useState<
        Record<number, string>
    >({});

    const statusForEnable = (featureId: number) =>
        enableStatusById[featureId] ?? enable_statuses[0] ?? 'free';

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        {t('common.features')}
                    </h2>
                    <div className="flex flex-wrap gap-2">
                        <Link
                            href={route('platform.features.categories.create')}
                            className="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            {t('platform.features.createCategory')}
                        </Link>
                        <Link
                            href={route('platform.features.create')}
                            className="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500"
                        >
                            {t('platform.features.create')}
                        </Link>
                    </div>
                </div>
            }
        >
            <Head title={t('common.features')} />
            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <PlatformNav />
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.name')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.category')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.key')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.status')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.actions')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {features.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={5}
                                                className="px-4 py-8 text-center text-gray-500"
                                            >
                                                {t('platform.features.empty')}
                                            </td>
                                        </tr>
                                    ) : (
                                        features.map((row) => (
                                            <tr key={row.id}>
                                                <td className="px-4 py-3">
                                                    {row.name}
                                                </td>
                                                <td className="px-4 py-3">
                                                    {row.category?.name ?? '—'}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <span dir="ltr">
                                                        {row.key}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3">
                                                    {enumLabel(row.status)}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                                                        <Link
                                                            href={route(
                                                                'platform.features.edit',
                                                                row.id,
                                                            )}
                                                            className="text-indigo-600 hover:underline"
                                                        >
                                                            {t('common.edit')}
                                                        </Link>
                                                        {row.status ===
                                                        'disabled' ? (
                                                            <>
                                                                <select
                                                                    className="rounded-md border-gray-300 text-sm shadow-sm"
                                                                    value={statusForEnable(
                                                                        row.id,
                                                                    )}
                                                                    onChange={(
                                                                        e,
                                                                    ) =>
                                                                        setEnableStatusById(
                                                                            (
                                                                                prev,
                                                                            ) => ({
                                                                                ...prev,
                                                                                [row.id]:
                                                                                    e
                                                                                        .target
                                                                                        .value,
                                                                            }),
                                                                        )
                                                                    }
                                                                >
                                                                    {enable_statuses.map(
                                                                        (
                                                                            value,
                                                                        ) => (
                                                                            <option
                                                                                key={
                                                                                    value
                                                                                }
                                                                                value={
                                                                                    value
                                                                                }
                                                                            >
                                                                                {enumLabel(
                                                                                    value,
                                                                                )}
                                                                            </option>
                                                                        ),
                                                                    )}
                                                                </select>
                                                                <button
                                                                    type="button"
                                                                    className="text-indigo-600 hover:underline"
                                                                    onClick={() =>
                                                                        router.post(
                                                                            route(
                                                                                'platform.features.enable',
                                                                                row.id,
                                                                            ),
                                                                            {
                                                                                status: statusForEnable(
                                                                                    row.id,
                                                                                ),
                                                                                is_visible: true,
                                                                            },
                                                                        )
                                                                    }
                                                                >
                                                                    {t(
                                                                        'common.enable',
                                                                    )}
                                                                </button>
                                                            </>
                                                        ) : (
                                                            <button
                                                                type="button"
                                                                className="text-red-600 hover:underline"
                                                                onClick={() =>
                                                                    router.post(
                                                                        route(
                                                                            'platform.features.disable',
                                                                            row.id,
                                                                        ),
                                                                    )
                                                                }
                                                            >
                                                                {t(
                                                                    'common.disable',
                                                                )}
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
            </div>
        </AuthenticatedLayout>
    );
}
