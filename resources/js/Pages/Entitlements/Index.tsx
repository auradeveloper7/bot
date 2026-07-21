import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type EntitlementRow = {
    id: number;
    entitlement_key: string;
    type: string;
    status: string;
    starts_at: string | null;
    ends_at: string | null;
    is_unlimited: boolean;
    feature: { name: string; key: string } | null;
};

export default function Index({
    entitlements,
}: PageProps<{
    entitlements: EntitlementRow[];
}>) {
    const { enumLabel, formatDate, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('entitlementsPage.activeTitle')}
                </h2>
            }
        >
            <Head title={t('common.entitlements')} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.key')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.type')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.duration')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.feature')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {entitlements.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={route(
                                                    'store.entitlements.show',
                                                    row.id,
                                                )}
                                                className="text-indigo-600 hover:underline"
                                            >
                                                {row.entitlement_key}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3">{enumLabel(row.type)}</td>
                                        <td className="px-4 py-3">
                                            {row.is_unlimited
                                                ? t('entitlementsPage.unlimited')
                                                : `${formatDate(row.starts_at)} → ${formatDate(row.ends_at)}`}
                                        </td>
                                        <td className="px-4 py-3">
                                            {row.feature?.name ?? '—'}
                                        </td>
                                    </tr>
                                ))}
                                {entitlements.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={4}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            {t('entitlementsPage.noActive')}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
