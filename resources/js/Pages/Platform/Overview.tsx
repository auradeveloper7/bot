import PageHeader from '@/Components/App/PageHeader';
import SectionCard from '@/Components/App/SectionCard';
import ActionCard from '@/Components/App/ActionCard';
import EmptyState from '@/Components/App/EmptyState';
import StatCard from '@/Components/App/StatCard';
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
    active_templates: number;
    active_features: number;
};

type RecentStore = {
    id: number;
    name: string;
    slug: string;
    status: string | null;
    owner_name: string | null;
    owner_email: string | null;
    created_at: string | null;
};

export default function Overview({
    counts,
    recent_stores,
}: PageProps<{ counts: Counts; recent_stores: RecentStore[] }>) {
    const { t, enumLabel, formatDate } = useI18n();

    const summaryCards = [
        {
            label: t('platform.totalStores'),
            value: counts.total_stores,
            href: route('platform.stores.index'),
        },
        {
            label: t('platform.activeStores'),
            value: counts.active_stores,
            href: route('platform.stores.index'),
        },
        {
            label: t('platform.suspendedStores'),
            value: counts.suspended_stores,
            href: route('platform.stores.index'),
        },
        {
            label: t('platform.activeSubscriptions'),
            value: counts.active_subscriptions,
            href: route('platform.subscriptions.index'),
        },
        {
            label: t('platform.activeTrials'),
            value: counts.active_trials,
            href: route('platform.trials.index'),
        },
        {
            label: t('platform.totalProducts'),
            value: counts.total_products,
            href: route('platform.stores.index'),
        },
        {
            label: t('platform.totalOrders'),
            value: counts.total_orders,
            href: route('platform.stores.index'),
        },
        {
            label: t('platform.totalCustomers'),
            value: counts.total_customers,
            href: route('platform.stores.index'),
        },
        {
            label: t('platform.dashboard.cardActiveTemplates'),
            value: counts.active_templates,
            href: route('platform.templates.index'),
        },
        {
            label: t('platform.dashboard.cardActiveFeatures'),
            value: counts.active_features,
            href: route('platform.features.index'),
        },
    ];

    const quickActions = [
        {
            href: route('platform.stores.index'),
            title: t('platform.dashboard.actionManageStores'),
        },
        {
            href: route('platform.plans.index'),
            title: t('platform.dashboard.actionManagePlans'),
        },
        {
            href: route('platform.subscriptions.index'),
            title: t('platform.dashboard.actionManageSubscriptions'),
        },
        {
            href: route('platform.payments.index'),
            title: t('platform.dashboard.actionViewPayments'),
        },
        {
            href: route('platform.templates.index'),
            title: t('platform.dashboard.actionManageTemplates'),
        },
        {
            href: route('platform.features.index'),
            title: t('platform.dashboard.actionManageFeatures'),
        },
    ];

    return (
        <AuthenticatedLayout
            header={
                <PageHeader
                    title={t('platform.dashboard.title')}
                    subtitle={t('platform.dashboard.subtitle')}
                />
            }
        >
            <Head title={t('platform.dashboard.title')} />

            <div className="space-y-6">
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                    {summaryCards.map((card) => (
                        <Link
                            key={card.label}
                            href={card.href}
                            className="block rounded-public transition hover:opacity-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-public-primary"
                        >
                            <StatCard label={card.label} value={card.value} />
                        </Link>
                    ))}
                </div>

                <SectionCard title={t('platform.dashboard.quickActions')}>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {quickActions.map((action) => (
                            <ActionCard
                                key={action.href}
                                href={action.href}
                                title={action.title}
                            />
                        ))}
                    </div>
                </SectionCard>

                <SectionCard
                    title={t('platform.dashboard.recentStores')}
                    action={
                        <Link
                            href={route('platform.stores.index')}
                            className="text-sm font-medium text-public-primary hover:text-public-primary-hover"
                        >
                            {t('platform.dashboard.viewAllStores')}
                        </Link>
                    }
                >
                    {recent_stores.length === 0 ? (
                        <EmptyState
                            title={t('platform.dashboard.recentStoresEmpty')}
                        />
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-public-border text-sm">
                                <thead>
                                    <tr className="text-public-muted">
                                        <th className="px-3 py-2 text-start font-medium">
                                            {t('platform.dashboard.storeName')}
                                        </th>
                                        <th className="px-3 py-2 text-start font-medium">
                                            {t('common.owner')}
                                        </th>
                                        <th className="px-3 py-2 text-start font-medium">
                                            {t('common.status')}
                                        </th>
                                        <th className="px-3 py-2 text-start font-medium">
                                            {t('platform.dashboard.createdAt')}
                                        </th>
                                        <th className="px-3 py-2 text-start font-medium">
                                            {t('common.actions')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-public-border">
                                    {recent_stores.map((store) => (
                                        <tr key={store.id}>
                                            <td className="px-3 py-3">
                                                <div className="font-medium text-public-fg">
                                                    {store.name}
                                                </div>
                                                <div className="text-xs text-public-muted">
                                                    {store.slug}
                                                </div>
                                            </td>
                                            <td className="px-3 py-3 text-public-fg">
                                                {store.owner_email ??
                                                    store.owner_name ??
                                                    '—'}
                                            </td>
                                            <td className="px-3 py-3">
                                                {store.status
                                                    ? enumLabel(store.status)
                                                    : '—'}
                                            </td>
                                            <td className="px-3 py-3 text-public-muted">
                                                {store.created_at
                                                    ? formatDate(
                                                          store.created_at,
                                                      )
                                                    : '—'}
                                            </td>
                                            <td className="px-3 py-3">
                                                <Link
                                                    href={route(
                                                        'platform.stores.show',
                                                        store.id,
                                                    )}
                                                    className="font-medium text-public-primary hover:text-public-primary-hover"
                                                >
                                                    {t('common.open')}
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </SectionCard>
            </div>
        </AuthenticatedLayout>
    );
}
