import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type PaymentPayload = {
    id: number;
    public_reference: string;
    purpose: string;
    method: string;
    status: string;
    amount_minor: number;
    currency: string;
    has_receipt: boolean;
    failure_reason: string | null;
    evidence_meta: {
        payer_name?: string;
        transfer_reference?: string;
        transferred_at?: string;
        receipt_original_name?: string;
    } | null;
};

export default function Show({
    payment,
    store_name,
    status,
}: PageProps<{
    payment: PaymentPayload;
    store_name: string | null;
    status?: string;
}>) {
    const { enumLabel, formatCurrency, formatDate, t } = useI18n();
    const rejectForm = useForm({ reason: '' });

    const approve = () => {
        router.post(route('platform.payments.approve', payment.id));
    };

    const reject = (e: FormEvent) => {
        e.preventDefault();
        rejectForm.post(route('platform.payments.reject', payment.id));
    };

    const awaiting = payment.status === 'awaiting_review';

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('platform.manualPaymentReview')}
                </h2>
            }
        >
            <Head title={`${t('common.review')} ${payment.public_reference}`} />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    <PlatformNav />
                    <Link
                        href={route('platform.payments.index')}
                        className="text-sm text-indigo-600 hover:underline"
                    >
                        {t('platform.backToReviewQueue')}
                    </Link>
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        <dl className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('common.reference')}
                                </dt>
                                <dd className="font-medium">
                                    {payment.public_reference}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">{t('common.store')}</dt>
                                <dd className="font-medium">{store_name}</dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">{t('common.status')}</dt>
                                <dd className="font-medium">{enumLabel(payment.status)}</dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">{t('common.amount')}</dt>
                                <dd className="font-medium">
                                    {formatCurrency(payment.amount_minor, payment.currency)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('platform.payerName')}
                                </dt>
                                <dd className="font-medium">
                                    {payment.evidence_meta?.payer_name ?? '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('platform.transferRef')}
                                </dt>
                                <dd className="font-medium">
                                    {payment.evidence_meta?.transfer_reference ??
                                        '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('platform.transferredAt')}
                                </dt>
                                <dd className="font-medium">
                                    {formatDate(payment.evidence_meta?.transferred_at ?? null)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">{t('platform.receipt')}</dt>
                                <dd className="font-medium">
                                    {payment.has_receipt ? (
                                        <a
                                            href={route(
                                                'platform.payments.receipt',
                                                payment.id,
                                            )}
                                            className="text-indigo-600 hover:underline"
                                        >
                                            {t('common.download')}
                                        </a>
                                    ) : (
                                        '—'
                                    )}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    {awaiting && (
                        <div className="space-y-4 bg-white p-6 shadow sm:rounded-lg">
                            <button
                                type="button"
                                onClick={approve}
                                className="rounded-md bg-green-700 px-4 py-2 text-sm text-white"
                            >
                                {t('common.approve')}
                            </button>
                            <form onSubmit={reject} className="space-y-3">
                                <label className="block text-sm font-medium text-gray-700">
                                    {t('platform.rejectReason')}
                                </label>
                                <input
                                    type="text"
                                    className="w-full rounded-md border-gray-300 shadow-sm"
                                    value={rejectForm.data.reason}
                                    onChange={(e) =>
                                        rejectForm.setData(
                                            'reason',
                                            e.target.value,
                                        )
                                    }
                                />
                                <button
                                    type="submit"
                                    className="rounded-md bg-red-700 px-4 py-2 text-sm text-white"
                                >
                                    {t('common.reject')}
                                </button>
                            </form>
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
