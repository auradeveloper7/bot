import PrimaryButton from '@/Components/PrimaryButton';
import OwnerLayout from '@/Layouts/OwnerLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';

type PlanRow = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    billing_period: string;
    price_minor: number;
    currency: string;
    trial_days: number;
};

export default function Plans({
    storeName,
    ownerName,
    plans,
    canSelect,
    status,
}: PageProps<{
    storeName: string;
    ownerName: string;
    plans: PlanRow[];
    canSelect: boolean;
    status?: string;
}>) {
    const { enumLabel, formatCurrency, t } = useI18n();

    return (
        <OwnerLayout storeName={storeName} ownerName={ownerName}>
            <Head title={t('billing.plansTitle')} />

            <div className="space-y-6">
                <div>
                    <h1 className="text-xl font-bold text-public-fg sm:text-2xl">
                        {t('billing.plansTitle')}
                    </h1>
                </div>

                {status && (
                    <div className="rounded-xl bg-public-success-soft px-3 py-2 text-sm text-public-success">
                        {status}
                    </div>
                )}

                <div className="flex flex-wrap gap-4 text-sm">
                    <Link
                        href={route('store.billing.subscription')}
                        className="font-medium text-public-primary hover:underline"
                    >
                        {t('billing.currentSubscription')}
                    </Link>
                    <Link
                        href={route('store.billing.trial')}
                        className="font-medium text-public-primary hover:underline"
                    >
                        {t('billing.trialStatus')}
                    </Link>
                </div>

                <div className="overflow-hidden rounded-2xl border border-public-border bg-public-elevated shadow-public-sm">
                    <table className="min-w-full divide-y divide-public-border text-sm">
                        <thead className="bg-public-overlay/40">
                            <tr>
                                <th className="px-4 py-3 text-start font-medium text-public-muted">
                                    {t('billing.plan')}
                                </th>
                                <th className="px-4 py-3 text-start font-medium text-public-muted">
                                    {t('billing.period')}
                                </th>
                                <th className="px-4 py-3 text-start font-medium text-public-muted">
                                    {t('common.price')}
                                </th>
                                <th className="px-4 py-3 text-start font-medium text-public-muted">
                                    {t('billing.trialDays')}
                                </th>
                                <th className="px-4 py-3 text-start font-medium text-public-muted">
                                    {t('common.actions')}
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-public-border">
                            {plans.map((plan) => (
                                <tr key={plan.id}>
                                    <td className="px-4 py-3">
                                        <div className="font-medium text-public-fg">
                                            {plan.name}
                                        </div>
                                        <div className="text-xs text-public-muted">
                                            {plan.description}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3">
                                        {enumLabel(plan.billing_period)}
                                    </td>
                                    <td className="px-4 py-3">
                                        {formatCurrency(
                                            plan.price_minor,
                                            plan.currency,
                                        )}
                                    </td>
                                    <td className="px-4 py-3">
                                        {plan.trial_days}
                                    </td>
                                    <td className="px-4 py-3">
                                        {canSelect && (
                                            <PrimaryButton
                                                type="button"
                                                onClick={() =>
                                                    router.post(
                                                        route(
                                                            'store.billing.plans.select',
                                                        ),
                                                        {
                                                            plan_id: plan.id,
                                                        },
                                                    )
                                                }
                                            >
                                                {t('billing.selectPlan')}
                                            </PrimaryButton>
                                        )}
                                    </td>
                                </tr>
                            ))}
                            {plans.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-6 text-center text-public-muted"
                                    >
                                        {t('billing.noPlans')}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <p className="text-xs text-public-muted">
                    {t('billing.planNote')}
                </p>
            </div>
        </OwnerLayout>
    );
}
