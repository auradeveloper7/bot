import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type Reward = {
    id: number;
    side: string;
    target: string;
    target_key: string;
    status: string;
};

type ReferralRow = {
    id: number;
    status: string;
    code: string | null;
    referrer_user_id: number;
    referred_user_id: number;
    completed_at: string | null;
    rewarded_at: string | null;
    rewards: Reward[];
};

export default function History({
    referrals,
    status,
}: PageProps<{
    referrals: ReferralRow[];
    can_manage: boolean;
    status?: string;
}>) {
    const { enumLabel, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('referrals.historyTitle')}
                </h2>
            }
        >
            <Head title={t('referrals.historyTitle')} />
            <div className="py-12">
                <div className="mx-auto max-w-4xl space-y-4 sm:px-6 lg:px-8">
                    <div className="flex gap-4 text-sm">
                        <Link
                            href={route('store.referrals.settings')}
                            className="text-gray-600 hover:text-gray-900"
                        >
                            {t('referrals.settings')}
                        </Link>
                        <Link
                            href={route('store.referrals.rewards')}
                            className="text-gray-600 hover:text-gray-900"
                        >
                            {t('referrals.rewards')}
                        </Link>
                        <Link
                            href={route('store.referrals.history')}
                            className="font-medium text-indigo-600"
                        >
                            {t('referrals.history')}
                        </Link>
                    </div>
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-2 text-left">ID</th>
                                    <th className="px-4 py-2 text-left">
                                        {t('common.status')}
                                    </th>
                                    <th className="px-4 py-2 text-left">{t('referrals.code')}</th>
                                    <th className="px-4 py-2 text-left">
                                        {t('referrals.referrer')}
                                    </th>
                                    <th className="px-4 py-2 text-left">
                                        {t('referrals.referred')}
                                    </th>
                                    <th className="px-4 py-2 text-left">
                                        {t('referrals.rewards')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {referrals.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            {t('referrals.noReferrals')}
                                        </td>
                                    </tr>
                                )}
                                {referrals.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-4 py-2">{row.id}</td>
                                        <td className="px-4 py-2">
                                            {enumLabel(row.status)}
                                        </td>
                                        <td className="px-4 py-2">
                                            {row.code ?? '—'}
                                        </td>
                                        <td className="px-4 py-2">
                                            {row.referrer_user_id}
                                        </td>
                                        <td className="px-4 py-2">
                                            {row.referred_user_id}
                                        </td>
                                        <td className="px-4 py-2">
                                            {row.rewards
                                                .map(
                                                    (r) =>
                                                        `${enumLabel(r.side)}:${enumLabel(r.status)}`,
                                                )
                                                .join(', ') || '—'}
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
