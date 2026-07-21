import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type Row = {
    id: number;
    public_reference: string;
    purpose: string;
    amount_minor: number;
    currency: string;
    store_name: string | null;
    payer_name: string | null;
    awaiting_review_at: string | null;
};

export default function Index({
    payments,
    status,
}: PageProps<{ payments: Row[]; status?: string }>) {
    const { enumLabel, formatCurrency, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('platform.manualPaymentReview')}
                </h2>
            }
        >
            <Head title={t('platform.manualPaymentReview')} />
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
                                    <th className="px-4 py-3 text-left">{t('common.reference')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.store')}</th>
                                    <th className="px-4 py-3 text-left">
                                        {t('common.purpose')}
                                    </th>
                                    <th className="px-4 py-3 text-left">
                                        {t('common.amount')}
                                    </th>
                                    <th className="px-4 py-3 text-left">
                                        {t('platform.payerName')}
                                    </th>
                                    <th className="px-4 py-3 text-left">
                                        {t('common.actions')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {payments.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-4 py-3">
                                            {row.public_reference}
                                        </td>
                                        <td className="px-4 py-3">
                                            {row.store_name}
                                        </td>
                                        <td className="px-4 py-3">
                                            {enumLabel(row.purpose)}
                                        </td>
                                        <td className="px-4 py-3">
                                            {formatCurrency(row.amount_minor, row.currency)}
                                        </td>
                                        <td className="px-4 py-3">
                                            {row.payer_name ?? '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={route(
                                                    'platform.payments.show',
                                                    row.id,
                                                )}
                                                className="text-indigo-600 hover:underline"
                                            >
                                                {t('common.review')}
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                                {payments.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            {t('platform.noPaymentsAwaitingReview')}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
