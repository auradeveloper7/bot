import OwnerLayout from '@/Layouts/OwnerLayout';
import { useI18n } from '@/i18n';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent, useEffect, useState } from 'react';

type PaymentDetail = {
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
        receipt_mime?: string;
    } | null;
    created_at: string | null;
    awaiting_review_at: string | null;
    reviewed_at: string | null;
    succeeded_at: string | null;
    failed_at: string | null;
    customer: {
        id: number | null;
        name: string;
        email: string | null;
    };
    order: {
        id: number;
        order_number: string;
        status: string;
        total_amount: number;
        currency: string;
    } | null;
    receipt_url: string | null;
    can_review: boolean;
};

type Props = {
    store: { name: string; slug: string };
    owner: { name: string; email: string };
    payment: PaymentDetail;
    status?: string | null;
};

function statusTone(status: string): string {
    switch (status) {
        case 'succeeded':
            return 'bg-public-success-soft text-public-success';
        case 'awaiting_review':
        case 'pending':
            return 'bg-public-soft text-public-soft-fg';
        case 'processing':
            return 'bg-amber-50 text-amber-700';
        case 'failed':
        case 'cancelled':
        case 'expired':
            return 'bg-public-danger-soft text-public-danger';
        default:
            return 'bg-public-overlay text-public-muted';
    }
}

export default function OwnerPaymentShow({ store, owner, payment, status }: Props) {
    const { t, enumLabel, formatCurrency, formatDate, errorMessage } = useI18n();
    const [flash, setFlash] = useState<string | null>(null);
    const rejectForm = useForm({ reason: '' });

    useEffect(() => {
        if (status === 'payment_approved') {
            setFlash(t('owner.payments.flash.approved'));
        } else if (status === 'payment_rejected') {
            setFlash(t('owner.payments.flash.rejected'));
        }
    }, [status, t]);

    const approve = () => {
        router.post(route('owner.payments.approve', payment.id));
    };

    const reject = (event: FormEvent) => {
        event.preventDefault();
        rejectForm.post(route('owner.payments.reject', payment.id));
    };

    const receiptIsImage =
        Boolean(payment.receipt_url) &&
        String(payment.evidence_meta?.receipt_mime ?? '').startsWith('image/');

    return (
        <OwnerLayout storeName={store.name} ownerName={owner.name}>
            <Head
                title={`${t('owner.payments.detailTitle')} ${payment.public_reference}`}
            />

            <div className="mx-auto max-w-5xl space-y-5">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-public-fg sm:text-2xl">
                            {t('owner.payments.detailTitle')}
                        </h1>
                        <p className="mt-1 text-sm text-public-muted">
                            {payment.public_reference}
                        </p>
                    </div>
                    <Link
                        href={route('owner.payments.index')}
                        className="rounded-public border border-public-border bg-public-elevated px-3 py-2 text-sm font-medium text-public-fg hover:bg-public-overlay"
                    >
                        {t('owner.payments.backToList')}
                    </Link>
                </div>

                {flash && (
                    <div className="rounded-xl border border-public-success/20 bg-public-success-soft px-4 py-3 text-sm text-public-success">
                        {flash}
                    </div>
                )}

                <div className="grid gap-4 lg:grid-cols-3">
                    <section className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-5 lg:col-span-2">
                        <h2 className="text-base font-bold text-public-fg">
                            {t('owner.payments.sections.payment')}
                        </h2>
                        <dl className="mt-4 grid gap-3 sm:grid-cols-2">
                            <div>
                                <dt className="text-xs text-public-muted">
                                    {t('owner.payments.columns.status')}
                                </dt>
                                <dd className="mt-1">
                                    <span
                                        className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusTone(payment.status)}`}
                                    >
                                        {enumLabel(payment.status)}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-public-muted">
                                    {t('owner.payments.columns.amount')}
                                </dt>
                                <dd className="mt-1 font-semibold text-public-fg">
                                    {formatCurrency(
                                        payment.amount_minor,
                                        payment.currency,
                                    )}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-public-muted">
                                    {t('owner.payments.columns.method')}
                                </dt>
                                <dd className="mt-1 text-public-fg">
                                    {enumLabel(payment.method)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-public-muted">
                                    {t('owner.payments.columns.date')}
                                </dt>
                                <dd className="mt-1 text-public-fg">
                                    {formatDate(payment.created_at)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-public-muted">
                                    {t('owner.payments.fields.transferRef')}
                                </dt>
                                <dd className="mt-1 text-public-fg">
                                    {payment.evidence_meta?.transfer_reference ?? '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-public-muted">
                                    {t('owner.payments.fields.transferredAt')}
                                </dt>
                                <dd className="mt-1 text-public-fg">
                                    {formatDate(
                                        payment.evidence_meta?.transferred_at ?? null,
                                    )}
                                </dd>
                            </div>
                            {payment.failure_reason && (
                                <div className="sm:col-span-2">
                                    <dt className="text-xs text-public-muted">
                                        {t('owner.payments.fields.failureReason')}
                                    </dt>
                                    <dd className="mt-1 text-public-danger">
                                        {payment.failure_reason}
                                    </dd>
                                </div>
                            )}
                        </dl>
                    </section>

                    <section className="space-y-4">
                        <div className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-5">
                            <h2 className="text-base font-bold text-public-fg">
                                {t('owner.payments.sections.customer')}
                            </h2>
                            <dl className="mt-3 space-y-2 text-sm">
                                <div>
                                    <dt className="text-xs text-public-muted">
                                        {t('owner.payments.fields.customerName')}
                                    </dt>
                                    <dd className="font-medium text-public-fg">
                                        {payment.customer.name}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-public-muted">
                                        {t('owner.payments.fields.customerEmail')}
                                    </dt>
                                    <dd className="text-public-fg">
                                        {payment.customer.email ?? '—'}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-5">
                            <h2 className="text-base font-bold text-public-fg">
                                {t('owner.payments.sections.order')}
                            </h2>
                            {payment.order ? (
                                <dl className="mt-3 space-y-2 text-sm">
                                    <div>
                                        <dt className="text-xs text-public-muted">
                                            {t('owner.payments.columns.order')}
                                        </dt>
                                        <dd className="font-medium text-public-fg">
                                            <Link
                                                href={route(
                                                    'owner.orders.show',
                                                    payment.order.id,
                                                )}
                                                className="text-public-primary hover:underline"
                                            >
                                                {payment.order.order_number}
                                            </Link>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-public-muted">
                                            {t('owner.payments.columns.status')}
                                        </dt>
                                        <dd className="text-public-fg">
                                            {enumLabel(payment.order.status)}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-public-muted">
                                            {t('owner.payments.columns.amount')}
                                        </dt>
                                        <dd className="text-public-fg">
                                            {formatCurrency(
                                                payment.order.total_amount,
                                                payment.order.currency,
                                            )}
                                        </dd>
                                    </div>
                                </dl>
                            ) : (
                                <p className="mt-3 text-sm text-public-muted">—</p>
                            )}
                        </div>
                    </section>
                </div>

                <section className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-5">
                    <h2 className="text-base font-bold text-public-fg">
                        {t('owner.payments.sections.receipt')}
                    </h2>
                    {payment.has_receipt && payment.receipt_url ? (
                        <div className="mt-4 space-y-3">
                            {receiptIsImage ? (
                                <img
                                    src={payment.receipt_url}
                                    alt={t('owner.payments.sections.receipt')}
                                    className="max-h-96 w-full rounded-xl border border-public-border object-contain bg-public-bg"
                                />
                            ) : null}
                            <a
                                href={payment.receipt_url}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex rounded-public border border-public-border px-3 py-2 text-sm font-medium text-public-fg hover:bg-public-overlay"
                            >
                                {t('common.download')}
                            </a>
                        </div>
                    ) : (
                        <p className="mt-3 text-sm text-public-muted">
                            {t('owner.payments.noReceipt')}
                        </p>
                    )}
                </section>

                {payment.can_review && (
                    <section className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-5">
                        <h2 className="text-base font-bold text-public-fg">
                            {t('owner.payments.sections.actions')}
                        </h2>
                        <div className="mt-4 flex flex-wrap gap-3">
                            <button
                                type="button"
                                onClick={approve}
                                className="rounded-public bg-public-success px-4 py-2.5 text-sm font-semibold text-white hover:opacity-90"
                            >
                                {t('common.approve')}
                            </button>
                        </div>
                        <form onSubmit={reject} className="mt-4 space-y-3">
                            <label className="block space-y-1.5">
                                <span className="text-sm font-medium text-public-fg">
                                    {t('owner.payments.fields.rejectReason')}
                                </span>
                                <input
                                    type="text"
                                    required
                                    className="w-full rounded-xl border-public-border bg-public-bg text-public-fg shadow-sm focus:border-public-primary focus:ring-public-ring"
                                    value={rejectForm.data.reason}
                                    onChange={(e) =>
                                        rejectForm.setData('reason', e.target.value)
                                    }
                                    placeholder={t(
                                        'owner.payments.fields.rejectReasonHint',
                                    )}
                                />
                                {rejectForm.errors.reason && (
                                    <span className="block text-xs text-public-danger">
                                        {errorMessage(rejectForm.errors.reason)}
                                    </span>
                                )}
                            </label>
                            <button
                                type="submit"
                                disabled={rejectForm.processing}
                                className="rounded-public bg-public-danger px-4 py-2.5 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-60"
                            >
                                {t('common.reject')}
                            </button>
                        </form>
                    </section>
                )}
            </div>
        </OwnerLayout>
    );
}
