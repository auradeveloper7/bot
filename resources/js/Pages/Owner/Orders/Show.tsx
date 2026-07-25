import OwnerLayout from '@/Layouts/OwnerLayout';
import { useI18n } from '@/i18n';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent, useEffect, useState } from 'react';

type OrderItem = {
    id: number;
    product_name: string;
    product_sku: string | null;
    variant_sku?: string | null;
    variant_options?: Array<{ name: string; value: string }>;
    product_type: string;
    quantity: number;
    unit_price: number;
    line_total: number;
    currency: string;
};

type PaymentSummary = {
    status: string | null;
    method: string | null;
    purpose: string | null;
    amount_minor: number;
    currency: string;
    public_reference: string | null;
    gateway_reference: string | null;
    succeeded_at: string | null;
    reviewed_at: string | null;
    created_at: string | null;
};

type OrderDetail = {
    id: number;
    order_number: string;
    status: string;
    currency: string;
    subtotal_amount: number;
    shipping_amount_minor: number;
    shipping_method: string | null;
    shipping_required: boolean;
    shipping_address: Record<string, unknown> | null;
    total_amount: number;
    notes: string | null;
    placed_at: string | null;
    items: OrderItem[];
    customer: {
        id: number | null;
        name: string;
        email: string | null;
        mobile: string | null;
    };
    payment: PaymentSummary | null;
    can_update_status: boolean;
};

type Props = {
    store: { name: string; slug: string };
    owner: { name: string; email: string };
    order: OrderDetail;
    allowed_transitions: string[];
    status?: string | null;
};

function statusTone(status: string): string {
    switch (status) {
        case 'paid':
        case 'completed':
        case 'succeeded':
            return 'bg-public-success-soft text-public-success';
        case 'awaiting_payment':
        case 'pending':
        case 'awaiting_review':
            return 'bg-public-soft text-public-soft-fg';
        case 'processing':
            return 'bg-amber-50 text-amber-700';
        case 'cancelled':
        case 'failed':
        case 'expired':
            return 'bg-public-danger-soft text-public-danger';
        default:
            return 'bg-public-overlay text-public-muted';
    }
}

function formatAddress(address: Record<string, unknown> | null): string {
    if (!address) {
        return '—';
    }
    const parts = ['line1', 'line2', 'city', 'province', 'postal_code', 'phone', 'full_name']
        .map((key) => address[key])
        .filter((value) => typeof value === 'string' && value.trim() !== '') as string[];

    if (parts.length > 0) {
        return parts.join('، ');
    }

    try {
        return JSON.stringify(address);
    } catch {
        return '—';
    }
}

export default function OwnerOrderShow({
    store,
    owner,
    order,
    allowed_transitions,
    status,
}: Props) {
    const { t, enumLabel, formatCurrency, formatDate, errorMessage } = useI18n();
    const [flash, setFlash] = useState<string | null>(null);
    const [confirmCancel, setConfirmCancel] = useState(false);
    const form = useForm({ status: order.status });

    useEffect(() => {
        form.setData('status', order.status);
        setConfirmCancel(false);
    }, [order.status]);

    useEffect(() => {
        if (status === 'status_updated') {
            setFlash(t('owner.orders.flash.statusUpdated'));
        }
    }, [status, t]);

    const options = [
        order.status,
        ...allowed_transitions.filter((value) => value !== order.status),
    ];

    const submitStatus = (event: FormEvent) => {
        event.preventDefault();
        if (form.data.status === 'cancelled' && form.data.status !== order.status) {
            setConfirmCancel(true);
            return;
        }
        form.post(route('owner.orders.status', order.id), {
            preserveScroll: true,
        });
    };

    const confirmCancelSubmit = () => {
        form.setData('status', 'cancelled');
        form.post(route('owner.orders.status', order.id), {
            preserveScroll: true,
            onFinish: () => setConfirmCancel(false),
        });
    };

    return (
        <OwnerLayout storeName={store.name} ownerName={owner.name}>
            <Head title={`${t('owner.orders.detailTitle')} ${order.order_number}`} />

            <div className="mx-auto max-w-5xl space-y-5">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-public-fg sm:text-2xl">
                            {t('owner.orders.detailTitle')} {order.order_number}
                        </h1>
                        <p className="mt-1 text-sm text-public-muted">
                            {formatDate(order.placed_at)}
                        </p>
                    </div>
                    <Link
                        href={route('owner.orders.index')}
                        className="rounded-public border border-public-border bg-public-elevated px-3 py-2 text-sm font-medium text-public-fg hover:bg-public-overlay"
                    >
                        {t('common.backToOrders')}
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
                            {t('owner.orders.sections.summary')}
                        </h2>
                        <dl className="mt-4 grid gap-3 sm:grid-cols-2">
                            <div>
                                <dt className="text-xs text-public-muted">
                                    {t('owner.orders.columns.status')}
                                </dt>
                                <dd className="mt-1">
                                    <span
                                        className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusTone(order.status)}`}
                                    >
                                        {enumLabel(order.status)}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-public-muted">
                                    {t('owner.orders.columns.amount')}
                                </dt>
                                <dd className="mt-1 font-semibold text-public-fg">
                                    {formatCurrency(order.total_amount, order.currency)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-public-muted">
                                    {t('common.subtotal')}
                                </dt>
                                <dd className="mt-1 text-public-fg">
                                    {formatCurrency(order.subtotal_amount, order.currency)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-public-muted">
                                    {t('orders.shipping')}
                                </dt>
                                <dd className="mt-1 text-public-fg">
                                    {order.shipping_required
                                        ? `${formatCurrency(order.shipping_amount_minor, order.currency)} (${order.shipping_method ?? t('common.notAvailable')})`
                                        : t('common.notRequired')}
                                </dd>
                            </div>
                            <div className="sm:col-span-2">
                                <dt className="text-xs text-public-muted">
                                    {t('owner.orders.fields.shippingAddress')}
                                </dt>
                                <dd className="mt-1 text-sm text-public-fg">
                                    {formatAddress(order.shipping_address)}
                                </dd>
                            </div>
                            <div className="sm:col-span-2">
                                <dt className="text-xs text-public-muted">
                                    {t('owner.orders.fields.customerNotes')}
                                </dt>
                                <dd className="mt-1 text-public-fg">
                                    {order.notes ?? '—'}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section className="space-y-4">
                        <div className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-5">
                            <h2 className="text-base font-bold text-public-fg">
                                {t('owner.orders.sections.customer')}
                            </h2>
                            <dl className="mt-3 space-y-2 text-sm">
                                <div>
                                    <dt className="text-xs text-public-muted">
                                        {t('owner.orders.fields.customerName')}
                                    </dt>
                                    <dd className="font-medium text-public-fg">
                                        {order.customer.name}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-public-muted">
                                        {t('owner.orders.fields.customerEmail')}
                                    </dt>
                                    <dd className="text-public-fg">
                                        {order.customer.email ?? '—'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-public-muted">
                                        {t('owner.orders.fields.customerMobile')}
                                    </dt>
                                    <dd className="text-public-fg">
                                        {order.customer.mobile ?? '—'}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-5">
                            <h2 className="text-base font-bold text-public-fg">
                                {t('owner.orders.sections.payment')}
                            </h2>
                            {order.payment ? (
                                <dl className="mt-3 space-y-2 text-sm">
                                    <div>
                                        <dt className="text-xs text-public-muted">
                                            {t('owner.orders.columns.payment')}
                                        </dt>
                                        <dd className="mt-1">
                                            <span
                                                className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusTone(order.payment.status ?? '')}`}
                                            >
                                                {enumLabel(order.payment.status)}
                                            </span>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-public-muted">
                                            {t('owner.orders.columns.amount')}
                                        </dt>
                                        <dd className="text-public-fg">
                                            {formatCurrency(
                                                order.payment.amount_minor,
                                                order.payment.currency,
                                            )}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-public-muted">
                                            {t('common.method')}
                                        </dt>
                                        <dd className="text-public-fg">
                                            {order.payment.method
                                                ? enumLabel(order.payment.method)
                                                : '—'}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-public-muted">
                                            {t('owner.orders.fields.paymentReference')}
                                        </dt>
                                        <dd className="break-all text-public-fg">
                                            {order.payment.public_reference ??
                                                order.payment.gateway_reference ??
                                                '—'}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-public-muted">
                                            {t('owner.orders.fields.paymentDate')}
                                        </dt>
                                        <dd className="text-public-fg">
                                            {formatDate(
                                                order.payment.succeeded_at ??
                                                    order.payment.reviewed_at ??
                                                    order.payment.created_at,
                                            )}
                                        </dd>
                                    </div>
                                </dl>
                            ) : (
                                <p className="mt-3 text-sm text-public-muted">
                                    {t('owner.orders.paymentEmpty')}
                                </p>
                            )}
                        </div>

                        {order.can_update_status && allowed_transitions.length > 0 && (
                            <div className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-5">
                                <h2 className="text-base font-bold text-public-fg">
                                    {t('owner.orders.sections.changeStatus')}
                                </h2>
                                <form onSubmit={submitStatus} className="mt-3 space-y-3">
                                    <select
                                        className="w-full rounded-xl border-public-border bg-public-bg text-public-fg shadow-sm focus:border-public-primary focus:ring-public-ring"
                                        value={form.data.status}
                                        onChange={(e) =>
                                            form.setData('status', e.target.value)
                                        }
                                    >
                                        {options.map((value) => (
                                            <option key={value} value={value}>
                                                {enumLabel(value)}
                                            </option>
                                        ))}
                                    </select>
                                    {form.errors.status && (
                                        <p className="text-xs text-public-danger">
                                            {errorMessage(form.errors.status)}
                                        </p>
                                    )}
                                    <button
                                        type="submit"
                                        disabled={
                                            form.processing ||
                                            form.data.status === order.status
                                        }
                                        className="w-full rounded-public bg-public-primary px-3 py-2.5 text-sm font-semibold text-public-primary-fg hover:bg-public-primary-hover disabled:opacity-60"
                                    >
                                        {t('owner.orders.actions.saveStatus')}
                                    </button>
                                </form>
                            </div>
                        )}
                    </section>
                </div>

                <section className="overflow-hidden rounded-2xl border border-public-border bg-public-elevated shadow-public-sm">
                    <div className="border-b border-public-border px-4 py-4 sm:px-5">
                        <h2 className="text-base font-bold text-public-fg">
                            {t('owner.orders.sections.items')}
                        </h2>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="min-w-full text-sm">
                            <thead className="bg-public-overlay/60 text-public-muted">
                                <tr>
                                    <th className="px-4 py-3 text-start font-medium">
                                        {t('owner.orders.itemColumns.product')}
                                    </th>
                                    <th className="px-4 py-3 text-start font-medium">
                                        {t('owner.orders.itemColumns.qty')}
                                    </th>
                                    <th className="px-4 py-3 text-start font-medium">
                                        {t('owner.orders.itemColumns.unit')}
                                    </th>
                                    <th className="px-4 py-3 text-start font-medium">
                                        {t('owner.orders.itemColumns.total')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-public-border">
                                {order.items.map((item) => (
                                    <tr key={item.id}>
                                        <td className="px-4 py-3">
                                            <div className="font-medium text-public-fg">
                                                {item.product_name}
                                            </div>
                                            {item.variant_options &&
                                                item.variant_options.length > 0 && (
                                                    <div className="text-xs text-public-muted">
                                                        {item.variant_options
                                                            .map(
                                                                (opt) =>
                                                                    `${opt.name}: ${opt.value}`,
                                                            )
                                                            .join(' · ')}
                                                    </div>
                                                )}
                                            <div className="text-xs text-public-muted">
                                                {enumLabel(item.product_type)}
                                                {(item.variant_sku || item.product_sku)
                                                    ? ` · ${item.variant_sku || item.product_sku}`
                                                    : ''}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-public-fg">
                                            {item.quantity}
                                        </td>
                                        <td className="px-4 py-3 text-public-fg">
                                            {formatCurrency(item.unit_price, item.currency)}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-public-fg">
                                            {formatCurrency(item.line_total, item.currency)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            {confirmCancel && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <button
                        type="button"
                        className="absolute inset-0 bg-slate-900/40"
                        aria-label="close"
                        onClick={() => setConfirmCancel(false)}
                    />
                    <div className="relative z-10 w-full max-w-md rounded-2xl border border-public-border bg-public-elevated p-5 shadow-public">
                        <h3 className="mb-2 text-base font-bold text-public-fg">
                            {t('owner.orders.cancelConfirmTitle')}
                        </h3>
                        <p className="text-sm text-public-muted">
                            {t('owner.orders.cancelConfirmBody')}
                        </p>
                        <div className="mt-4 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setConfirmCancel(false)}
                                className="rounded-public border border-public-border px-3 py-2 text-sm"
                            >
                                {t('common.back')}
                            </button>
                            <button
                                type="button"
                                disabled={form.processing}
                                onClick={confirmCancelSubmit}
                                className="rounded-public bg-public-danger px-3 py-2 text-sm font-semibold text-white disabled:opacity-60"
                            >
                                {t('owner.orders.actions.confirmCancel')}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </OwnerLayout>
    );
}
