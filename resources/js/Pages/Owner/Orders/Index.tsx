import OwnerLayout from '@/Layouts/OwnerLayout';
import { useI18n } from '@/i18n';
import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useEffect, useMemo, useState } from 'react';

type OrderRow = {
    id: number;
    order_number: string;
    status: string;
    payment_status: string | null;
    currency: string;
    total_amount: number;
    placed_at: string | null;
    item_count: number;
    customer: {
        id: number | null;
        name: string;
        email: string | null;
        mobile: string | null;
    };
    can_update_status: boolean;
};

type Pagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

type Filters = {
    search: string;
    status: string;
    payment_status: string;
    date_from: string;
    date_to: string;
    sort: string;
};

type Props = {
    store: { name: string; slug: string };
    owner: { name: string; email: string };
    orders: OrderRow[];
    pagination: Pagination;
    filters: Filters;
    statusOptions: string[];
    paymentStatusOptions: string[];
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

export default function OwnerOrdersIndex({
    store,
    owner,
    orders,
    pagination,
    filters,
    statusOptions,
    paymentStatusOptions,
    status,
}: Props) {
    const { t, enumLabel, formatCurrency, formatDate } = useI18n();
    const [flash, setFlash] = useState<string | null>(null);
    const [localFilters, setLocalFilters] = useState<Filters>(filters);

    useEffect(() => {
        setLocalFilters(filters);
    }, [filters]);

    useEffect(() => {
        if (status === 'status_updated') {
            setFlash(t('owner.orders.flash.statusUpdated'));
        }
    }, [status, t]);

    const queryBase = useMemo(
        () => ({
            search: localFilters.search || undefined,
            status: localFilters.status || undefined,
            payment_status: localFilters.payment_status || undefined,
            date_from: localFilters.date_from || undefined,
            date_to: localFilters.date_to || undefined,
            sort: localFilters.sort || 'newest',
        }),
        [localFilters],
    );

    const applyFilters = (event?: FormEvent) => {
        event?.preventDefault();
        router.get(route('owner.orders.index'), queryBase, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const goToPage = (page: number) => {
        router.get(
            route('owner.orders.index'),
            { ...queryBase, page },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <OwnerLayout storeName={store.name} ownerName={owner.name}>
            <Head title={t('owner.orders.title')} />

            <div className="space-y-5">
                <div>
                    <h1 className="text-xl font-bold text-public-fg sm:text-2xl">
                        {t('owner.orders.title')}
                    </h1>
                    <p className="mt-1 text-sm text-public-muted">
                        {t('owner.orders.subtitle')}
                    </p>
                </div>

                {flash && (
                    <div className="rounded-xl border border-public-success/20 bg-public-success-soft px-4 py-3 text-sm text-public-success">
                        {flash}
                    </div>
                )}

                <form
                    onSubmit={applyFilters}
                    className="grid gap-3 rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6"
                >
                    <label className="block space-y-1 xl:col-span-2">
                        <span className="text-xs font-medium text-public-muted">
                            {t('owner.orders.filters.search')}
                        </span>
                        <input
                            className="w-full rounded-xl border-public-border bg-public-bg text-sm"
                            value={localFilters.search}
                            onChange={(e) =>
                                setLocalFilters((c) => ({
                                    ...c,
                                    search: e.target.value,
                                }))
                            }
                            placeholder={t('owner.orders.filters.searchHint')}
                        />
                    </label>
                    <label className="block space-y-1">
                        <span className="text-xs font-medium text-public-muted">
                            {t('owner.orders.filters.status')}
                        </span>
                        <select
                            className="w-full rounded-xl border-public-border bg-public-bg text-sm"
                            value={localFilters.status}
                            onChange={(e) =>
                                setLocalFilters((c) => ({
                                    ...c,
                                    status: e.target.value,
                                }))
                            }
                        >
                            <option value="">{t('common.all')}</option>
                            {statusOptions.map((value) => (
                                <option key={value} value={value}>
                                    {enumLabel(value)}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="block space-y-1">
                        <span className="text-xs font-medium text-public-muted">
                            {t('owner.orders.filters.paymentStatus')}
                        </span>
                        <select
                            className="w-full rounded-xl border-public-border bg-public-bg text-sm"
                            value={localFilters.payment_status}
                            onChange={(e) =>
                                setLocalFilters((c) => ({
                                    ...c,
                                    payment_status: e.target.value,
                                }))
                            }
                        >
                            <option value="">{t('common.all')}</option>
                            {paymentStatusOptions.map((value) => (
                                <option key={value} value={value}>
                                    {enumLabel(value)}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="block space-y-1">
                        <span className="text-xs font-medium text-public-muted">
                            {t('owner.orders.filters.dateFrom')}
                        </span>
                        <input
                            type="date"
                            className="w-full rounded-xl border-public-border bg-public-bg text-sm"
                            value={localFilters.date_from}
                            onChange={(e) =>
                                setLocalFilters((c) => ({
                                    ...c,
                                    date_from: e.target.value,
                                }))
                            }
                        />
                    </label>
                    <label className="block space-y-1">
                        <span className="text-xs font-medium text-public-muted">
                            {t('owner.orders.filters.dateTo')}
                        </span>
                        <input
                            type="date"
                            className="w-full rounded-xl border-public-border bg-public-bg text-sm"
                            value={localFilters.date_to}
                            onChange={(e) =>
                                setLocalFilters((c) => ({
                                    ...c,
                                    date_to: e.target.value,
                                }))
                            }
                        />
                    </label>
                    <label className="block space-y-1">
                        <span className="text-xs font-medium text-public-muted">
                            {t('owner.orders.filters.sort')}
                        </span>
                        <select
                            className="w-full rounded-xl border-public-border bg-public-bg text-sm"
                            value={localFilters.sort}
                            onChange={(e) =>
                                setLocalFilters((c) => ({
                                    ...c,
                                    sort: e.target.value,
                                }))
                            }
                        >
                            <option value="newest">{t('owner.orders.sort.newest')}</option>
                            <option value="oldest">{t('owner.orders.sort.oldest')}</option>
                            <option value="amount_desc">
                                {t('owner.orders.sort.amountDesc')}
                            </option>
                            <option value="amount_asc">
                                {t('owner.orders.sort.amountAsc')}
                            </option>
                        </select>
                    </label>
                    <div className="flex items-end sm:col-span-2 xl:col-span-6">
                        <button
                            type="submit"
                            className="rounded-public bg-public-soft px-4 py-2 text-sm font-semibold text-public-soft-fg"
                        >
                            {t('owner.orders.filters.apply')}
                        </button>
                    </div>
                </form>

                {orders.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-public-border bg-public-elevated px-6 py-12 text-center shadow-public-sm">
                        <p className="text-base font-semibold text-public-fg">
                            {t('owner.orders.emptyTitle')}
                        </p>
                        <p className="mt-1 text-sm text-public-muted">
                            {t('owner.orders.emptyHint')}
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
                                                {t('owner.orders.columns.number')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.orders.columns.customer')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.orders.columns.amount')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.orders.columns.status')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.orders.columns.payment')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.orders.columns.date')}
                                            </th>
                                            <th className="px-4 py-3 text-start font-medium">
                                                {t('owner.orders.columns.actions')}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-public-border">
                                        {orders.map((order) => (
                                            <tr
                                                key={order.id}
                                                className="hover:bg-public-overlay/40"
                                            >
                                                <td className="whitespace-nowrap px-4 py-3 font-medium text-public-fg">
                                                    {order.order_number}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <div className="text-public-fg">
                                                        {order.customer.name}
                                                    </div>
                                                    <div className="text-xs text-public-muted">
                                                        {order.customer.mobile ??
                                                            order.customer.email ??
                                                            '—'}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3 text-public-fg">
                                                    {formatCurrency(
                                                        order.total_amount,
                                                        order.currency,
                                                    )}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <span
                                                        className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusTone(order.status)}`}
                                                    >
                                                        {enumLabel(order.status)}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3">
                                                    {order.payment_status ? (
                                                        <span
                                                            className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusTone(order.payment_status)}`}
                                                        >
                                                            {enumLabel(order.payment_status)}
                                                        </span>
                                                    ) : (
                                                        <span className="text-public-muted">—</span>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3 text-public-muted">
                                                    {formatDate(order.placed_at)}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <Link
                                                        href={route('owner.orders.show', order.id)}
                                                        className="rounded-lg border border-public-border px-2.5 py-1.5 text-xs font-medium text-public-fg hover:bg-public-overlay"
                                                    >
                                                        {t('owner.orders.actions.view')}
                                                    </Link>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div className="space-y-3 lg:hidden">
                            {orders.map((order) => (
                                <article
                                    key={order.id}
                                    className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <h2 className="font-semibold text-public-fg">
                                                {order.order_number}
                                            </h2>
                                            <p className="mt-1 text-xs text-public-muted">
                                                {order.customer.name}
                                                {order.customer.mobile
                                                    ? ` · ${order.customer.mobile}`
                                                    : ''}
                                            </p>
                                        </div>
                                        <span
                                            className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusTone(order.status)}`}
                                        >
                                            {enumLabel(order.status)}
                                        </span>
                                    </div>
                                    <div className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                                        <span className="text-public-fg">
                                            {formatCurrency(order.total_amount, order.currency)}
                                        </span>
                                        <span className="text-public-muted">
                                            {formatDate(order.placed_at)}
                                        </span>
                                    </div>
                                    <Link
                                        href={route('owner.orders.show', order.id)}
                                        className="mt-3 inline-flex rounded-lg border border-public-border px-2.5 py-1.5 text-xs font-medium"
                                    >
                                        {t('owner.orders.actions.view')}
                                    </Link>
                                </article>
                            ))}
                        </div>

                        {pagination.last_page > 1 && (
                            <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-public-border bg-public-elevated px-4 py-3 text-sm shadow-public-sm">
                                <p className="text-public-muted">
                                    {t('owner.orders.pagination.summary', {
                                        from: pagination.from ?? 0,
                                        to: pagination.to ?? 0,
                                        total: pagination.total,
                                    })}
                                </p>
                                <div className="flex gap-2">
                                    <button
                                        type="button"
                                        disabled={pagination.current_page <= 1}
                                        onClick={() => goToPage(pagination.current_page - 1)}
                                        className="rounded-public border border-public-border px-3 py-1.5 disabled:opacity-40"
                                    >
                                        {t('common.prev')}
                                    </button>
                                    <button
                                        type="button"
                                        disabled={
                                            pagination.current_page >= pagination.last_page
                                        }
                                        onClick={() => goToPage(pagination.current_page + 1)}
                                        className="rounded-public border border-public-border px-3 py-1.5 disabled:opacity-40"
                                    >
                                        {t('common.next')}
                                    </button>
                                </div>
                            </div>
                        )}
                    </>
                )}
            </div>
        </OwnerLayout>
    );
}
