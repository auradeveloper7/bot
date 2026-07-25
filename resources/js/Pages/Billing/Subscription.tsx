import OwnerLayout from '@/Layouts/OwnerLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';

type SubscriptionPayload = {
    id: number;
    status: string;
    starts_at: string | null;
    ends_at: string | null;
    plan: {
        id: number;
        name: string;
        slug: string;
        price_minor: number;
        currency: string;
        billing_period: string;
    } | null;
};

export default function Subscription({
    storeName,
    ownerName,
    subscription,
    canManage,
    status,
}: PageProps<{
    storeName: string;
    ownerName: string;
    subscription: SubscriptionPayload | null;
    canManage: boolean;
    status?: string;
}>) {
    const { enumLabel, formatDate, t } = useI18n();

    return (
        <OwnerLayout storeName={storeName} ownerName={ownerName}>
            <Head title={t('billing.subscriptionTitle')} />

            <div className="space-y-6">
                <div>
                    <h1 className="text-xl font-bold text-public-fg sm:text-2xl">
                        {t('billing.subscriptionTitle')}
                    </h1>
                </div>

                {status && (
                    <div className="rounded-xl bg-public-success-soft px-3 py-2 text-sm text-public-success">
                        {status}
                    </div>
                )}

                <Link
                    href={route('store.billing.plans')}
                    className="text-sm font-medium text-public-primary hover:underline"
                >
                    {t('billing.browsePlans')}
                </Link>

                <div className="rounded-2xl border border-public-border bg-public-elevated p-6 shadow-public-sm">
                    {!subscription && (
                        <p className="text-sm text-public-muted">
                            {t('billing.noSubscription')}
                        </p>
                    )}
                    {subscription && (
                        <dl className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt className="text-sm text-public-muted">
                                    {t('common.status')}
                                </dt>
                                <dd className="font-medium text-public-fg">
                                    {enumLabel(subscription.status)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-public-muted">
                                    {t('billing.plan')}
                                </dt>
                                <dd className="font-medium text-public-fg">
                                    {subscription.plan?.name ?? '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-public-muted">
                                    {t('billing.starts')}
                                </dt>
                                <dd className="font-medium text-public-fg">
                                    {formatDate(subscription.starts_at)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-public-muted">
                                    {t('billing.ends')}
                                </dt>
                                <dd className="font-medium text-public-fg">
                                    {formatDate(subscription.ends_at)}
                                </dd>
                            </div>
                        </dl>
                    )}
                </div>

                {canManage &&
                    subscription &&
                    (subscription.status === 'active' ||
                        subscription.status === 'pending' ||
                        subscription.status === 'suspended') && (
                        <button
                            type="button"
                            className="text-public-danger hover:underline"
                            onClick={() =>
                                router.post(
                                    route(
                                        'store.billing.subscription.cancel',
                                    ),
                                    {
                                        subscription_id: subscription.id,
                                    },
                                )
                            }
                        >
                            {t('billing.cancelSubscription')}
                        </button>
                    )}
            </div>
        </OwnerLayout>
    );
}
