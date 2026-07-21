import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import PrimaryButton from '@/Components/PrimaryButton';
import { PageProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';

type TrialPayload = {
    id: number;
    status: string;
    starts_at: string | null;
    ends_at: string | null;
    plan: { id: number; name: string } | null;
};

export default function Trial({
    trial,
    canManage,
    status,
}: PageProps<{
    trial: TrialPayload | null;
    canManage: boolean;
    status?: string;
}>) {
    const { enumLabel, formatDate, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('billing.trialStatus')}
                </h2>
            }
        >
            <Head title={t('billing.trialStatus')} />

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
                        {!trial && (
                            <p className="text-sm text-gray-500">
                                {t('billing.noTrial')}
                            </p>
                        )}
                        {trial && (
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <dt className="text-sm text-gray-500">
                                        {t('common.status')}
                                    </dt>
                                    <dd className="font-medium">
                                        {enumLabel(trial.status)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-sm text-gray-500">
                                        {t('billing.plan')}
                                    </dt>
                                    <dd className="font-medium">
                                        {trial.plan?.name ?? 'Platform pack'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-sm text-gray-500">
                                        {t('billing.starts')}
                                    </dt>
                                    <dd className="font-medium">
                                        {formatDate(trial.starts_at)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-sm text-gray-500">
                                        {t('billing.ends')}
                                    </dt>
                                    <dd className="font-medium">
                                        {formatDate(trial.ends_at)}
                                    </dd>
                                </div>
                            </dl>
                        )}
                    </div>

                    {canManage && (
                        <div className="flex flex-wrap gap-3">
                            {!trial && (
                                <PrimaryButton
                                    type="button"
                                    onClick={() =>
                                        router.post(
                                            route('store.billing.trial.start'),
                                        )
                                    }
                                >
                                    {t('billing.startTrial')}
                                </PrimaryButton>
                            )}
                            {trial && trial.status === 'active' && (
                                <button
                                    type="button"
                                    className="text-red-600 hover:underline"
                                    onClick={() =>
                                        router.post(
                                            route(
                                                'store.billing.trial.cancel',
                                            ),
                                            { trial_id: trial.id },
                                        )
                                    }
                                >
                                    {t('billing.cancelTrial')}
                                </button>
                            )}
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
