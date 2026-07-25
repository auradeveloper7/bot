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
    status: string | null;
    payer_name: string | null;
    awaiting_review_at: string | null;
};

const statusBadgeClass: Record<string, string> = {
    awaiting_review: 'bg-amber-100 text-amber-900',
    pending: 'bg-gray-100 text-gray-800',
    succeeded: 'bg-green-100 text-green-800',
    failed: 'bg-red-100 text-red-800',
    processing: 'bg-blue-100 text-blue-800',
    cancelled: 'bg-gray-100 text-gray-600',
    expired: 'bg-gray-100 text-gray-600',
};

export default function Index({
    payments,
    status,
}: PageProps<{ payments: Row[]; status?: string }>) {
    const { enumLabel, formatCurrency, formatDate, t } = useI18n();

    const display = (value: string | null | undefined) =>
        value && value.trim() !== '' ? value : t('common.notRecorded');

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
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.reference')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.store')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.purpose')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.amount')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.status')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('platform.payerName')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('platform.awaitingReviewAt')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.actions')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {payments.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={8}
                                                className="px-4 py-8 text-center text-gray-500"
                                            >
                                                {t(
                                                    'platform.noPaymentsAwaitingReview',
                                                )}
                                            </td>
                                        </tr>
                                    ) : (
                                        payments.map((row) => (
                                            <tr key={row.id}>
                                                <td className="px-4 py-3">
                                                    <span dir="ltr">
                                                        {row.public_reference}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3">
                                                    {display(row.store_name)}
                                                </td>
                                                <td className="px-4 py-3">
                                                    {enumLabel(row.purpose)}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <span dir="ltr">
                                                        {formatCurrency(
                                                            row.amount_minor,
                                                            row.currency,
                                                        )}
                                                    </span>
                                                    <div className="text-xs text-gray-500">
                                                        {row.currency}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <span
                                                        className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                                            statusBadgeClass[
                                                                row.status ?? ''
                                                            ] ??
                                                            'bg-gray-100 text-gray-800'
                                                        }`}
                                                    >
                                                        {enumLabel(
                                                            row.status ?? '',
                                                        )}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3">
                                                    {display(row.payer_name)}
                                                </td>
                                                <td className="px-4 py-3">
                                                    {row.awaiting_review_at
                                                        ? formatDate(
                                                              row.awaiting_review_at,
                                                          )
                                                        : t(
                                                              'common.notRecorded',
                                                          )}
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
