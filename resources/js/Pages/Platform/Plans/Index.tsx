import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, router } from '@inertiajs/react';

type PlanRow = {
    id: number;
    name: string;
    slug: string;
    status: string;
    price_minor: number;
    currency: string;
    billing_period: string;
};

export default function Index({
    plans,
    status,
}: PageProps<{ plans: PlanRow[]; status?: string }>) {
    const { enumLabel, formatCurrency, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('platform.subscriptionPlans')}
                </h2>
            }
        >
            <Head title={t('platform.subscriptionPlans')} />
            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <PlatformNav />
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left">{t('common.plan')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.status')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.price')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {plans.map((plan) => (
                                    <tr key={plan.id}>
                                        <td className="px-4 py-3">
                                            {plan.name}
                                            <div className="text-xs text-gray-500">
                                                {plan.slug} · {enumLabel(plan.billing_period)}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">{enumLabel(plan.status)}</td>
                                        <td className="px-4 py-3">
                                            {formatCurrency(plan.price_minor, plan.currency)}
                                        </td>
                                        <td className="px-4 py-3 space-x-2">
                                            <button
                                                type="button"
                                                className="text-indigo-600 hover:underline"
                                                onClick={() =>
                                                    router.post(
                                                        route(
                                                            'platform.plans.publish',
                                                            plan.id,
                                                        ),
                                                    )
                                                }
                                            >
                                                {t('common.publish')}
                                            </button>
                                            <button
                                                type="button"
                                                className="text-indigo-600 hover:underline"
                                                onClick={() =>
                                                    router.post(
                                                        route(
                                                            'platform.plans.hide',
                                                            plan.id,
                                                        ),
                                                    )
                                                }
                                            >
                                                {t('common.hide')}
                                            </button>
                                            <button
                                                type="button"
                                                className="text-red-600 hover:underline"
                                                onClick={() =>
                                                    router.post(
                                                        route(
                                                            'platform.plans.archive',
                                                            plan.id,
                                                        ),
                                                    )
                                                }
                                            >
                                                {t('common.archive')}
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
