import PageHeader from '@/Components/App/PageHeader';
import StatCard from '@/Components/App/StatCard';
import PublicButton from '@/Components/Public/PublicButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { Head, Link } from '@inertiajs/react';

function SectionLabel({ children }: { children: React.ReactNode }) {
    return (
        <h2 className="mb-2 text-xs font-medium uppercase tracking-wide text-public-muted">
            {children}
        </h2>
    );
}

export default function Dashboard() {
    const { t } = useI18n();

    return (
        <AuthenticatedLayout
            header={
                <PageHeader
                    title={t('app.storeHome.title')}
                    subtitle={t('app.storeHome.subtitle')}
                />
            }
        >
            <Head title={t('app.storeHome.title')} />

            <div className="space-y-5">
                <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    <StatCard
                        compact
                        label={t('app.storeHome.storeStatus')}
                        value={t('app.storeHome.statusActive')}
                    />
                    <StatCard
                        compact
                        label={t('app.storeHome.todaySales')}
                        value="—"
                    />
                    <StatCard
                        compact
                        label={t('app.storeHome.newOrders')}
                        value="0"
                    />
                    <StatCard
                        compact
                        label={t('app.storeHome.productCount')}
                        value="0"
                    />
                </div>

                <PublicButton
                    href={route('store.products.create')}
                    className="min-h-10 w-full sm:w-auto"
                >
                    {t('app.storeHome.addProduct')}
                </PublicButton>

                <section>
                    <SectionLabel>{t('app.storeHome.recentActivity')}</SectionLabel>
                    <div className="overflow-hidden rounded-public border border-public-border bg-public-elevated">
                        <p className="px-4 py-3 text-sm text-public-muted">
                            {t('app.storeHome.noRecentActivity')}
                        </p>
                        <div className="border-t border-public-border px-4 py-2.5">
                            <Link
                                href={route('store.orders.index')}
                                className="text-sm font-medium text-public-primary hover:text-public-primary-hover"
                            >
                                {t('app.storeHome.viewAllOrders')}
                            </Link>
                        </div>
                    </div>
                </section>

                <section>
                    <SectionLabel>{t('app.storeHome.notifications')}</SectionLabel>
                    <div className="rounded-public border border-public-border bg-public-elevated px-4 py-3">
                        <p className="text-sm font-medium text-public-fg">
                            {t('app.storeHome.everythingGood')}
                        </p>
                        <p className="mt-0.5 text-sm text-public-muted">
                            {t('app.storeHome.storeReady')}
                        </p>
                    </div>
                </section>
            </div>
        </AuthenticatedLayout>
    );
}
