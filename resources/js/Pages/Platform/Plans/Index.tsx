import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';

type PlanRow = {
    id: number;
    name: string;
    slug: string;
    status: string;
    price_minor: number;
    currency: string;
    billing_period: string;
    trial_days: number;
};

export default function Index({
    plans,
    status,
}: PageProps<{ plans: PlanRow[]; status?: string }>) {
    const { enumLabel, formatCurrency, t } = useI18n();

    const canEdit = (planStatus: string) => planStatus !== 'archived';
    const canPublish = (planStatus: string) =>
        planStatus === 'draft' || planStatus === 'hidden';
    const canHide = (planStatus: string) => planStatus === 'published';
    const canArchive = (planStatus: string) => planStatus !== 'archived';

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        {t('platform.subscriptionPlans')}
                    </h2>
                    <Link
                        href={route('platform.plans.create')}
                        className="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500"
                    >
                        {t('platform.plans.create')}
                    </Link>
                </div>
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
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.plan')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.status')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.price')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.actions')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {plans.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={4}
                                                className="px-4 py-8 text-center text-gray-500"
                                            >
                                                {t('platform.plans.empty')}
                                            </td>
                                        </tr>
                                    ) : (
                                        plans.map((plan) => (
                                            <tr key={plan.id}>
                                                <td className="px-4 py-3">
                                                    {plan.name}
                                                    <div className="text-xs text-gray-500">
                                                        {plan.slug} ·{' '}
                                                        {enumLabel(
                                                            plan.billing_period,
                                                        )}
                                                        {plan.trial_days > 0
                                                            ? ` · ${plan.trial_days}d trial`
                                                            : ''}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3">
                                                    {enumLabel(plan.status)}
                                                </td>
                                                <td className="px-4 py-3">
                                                    {formatCurrency(
                                                        plan.price_minor,
                                                        plan.currency,
                                                    )}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <div className="flex flex-wrap gap-x-3 gap-y-1">
                                                        {canEdit(
                                                            plan.status,
                                                        ) ? (
                                                            <Link
                                                                href={route(
                                                                    'platform.plans.edit',
                                                                    plan.id,
                                                                )}
                                                                className="text-indigo-600 hover:underline"
                                                            >
                                                                {t(
                                                                    'common.edit',
                                                                )}
                                                            </Link>
                                                        ) : null}
                                                        {canPublish(
                                                            plan.status,
                                                        ) ? (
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
                                                                {t(
                                                                    'common.publish',
                                                                )}
                                                            </button>
                                                        ) : null}
                                                        {canHide(
                                                            plan.status,
                                                        ) ? (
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
                                                                {t(
                                                                    'common.hide',
                                                                )}
                                                            </button>
                                                        ) : null}
                                                        {canArchive(
                                                            plan.status,
                                                        ) ? (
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
                                                                {t(
                                                                    'common.archive',
                                                                )}
                                                            </button>
                                                        ) : null}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
