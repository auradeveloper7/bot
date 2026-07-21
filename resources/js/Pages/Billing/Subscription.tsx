import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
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
    subscription,
    canManage,
    status,
}: PageProps<{
    subscription: SubscriptionPayload | null;
    canManage: boolean;
    status?: string;
}>) {
    const { enumLabel, formatDate, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('billing.subscriptionTitle')}
                </h2>
            }
        >
            <Head title={t('billing.subscriptionTitle')} />

            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}

                    <Link
                        href={route('store.billing.plans')}
                        className="text-sm text-indigo-600 hover:underline"
                    >
                        {t('billing.browsePlans')}
                    </Link>

                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        {!subscription && (
                            <p className="text-sm text-gray-500">
                                {t('billing.noSubscription')}
                            </p>
                        )}
                        {subscription && (
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <dt className="text-sm text-gray-500">
                                        {t('common.status')}
                                    </dt>
                                    <dd className="font-medium">
                                        {enumLabel(subscription.status)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-sm text-gray-500">
                                        {t('billing.plan')}
                                    </dt>
                                    <dd className="font-medium">
                                        {subscription.plan?.name ?? '—'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-sm text-gray-500">
                                        {t('billing.starts')}
                                    </dt>
                                    <dd className="font-medium">
                                        {formatDate(subscription.starts_at)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-sm text-gray-500">
                                        {t('billing.ends')}
                                    </dt>
                                    <dd className="font-medium">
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
                                className="text-red-600 hover:underline"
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
            </div>
        </AuthenticatedLayout>
    );
}
