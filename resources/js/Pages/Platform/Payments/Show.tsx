import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import InputError from '@/Components/InputError';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type PaymentPayload = {
    id: number;
    public_reference: string;
    purpose: string | null;
    method: string | null;
    status: string | null;
    amount_minor: number;
    currency: string;
    has_receipt: boolean;
    gateway_reference: string | null;
    failure_reason: string | null;
    created_at: string | null;
    awaiting_review_at: string | null;
    reviewed_at: string | null;
    evidence_meta: {
        payer_name?: string;
        transfer_reference?: string;
        transferred_at?: string;
        receipt_original_name?: string;
    } | null;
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
    const [approving, setApproving] = useState(false);

    const display = (value: string | null | undefined) =>
        value && value.trim() !== '' ? value : t('common.notRecorded');

    const displayDate = (value: string | null | undefined) =>
        value ? formatDate(value) : t('common.notRecorded');

    const busy = approving || rejectForm.processing;
    const awaiting = payment.status === 'awaiting_review';

    const approve = () => {
        if (busy) {
            return;
        }
        if (!window.confirm(t('platform.payments.approveConfirm'))) {
            return;
        }
        router.post(
            route('platform.payments.approve', payment.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setApproving(true),
                onFinish: () => setApproving(false),
            },
        );
    };

    const reject = (e: FormEvent) => {
        e.preventDefault();
        if (busy) {
            return;
        }
        rejectForm.post(route('platform.payments.reject', payment.id), {
            preserveScroll: true,
        });
    };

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
                    <div className="bg-white p-5 shadow sm:rounded-lg sm:p-6">
                        <dl className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('common.reference')}
                                </dt>
                                <dd className="font-medium" dir="ltr">
                                    {payment.public_reference}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('common.store')}
                                </dt>
                                <dd className="font-medium">
                                    {display(store_name)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('common.purpose')}
                                </dt>
                                <dd className="font-medium">
                                    {enumLabel(payment.purpose ?? '')}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('common.method')}
                                </dt>
                                <dd className="font-medium">
                                    {enumLabel(payment.method ?? '')}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('common.status')}
                                </dt>
                                <dd className="font-medium">
                                    <span
                                        className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                            statusBadgeClass[
                                                payment.status ?? ''
                                            ] ?? 'bg-gray-100 text-gray-800'
                                        }`}
                                    >
                                        {enumLabel(payment.status ?? '')}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('common.amount')}
                                </dt>
                                <dd className="font-medium" dir="ltr">
                                    {formatCurrency(
                                        payment.amount_minor,
                                        payment.currency,
                                    )}
                                    <span className="ms-2 text-xs text-gray-500">
                                        {payment.currency}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('platform.dashboard.createdAt')}
                                </dt>
                                <dd className="font-medium">
                                    {displayDate(payment.created_at)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('platform.awaitingReviewAt')}
                                </dt>
                                <dd className="font-medium">
                                    {displayDate(payment.awaiting_review_at)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('platform.reviewedAt')}
                                </dt>
                                <dd className="font-medium">
                                    {displayDate(payment.reviewed_at)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('platform.gatewayReference')}
                                </dt>
                                <dd className="font-medium" dir="ltr">
                                    {display(payment.gateway_reference)}
                                </dd>
                            </div>
                            <div className="sm:col-span-2">
                                <dt className="text-sm text-gray-500">
                                    {t('platform.failureReason')}
                                </dt>
                                <dd className="font-medium">
                                    {display(payment.failure_reason)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('platform.payerName')}
                                </dt>
                                <dd className="font-medium">
                                    {display(
                                        payment.evidence_meta?.payer_name,
                                    )}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('platform.transferRef')}
                                </dt>
                                <dd className="font-medium" dir="ltr">
                                    {display(
                                        payment.evidence_meta
                                            ?.transfer_reference,
                                    )}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('platform.transferredAt')}
                                </dt>
                                <dd className="font-medium">
                                    {displayDate(
                                        payment.evidence_meta?.transferred_at,
                                    )}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('platform.receipt')}
                                </dt>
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
                                        t('common.notRecorded')
                                    )}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    {awaiting ? (
                        <div className="space-y-4 bg-white p-5 shadow sm:rounded-lg sm:p-6">
                            <button
                                type="button"
                                disabled={busy}
                                onClick={approve}
                                className="rounded-md bg-green-700 px-4 py-2 text-sm text-white disabled:opacity-60"
                            >
                                {approving
                                    ? t('platform.payments.working')
                                    : t('common.approve')}
                            </button>
                            <form onSubmit={reject} className="space-y-3">
                                <label className="block text-sm font-medium text-gray-700">
                                    {t('platform.rejectReason')}
                                </label>
                                <input
                                    type="text"
                                    required
                                    disabled={busy}
                                    className="w-full rounded-md border-gray-300 shadow-sm disabled:opacity-60"
                                    value={rejectForm.data.reason}
                                    onChange={(e) =>
                                        rejectForm.setData(
                                            'reason',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={rejectForm.errors.reason}
                                    className="mt-1"
                                />
                                <InputError
                                    message={
                                        (
                                            rejectForm.errors as Record<
                                                string,
                                                string | undefined
                                            >
                                        ).status
                                    }
                                    className="mt-1"
                                />
                                <button
                                    type="submit"
                                    disabled={busy}
                                    className="rounded-md bg-red-700 px-4 py-2 text-sm text-white disabled:opacity-60"
                                >
                                    {rejectForm.processing
                                        ? t('platform.payments.working')
                                        : t('common.reject')}
                                </button>
                            </form>
                        </div>
                    ) : null}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
