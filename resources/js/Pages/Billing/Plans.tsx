import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import PrimaryButton from '@/Components/PrimaryButton';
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
    plans,
    canSelect,
    status,
}: PageProps<{
    plans: PlanRow[];
    canSelect: boolean;
    status?: string;
}>) {
    const { enumLabel, formatCurrency, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('billing.plansTitle')}
                </h2>
            }
        >
            <Head title={t('billing.plansTitle')} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}

                    <div className="flex gap-4 text-sm">
                        <Link
                            href={route('store.billing.subscription')}
                            className="text-indigo-600 hover:underline"
                        >
                            {t('billing.currentSubscription')}
                        </Link>
                        <Link
                            href={route('store.billing.trial')}
                            className="text-indigo-600 hover:underline"
                        >
                            {t('billing.trialStatus')}
                        </Link>
                    </div>

                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('billing.plan')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('billing.period')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.price')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('billing.trialDays')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.actions')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {plans.map((plan) => (
                                    <tr key={plan.id}>
                                        <td className="px-4 py-3">
                                            <div className="font-medium">
                                                {plan.name}
                                            </div>
                                            <div className="text-xs text-gray-500">
                                                {plan.description}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {enumLabel(plan.billing_period)}
                                        </td>
                                        <td className="px-4 py-3">
                                            {formatCurrency(plan.price_minor, plan.currency)}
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
                                                                plan_id:
                                                                    plan.id,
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
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            {t('billing.noPlans')}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <p className="text-xs text-gray-500">
                        {t('billing.planNote')}
                    </p>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
