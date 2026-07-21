import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import PrimaryButton from '@/Components/PrimaryButton';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type StorePayload = {
    id: number;
    name: string;
    slug: string;
    status: string;
    owner: { id: number; name: string; email: string } | null;
};

type FeatureOpt = { id: number; name: string; key: string; status: string };

export default function Show({
    store,
    subscriptions,
    trials,
    entitlements,
    statuses,
    features,
    status,
}: PageProps<{
    store: StorePayload;
    subscriptions: { id: number; status: string; plan: { name: string } | null }[];
    trials: { id: number; status: string }[];
    entitlements: { id: number; entitlement_key: string; status: string; type: string }[];
    statuses: string[];
    features: FeatureOpt[];
    status?: string;
}>) {
    const { enumLabel, t } = useI18n();
    const statusForm = useForm({ status: store.status });
    const giftForm = useForm({ feature_id: features[0]?.id?.toString() ?? '' });

    const submitStatus = (e: FormEvent) => {
        e.preventDefault();
        statusForm.post(route('platform.stores.status', store.id));
    };

    const submitGift = (e: FormEvent) => {
        e.preventDefault();
        giftForm.post(route('platform.stores.gift-entitlement', store.id));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('platform.storeDetails')} - {store.name}
                </h2>
            }
        >
            <Head title={`${t('platform.storeDetails')} ${store.name}`} />
            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <PlatformNav />
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}

                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        <dl className="grid gap-3 sm:grid-cols-2 text-sm">
                            <div>
                                <dt className="text-gray-500">{t('common.slug')}</dt>
                                <dd>{store.slug}</dd>
                            </div>
                            <div>
                                <dt className="text-gray-500">{t('common.owner')}</dt>
                                <dd>{store.owner?.email ?? '—'}</dd>
                            </div>
                        </dl>
                    </div>

                    <form
                        onSubmit={submitStatus}
                        className="flex flex-wrap items-end gap-3 bg-white p-4 shadow sm:rounded-lg"
                    >
                        <div>
                            <label className="block text-sm text-gray-600">
                                {t('common.status')}
                            </label>
                            <select
                                className="mt-1 rounded-md border-gray-300 text-sm"
                                value={statusForm.data.status}
                                onChange={(e) =>
                                    statusForm.setData('status', e.target.value)
                                }
                            >
                                {statuses.map((s) => (
                                    <option key={s} value={s}>
                                        {enumLabel(s)}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <PrimaryButton disabled={statusForm.processing}>
                            {t('platform.updateStatus')}
                        </PrimaryButton>
                        <PrimaryButton
                            type="button"
                            onClick={() =>
                                router.post(
                                    route('platform.stores.trial-reset', store.id),
                                )
                            }
                        >
                            {t('platform.resetTrialEligibility')}
                        </PrimaryButton>
                    </form>

                    <form
                        onSubmit={submitGift}
                        className="flex flex-wrap items-end gap-3 bg-white p-4 shadow sm:rounded-lg"
                    >
                        <div>
                            <label className="block text-sm text-gray-600">
                                {t('platform.giftFeatureEntitlement')}
                            </label>
                            <select
                                className="mt-1 rounded-md border-gray-300 text-sm"
                                value={giftForm.data.feature_id}
                                onChange={(e) =>
                                    giftForm.setData('feature_id', e.target.value)
                                }
                            >
                                {features.map((f) => (
                                    <option key={f.id} value={f.id}>
                                        {f.name} ({f.key})
                                    </option>
                                ))}
                            </select>
                        </div>
                        <PrimaryButton disabled={giftForm.processing}>
                            {t('platform.giftEntitlement')}
                        </PrimaryButton>
                    </form>

                    <Section title={t('platform.storeSubscriptions')}>
                        {subscriptions.map((s) => (
                            <div
                                key={s.id}
                                className="flex items-center justify-between border-b py-2 text-sm"
                            >
                                <span>
                                    #{s.id} {s.plan?.name ?? ''} - {enumLabel(s.status)}
                                </span>
                                {s.status === 'pending' && (
                                    <button
                                        type="button"
                                        className="text-indigo-600 hover:underline"
                                        onClick={() =>
                                            router.post(
                                                route(
                                                    'platform.stores.activate-subscription',
                                                    store.id,
                                                ),
                                                { subscription_id: s.id },
                                            )
                                        }
                                    >
                                        {t('common.activate')}
                                    </button>
                                )}
                            </div>
                        ))}
                    </Section>

                    <Section title={t('platform.storeTrials')}>
                        {trials.map((t) => (
                            <div key={t.id} className="border-b py-2 text-sm">
                                #{t.id} - {enumLabel(t.status)}
                            </div>
                        ))}
                    </Section>

                    <Section title={t('platform.storeEntitlements')}>
                        {entitlements.map((e) => (
                            <div key={e.id} className="border-b py-2 text-sm">
                                {e.entitlement_key} · {enumLabel(e.type)} · {enumLabel(e.status)}
                            </div>
                        ))}
                    </Section>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function Section({
    title,
    children,
}: {
    title: string;
    children: React.ReactNode;
}) {
    return (
        <div className="bg-white p-4 shadow sm:rounded-lg">
            <h3 className="mb-2 font-medium">{title}</h3>
            {children}
        </div>
    );
}
