import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head } from '@inertiajs/react';

type Counts = {
    total_stores: number;
    active_stores: number;
    suspended_stores: number;
    active_subscriptions: number;
    active_trials: number;
    total_products: number;
    total_orders: number;
    total_customers: number;
};

export default function Overview({
    counts,
}: PageProps<{ counts: Counts }>) {
    const { t } = useI18n();
    const rows: { label: string; value: number }[] = [
        { label: t('platform.totalStores'), value: counts.total_stores },
        { label: t('platform.activeStores'), value: counts.active_stores },
        { label: t('platform.suspendedStores'), value: counts.suspended_stores },
        { label: t('platform.activeSubscriptions'), value: counts.active_subscriptions },
        { label: t('platform.activeTrials'), value: counts.active_trials },
        { label: t('platform.totalProducts'), value: counts.total_products },
        { label: t('platform.totalOrders'), value: counts.total_orders },
        { label: t('platform.totalCustomers'), value: counts.total_customers },
    ];

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('platform.overview')}
                </h2>
            }
        >
            <Head title={t('platform.title')} />
            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <PlatformNav />
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {rows.map((row) => (
                            <div
                                key={row.label}
                                className="bg-white p-4 shadow sm:rounded-lg"
                            >
                                <div className="text-sm text-gray-500">
                                    {row.label}
                                </div>
                                <div className="mt-1 text-2xl font-semibold">
                                    {row.value}
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
