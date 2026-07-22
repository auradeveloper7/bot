import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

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

    const summaryCards = [
        {
            label: t('platform.dashboard.cardStores'),
            value: counts.total_stores ?? 0,
        },
        {
            label: t('platform.dashboard.cardActiveSubscriptions'),
            value: counts.active_subscriptions ?? 0,
        },
        {
            label: t('platform.dashboard.cardActiveTrials'),
            value: counts.active_trials ?? 0,
        },
        {
            label: t('platform.dashboard.cardActiveTemplates'),
            value: 0,
        },
        {
            label: t('platform.dashboard.cardActiveFeatures'),
            value: 0,
        },
    ];

    const quickActions = [
        {
            href: 'platform.plans.index',
            label: t('platform.dashboard.actionAddPlan'),
        },
        {
            href: 'platform.templates.index',
            label: t('platform.dashboard.actionManageTemplates'),
        },
        {
            href: 'platform.features.index',
            label: t('platform.dashboard.actionManageFeatures'),
        },
        {
            href: 'platform.subscriptions.index',
            label: t('platform.dashboard.actionManageSubscriptions'),
        },
        {
            href: 'platform.payments.index',
            label: t('platform.dashboard.actionViewPayments'),
        },
    ] as const;

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        {t('platform.dashboard.title')}
                    </h2>
                    <p className="mt-1 text-sm text-gray-500">
                        {t('platform.dashboard.subtitle')}
                    </p>
                </div>
            }
        >
            <Head title={t('platform.dashboard.title')} />
            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
                    <section>
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                            {summaryCards.map((card) => (
                                <div
                                    key={card.label}
                                    className="bg-white p-5 shadow sm:rounded-lg"
                                >
                                    <div className="text-sm text-gray-500">
                                        {card.label}
                                    </div>
                                    <div className="mt-2 text-3xl font-semibold text-gray-900">
                                        {card.value}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>

                    <section className="bg-white p-5 shadow sm:rounded-lg">
                        <h3 className="text-base font-semibold text-gray-900">
                            {t('platform.dashboard.quickActions')}
                        </h3>
                        <div className="mt-4 flex flex-wrap gap-3">
                            {quickActions.map((action) => (
                                <Link
                                    key={action.href}
                                    href={route(action.href)}
                                    className="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50"
                                >
                                    {action.label}
                                </Link>
                            ))}
                        </div>
                    </section>

                    <section className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-5 py-4">
                            <h3 className="text-base font-semibold text-gray-900">
                                {t('platform.dashboard.recentStores')}
                            </h3>
                            <Link
                                href={route('platform.stores.index')}
                                className="text-sm font-medium text-indigo-600 hover:underline"
                            >
                                {t('platform.dashboard.viewAllStores')}
                            </Link>
                        </div>
                        <div className="px-5 py-10 text-center text-sm text-gray-500">
                            {t('platform.dashboard.recentStoresEmpty')}
                        </div>
                    </section>

                    <section className="bg-white p-5 shadow sm:rounded-lg">
                        <h3 className="text-base font-semibold text-gray-900">
                            {t('platform.dashboard.recentActivity')}
                        </h3>
                        <div className="mt-6 rounded-md border border-dashed border-gray-200 px-4 py-10 text-center text-sm text-gray-500">
                            {t('platform.dashboard.recentActivityEmpty')}
                        </div>
                    </section>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
