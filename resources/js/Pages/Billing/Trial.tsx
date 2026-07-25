import PrimaryButton from '@/Components/PrimaryButton';
import OwnerLayout from '@/Layouts/OwnerLayout';
import { useI18n } from '@/i18n';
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
    storeName,
    ownerName,
    trial,
    canManage,
    status,
}: PageProps<{
    storeName: string;
    ownerName: string;
    trial: TrialPayload | null;
    canManage: boolean;
    status?: string;
}>) {
    const { enumLabel, formatDate, t } = useI18n();

    return (
        <OwnerLayout storeName={storeName} ownerName={ownerName}>
            <Head title={t('billing.trialStatus')} />

            <div className="space-y-6">
                <div>
                    <h1 className="text-xl font-bold text-public-fg sm:text-2xl">
                        {t('billing.trialStatus')}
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
                    {!trial && (
                        <p className="text-sm text-public-muted">
                            {t('billing.noTrial')}
                        </p>
                    )}
                    {trial && (
                        <dl className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt className="text-sm text-public-muted">
                                    {t('common.status')}
                                </dt>
                                <dd className="font-medium text-public-fg">
                                    {enumLabel(trial.status)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-public-muted">
                                    {t('billing.plan')}
                                </dt>
                                <dd className="font-medium text-public-fg">
                                    {trial.plan?.name ?? 'Platform pack'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-public-muted">
                                    {t('billing.starts')}
                                </dt>
                                <dd className="font-medium text-public-fg">
                                    {formatDate(trial.starts_at)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-public-muted">
                                    {t('billing.ends')}
                                </dt>
                                <dd className="font-medium text-public-fg">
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
                                className="text-public-danger hover:underline"
                                onClick={() =>
                                    router.post(
                                        route('store.billing.trial.cancel'),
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
        </OwnerLayout>
    );
}
