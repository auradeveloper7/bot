import OwnerLayout from '@/Layouts/OwnerLayout';
import { useI18n } from '@/i18n';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

type PaymentRow = {
    id: number;
    public_reference: string;
    order_id: number | null;
    order_number: string | null;
    customer_name: string;
    amount_minor: number;
    currency: string;
    status: string;
    method: string;
    created_at: string | null;
    can_review: boolean;
};

type Props = {
    store: { name: string; slug: string };
    owner: { name: string; email: string };
    payments: PaymentRow[];
    filter: 'all' | 'awaiting_review' | 'succeeded' | 'failed';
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

const FILTERS = ['all', 'awaiting_review', 'succeeded', 'failed'] as const;

export default function OwnerPaymentsIndex({
    store,
    owner,
    payments,
    filter,
    status,
}: Props) {
    const { t, enumLabel, formatCurrency, formatDate } = useI18n();
    const [flash, setFlash] = useState<string | null>(null);

    useEffect(() => {
        if (status === 'payment_approved') {
            setFlash(t('owner.payments.flash.approved'));
        } else if (status === 'payment_rejected') {
            setFlash(t('owner.payments.flash.rejected'));
        }
    }, [status, t]);

    const setFilter = (value: (typeof FILTERS)[number]) => {
        router.get(
            route('owner.payments.index'),
            value === 'all' ? {} : { filter: value },
            { preserveState: true, replace: true },
        );
    };

    return (
        <OwnerLayout storeName={store.name} ownerName={owner.name}>
            <Head title={t('owner.payments.title')} />

            <div className="space-y-5">
                <div>
                    <h1 className="text-xl font-bold text-public-fg sm:text-2xl">
                        {t('owner.payments.title')}
                    </h1>
                    <p className="mt-1 text-sm text-public-muted">
                        {t('owner.payments.subtitle')}
                    </p>
                </div>

                {flash && (
                    <div className="rounded-xl border border-public-success/20 bg-public-success-soft px-4 py-3 text-sm text-public-success">
                        {flash}
                    </div>
                )}

                <div className="flex flex-wrap gap-2">
                    {FILTERS.map((value) => (
                        <button
                            key={value}
                            type="button"
                            onClick={() => setFilter(value)}
                            className={`rounded-full px-3 py-1.5 text-xs font-semibold transition ${
                                filter === value
                                    ? 'bg-public-primary text-public-primary-fg'
                                    : 'border border-public-border bg-public-elevated text-public-muted hover:text-public-fg'
                            }`}
                        >
                            {t(`owner.payments.filters.${value}`)}
                        </button>
                    ))}
                </div>

                {payments.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-public-border bg-public-elevated px-6 py-12 text-center shadow-public-sm">
                        <p className="text-base font-semibold text-public-fg">
                            {t('owner.payments.emptyTitle')}
                        </p>
                        <p className="mt-1 text-sm text-public-muted">
                            {t('owner.payments.emptyHint')}
                        </p>
                    </div>
                ) : (
                    <>
                        <div className="hidden overflow-hidden rounded-2xl border border-public-border bg-public-elevated shadow-public-sm lg:block">
                            <div className="overflow-x-auto">
                                <table className="min-w-full text-sm">
                                    <thead className="bg-public-overlay/60 text-public-muted">
                                        <tr>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.payments.columns.reference')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.payments.columns.order')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.payments.columns.customer')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.payments.columns.amount')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.payments.columns.status')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.payments.columns.method')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.payments.columns.date')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.payments.columns.actions')}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-public-border">
                                        {payments.map((payment) => (
                                            <tr
                                                key={payment.id}
                                                className="hover:bg-public-overlay/40"
                                            >
                                                <td className="whitespace-nowrap px-4 py-3 font-medium text-public-fg">
                                                    {payment.public_reference}
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-3 text-public-fg">
                                                    {payment.order_number ?? '—'}
                                                </td>
                                                <td className="px-4 py-3 text-public-fg">
                                                    {payment.customer_name}
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-3 text-public-fg">
                                                    {formatCurrency(
                                                        payment.amount_minor,
                                                        payment.currency,
                                                    )}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <span
                                                        className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusTone(payment.status)}`}
                                                    >
                                                        {enumLabel(payment.status)}
                                                    </span>
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-3 text-public-muted">
                                                    {enumLabel(payment.method)}
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-3 text-public-muted">
                                                    {formatDate(payment.created_at)}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <Link
                                                        href={route(
                                                            'owner.payments.show',
                                                            payment.id,
                                                        )}
                                                        className="rounded-lg border border-public-border px-2.5 py-1.5 text-xs font-medium text-public-fg hover:bg-public-overlay"
                                                    >
                                                        {t('owner.payments.actions.view')}
                                                    </Link>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div className="space-y-3 lg:hidden">
                            {payments.map((payment) => (
                                <article
                                    key={payment.id}
                                    className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <p className="font-semibold text-public-fg">
                                                {payment.public_reference}
                                            </p>
                                            <p className="mt-0.5 text-sm text-public-muted">
                                                {payment.order_number ?? '—'} ·{' '}
                                                {payment.customer_name}
                                            </p>
                                        </div>
                                        <span
                                            className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusTone(payment.status)}`}
                                        >
                                            {enumLabel(payment.status)}
                                        </span>
                                    </div>
                                    <div className="mt-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                                        <span className="font-medium text-public-fg">
                                            {formatCurrency(
                                                payment.amount_minor,
                                                payment.currency,
                                            )}
                                        </span>
                                        <span className="text-public-muted">
                                            {enumLabel(payment.method)} ·{' '}
                                            {formatDate(payment.created_at)}
                                        </span>
                                    </div>
                                    <Link
                                        href={route('owner.payments.show', payment.id)}
                                        className="mt-3 inline-flex rounded-lg border border-public-border px-3 py-1.5 text-xs font-medium text-public-fg hover:bg-public-overlay"
                                    >
                                        {t('owner.payments.actions.view')}
                                    </Link>
                                </article>
                            ))}
                        </div>
                    </>
                )}
            </div>
        </OwnerLayout>
    );
}
