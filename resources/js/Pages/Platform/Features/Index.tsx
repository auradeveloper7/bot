import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, router } from '@inertiajs/react';

type Row = {
    id: number;
    name: string;
    key: string;
    status: string;
};

export default function Index({
    features,
    status,
}: PageProps<{ features: Row[]; status?: string }>) {
    const { enumLabel, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('common.features')}
                </h2>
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
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left">{t('common.name')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.key')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.status')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {features.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-4 py-3">{row.name}</td>
                                        <td className="px-4 py-3">{row.key}</td>
                                        <td className="px-4 py-3">{enumLabel(row.status)}</td>
                                        <td className="px-4 py-3">
                                            {row.status !== 'disabled' && (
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
                                                    {t('common.disable')}
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
