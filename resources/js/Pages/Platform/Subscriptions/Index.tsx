import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, router } from '@inertiajs/react';

type Row = {
    id: number;
    status: string;
    store_name: string | null;
    plan: { name: string } | null;
};

export default function Index({
    subscriptions,
    status,
}: PageProps<{ subscriptions: Row[]; status?: string }>) {
    const { enumLabel, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('platform.storeSubscriptions')}
                </h2>
            }
        >
            <Head title={t('platform.storeSubscriptions')} />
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
                                    <th className="px-4 py-3 text-left">ID</th>
                                    <th className="px-4 py-3 text-left">{t('common.store')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.plan')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.status')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {subscriptions.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-4 py-3">{row.id}</td>
                                        <td className="px-4 py-3">
                                            {row.store_name}
                                        </td>
                                        <td className="px-4 py-3">
                                            {row.plan?.name}
                                        </td>
                                        <td className="px-4 py-3">{enumLabel(row.status)}</td>
                                        <td className="px-4 py-3">
                                            {row.status === 'pending' && (
                                                <button
                                                    type="button"
                                                    className="text-indigo-600 hover:underline"
                                                    onClick={() =>
                                                        router.post(
                                                            route(
                                                                'platform.subscriptions.activate',
                                                                row.id,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    {t('common.activate')}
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
