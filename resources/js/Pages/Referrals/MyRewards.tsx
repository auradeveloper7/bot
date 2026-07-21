import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type Reward = {
    id: number;
    reward_key: string;
    reward_type: string;
    status: string;
    starts_at: string | null;
    ends_at: string | null;
};

export default function MyRewards({
    store,
    rewards,
}: PageProps<{
    store: { id: number; name: string; slug: string };
    rewards: Reward[];
}>) {
    const { enumLabel, formatDate, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('referrals.myRewardsTitle')} - {store.name}
                </h2>
            }
        >
            <Head title={t('referrals.myRewardsTitle')} />
            <div className="py-12">
                <div className="mx-auto max-w-lg space-y-4 sm:px-6 lg:px-8">
                    <Link
                        href={route('customer.referrals.show', store.id)}
                        className="text-sm text-gray-600 hover:text-gray-900"
                    >
                        {t('referrals.backToReferral')}
                    </Link>
                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-2 text-left">{t('common.type')}</th>
                                    <th className="px-4 py-2 text-left">{t('common.key')}</th>
                                    <th className="px-4 py-2 text-left">
                                        {t('common.status')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {rewards.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={3}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            {t('referrals.noRewards')}
                                        </td>
                                    </tr>
                                )}
                                {rewards.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-4 py-2">
                                            {enumLabel(row.reward_type)}
                                        </td>
                                        <td className="px-4 py-2">
                                            {row.reward_key}
                                        </td>
                                        <td className="px-4 py-2">
                                            {enumLabel(row.status)}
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
