import OwnerLayout from '@/Layouts/OwnerLayout';
import { useI18n } from '@/i18n';
import { Head, Link } from '@inertiajs/react';

type OwnerStore = {
    name: string;
    slug: string;
};

type OwnerProfile = {
    name: string;
    email: string;
};

type OwnerStats = {
    today_sales: number;
    month_sales: number;
    total_orders: number;
    pending_review_orders: number;
    active_products: number;
    total_revenue: number;
    currency: string;
};

type RecentOrder = {
    id: number;
    order_number: string;
    customer_name: string;
    total_amount: number;
    currency: string;
    status: string;
    placed_at: string | null;
};

type TopProduct = {
    product_id: number | null;
    name: string;
    units_sold: number;
    revenue_amount: number;
    currency: string;
};

type LowStockProduct = {
    id: number;
    name: string;
    stock_quantity: number;
};

type BillingCta = {
    label: string;
    href: string;
};

type BillingStatus = {
    state: string;
    plan_name: string | null;
    starts_at: string | null;
    ends_at: string | null;
    days_remaining: number | null;
    message: string;
    ctas: BillingCta[];
};

type SetupStep = {
    key: string;
    complete: boolean;
    href: string;
};

type SetupChecklist = {
    visible: boolean;
    ready: boolean;
    completed_count: number;
    total_count: number;
    percent: number;
    next_step_key: string | null;
    steps: SetupStep[];
};

type Props = {
    store: OwnerStore;
    owner: OwnerProfile;
    stats: OwnerStats;
    billing: BillingStatus;
    setup_checklist?: SetupChecklist | null;
    recent_orders: RecentOrder[];
    top_products: TopProduct[];
    low_stock_products: LowStockProduct[];
};

function statusTone(status: string): string {
    switch (status) {
        case 'paid':
        case 'completed':
            return 'bg-public-success-soft text-public-success';
        case 'awaiting_payment':
        case 'pending':
            return 'bg-public-soft text-public-soft-fg';
        case 'processing':
            return 'bg-amber-50 text-amber-700';
        case 'cancelled':
        case 'failed':
            return 'bg-public-danger-soft text-public-danger';
        default:
            return 'bg-public-overlay text-public-muted';
    }
}

function billingStateTone(state: string): string {
    switch (state) {
        case 'active':
        case 'trial':
            return 'bg-public-success-soft text-public-success';
        case 'pending':
            return 'bg-amber-50 text-amber-700';
        case 'suspended':
        case 'expired':
        case 'cancelled':
            return 'bg-public-danger-soft text-public-danger';
        default:
            return 'bg-public-overlay text-public-muted';
    }
}

export default function OwnerDashboard({
    store,
    owner,
    stats,
    billing,
    setup_checklist = null,
    recent_orders,
    top_products,
    low_stock_products,
}: Props) {
    const { t, enumLabel, formatCurrency, formatDate } = useI18n();

    const cards = [
        {
            key: 'today_sales',
            label: t('owner.stats.todaySales'),
            value: formatCurrency(stats.today_sales, stats.currency),
        },
        {
            key: 'month_sales',
            label: t('owner.stats.monthSales'),
            value: formatCurrency(stats.month_sales, stats.currency),
        },
        {
            key: 'total_orders',
            label: t('owner.stats.totalOrders'),
            value: String(stats.total_orders),
        },
        {
            key: 'pending_review_orders',
            label: t('owner.stats.pendingReviewOrders'),
            value: String(stats.pending_review_orders),
        },
        {
            key: 'active_products',
            label: t('owner.stats.activeProducts'),
            value: String(stats.active_products),
        },
        {
            key: 'total_revenue',
            label: t('owner.stats.totalRevenue'),
            value: formatCurrency(stats.total_revenue, stats.currency),
        },
    ];

    const nextStep =
        setup_checklist?.next_step_key != null
            ? setup_checklist.steps.find(
                  (step) => step.key === setup_checklist.next_step_key,
              )
            : null;

    return (
        <OwnerLayout storeName={store.name} ownerName={owner.name}>
            <Head title={t('owner.dashboard.title')} />

            <div className="space-y-6">
                <div>
                    <h1 className="text-xl font-bold text-public-fg sm:text-2xl">
                        {t('owner.dashboard.title')}
                    </h1>
                    <p className="mt-1 text-sm text-public-muted">
                        {t('owner.dashboard.subtitle')}
                    </p>
                </div>

                {setup_checklist?.visible ? (
                    <section className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-5">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div className="min-w-0 flex-1">
                                <h2 className="text-base font-bold text-public-fg">
                                    {t('owner.dashboard.setup.title')}
                                </h2>
                                <p className="mt-1 text-sm text-public-muted">
                                    {t('owner.dashboard.setup.subtitle')}
                                </p>
                            </div>
                            <div className="text-left sm:text-right">
                                <p className="text-xs font-medium text-public-muted">
                                    {t('owner.dashboard.setup.progress')}
                                </p>
                                <p className="text-lg font-bold text-public-fg">
                                    {setup_checklist.percent}%
                                </p>
                                <p className="text-xs text-public-muted">
                                    {t('owner.dashboard.setup.completedOf', {
                                        done: setup_checklist.completed_count,
                                        total: setup_checklist.total_count,
                                    })}
                                </p>
                            </div>
                        </div>

                        <div className="mt-4 h-2 overflow-hidden rounded-full bg-public-overlay">
                            <div
                                className="h-full rounded-full bg-public-primary transition-all"
                                style={{
                                    width: `${Math.min(100, Math.max(0, setup_checklist.percent))}%`,
                                }}
                            />
                        </div>

                        {setup_checklist.ready ? (
                            <div className="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                                <p className="font-semibold">
                                    {t('owner.dashboard.setup.readyTitle')}
                                </p>
                                <p className="mt-1 text-emerald-800">
                                    {t('owner.dashboard.setup.readyBody')}
                                </p>
                            </div>
                        ) : nextStep ? (
                            <div className="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                                <div>
                                    <p className="text-xs font-semibold uppercase tracking-wide text-amber-700">
                                        {t('owner.dashboard.setup.next')}
                                    </p>
                                    <p className="mt-0.5 text-sm font-medium text-amber-950">
                                        {t(
                                            `owner.dashboard.setup.steps.${nextStep.key}`,
                                        )}
                                    </p>
                                </div>
                                <Link
                                    href={nextStep.href}
                                    className="inline-flex items-center justify-center rounded-xl bg-public-primary px-4 py-2 text-sm font-semibold text-public-primary-fg transition hover:bg-public-primary-hover"
                                >
                                    {t('owner.dashboard.setup.go')}
                                </Link>
                            </div>
                        ) : null}

                        <ul className="mt-4 space-y-2">
                            {setup_checklist.steps.map((step) => (
                                <li key={step.key}>
                                    <Link
                                        href={step.href}
                                        className={`flex items-start gap-3 rounded-xl border px-3 py-3 transition hover:bg-public-overlay/60 sm:items-center ${
                                            step.complete
                                                ? 'border-emerald-200 bg-emerald-50/40'
                                                : 'border-public-border bg-public-bg'
                                        }`}
                                    >
                                        <span
                                            className={`mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold sm:mt-0 ${
                                                step.complete
                                                    ? 'bg-emerald-600 text-white'
                                                    : 'bg-public-overlay text-public-muted'
                                            }`}
                                            aria-hidden
                                        >
                                            {step.complete ? '✓' : '•'}
                                        </span>
                                        <div className="min-w-0 flex-1">
                                            <p className="text-sm font-medium text-public-fg">
                                                {t(
                                                    `owner.dashboard.setup.steps.${step.key}`,
                                                )}
                                            </p>
                                            <p
                                                className={`mt-0.5 text-xs ${
                                                    step.complete
                                                        ? 'text-emerald-700'
                                                        : 'text-public-muted'
                                                }`}
                                            >
                                                {step.complete
                                                    ? t(
                                                          'owner.dashboard.setup.done',
                                                      )
                                                    : t(
                                                          'owner.dashboard.setup.incomplete',
                                                      )}
                                            </p>
                                        </div>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                ) : null}

                <section className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-5">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 className="text-base font-bold text-public-fg">
                                {t('owner.billing.title')}
                            </h2>
                            <p className="mt-1 text-sm text-public-muted">
                                {billing.message}
                            </p>
                        </div>
                        <span
                            className={`rounded-lg px-2.5 py-1 text-xs font-semibold ${billingStateTone(billing.state)}`}
                        >
                            {t(`owner.billing.states.${billing.state}`)}
                        </span>
                    </div>

                    <dl className="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <dt className="text-public-muted">
                                {t('owner.billing.plan')}
                            </dt>
                            <dd className="mt-0.5 font-medium text-public-fg">
                                {billing.plan_name ?? '—'}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-public-muted">
                                {t('owner.billing.starts')}
                            </dt>
                            <dd className="mt-0.5 font-medium text-public-fg">
                                {formatDate(billing.starts_at) || '—'}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-public-muted">
                                {t('owner.billing.ends')}
                            </dt>
                            <dd className="mt-0.5 font-medium text-public-fg">
                                {formatDate(billing.ends_at) || '—'}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-public-muted">
                                {t('owner.billing.daysRemaining')}
                            </dt>
                            <dd className="mt-0.5 font-medium text-public-fg">
                                {billing.days_remaining === null
                                    ? '—'
                                    : String(billing.days_remaining)}
                            </dd>
                        </div>
                    </dl>

                    {billing.ctas.length > 0 && (
                        <div className="mt-4 flex flex-wrap gap-2">
                            {billing.ctas.map((cta) => (
                                <Link
                                    key={`${cta.href}-${cta.label}`}
                                    href={cta.href}
                                    className="inline-flex items-center justify-center rounded-xl bg-public-primary px-4 py-2 text-sm font-semibold text-public-primary-fg transition hover:bg-public-primary-hover"
                                >
                                    {cta.label}
                                </Link>
                            ))}
                        </div>
                    )}
                </section>

                <section className="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    {cards.map((card) => (
                        <article
                            key={card.key}
                            className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-5"
                        >
                            <p className="text-xs font-medium text-public-muted">{card.label}</p>
                            <p className="mt-2 text-xl font-bold tracking-tight text-public-fg sm:text-2xl">
                                {card.value}
                            </p>
                        </article>
                    ))}
                </section>

                <section className="overflow-hidden rounded-2xl border border-public-border bg-public-elevated shadow-public-sm">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-public-border px-4 py-4 sm:px-5">
                        <div>
                            <h2 className="text-base font-bold text-public-fg">
                                {t('owner.dashboard.recentOrders')}
                            </h2>
                            <p className="mt-0.5 text-xs text-public-muted">
                                {t('owner.dashboard.recentOrdersHint')}
                            </p>
                        </div>
                        <Link
                            href={route('owner.orders.index')}
                            className="text-sm font-medium text-public-primary hover:underline"
                        >
                            {t('owner.dashboard.viewAllOrders')}
                        </Link>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="min-w-full text-sm">
                            <thead className="bg-public-overlay/60 text-public-muted">
                                <tr>
                                    <th className="px-4 py-3 text-start font-medium sm:px-5">
                                        {t('owner.table.orderNumber')}
                                    </th>
                                    <th className="px-4 py-3 text-start font-medium sm:px-5">
                                        {t('owner.table.customer')}
                                    </th>
                                    <th className="px-4 py-3 text-start font-medium sm:px-5">
                                        {t('owner.table.amount')}
                                    </th>
                                    <th className="px-4 py-3 text-start font-medium sm:px-5">
                                        {t('owner.table.status')}
                                    </th>
                                    <th className="px-4 py-3 text-start font-medium sm:px-5">
                                        {t('owner.table.date')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-public-border">
                                {recent_orders.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-8 text-center text-public-muted sm:px-5"
                                        >
                                            {t('owner.dashboard.noOrders')}
                                        </td>
                                    </tr>
                                ) : (
                                    recent_orders.map((order) => (
                                        <tr
                                            key={order.id}
                                            className="hover:bg-public-overlay/40"
                                        >
                                            <td className="whitespace-nowrap px-4 py-3 font-medium text-public-fg sm:px-5">
                                                <Link
                                                    href={route(
                                                        'owner.orders.show',
                                                        order.id,
                                                    )}
                                                    className="hover:text-public-primary hover:underline"
                                                >
                                                    {order.order_number}
                                                </Link>
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-public-fg sm:px-5">
                                                {order.customer_name}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-public-fg sm:px-5">
                                                {formatCurrency(
                                                    order.total_amount,
                                                    order.currency,
                                                )}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 sm:px-5">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusTone(order.status)}`}
                                                >
                                                    {enumLabel(order.status)}
                                                </span>
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-public-muted sm:px-5">
                                                {formatDate(order.placed_at)}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>

                <div className="grid gap-4 lg:grid-cols-2">
                    <section className="overflow-hidden rounded-2xl border border-public-border bg-public-elevated shadow-public-sm">
                        <div className="border-b border-public-border px-4 py-4 sm:px-5">
                            <h2 className="text-base font-bold text-public-fg">
                                {t('owner.dashboard.topProducts')}
                            </h2>
                            <p className="mt-0.5 text-xs text-public-muted">
                                {t('owner.dashboard.topProductsHint')}
                            </p>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="min-w-full text-sm">
                                <thead className="bg-public-overlay/60 text-public-muted">
                                    <tr>
                                        <th className="px-4 py-3 text-start font-medium">
                                            {t('owner.dashboard.productName')}
                                        </th>
                                        <th className="px-4 py-3 text-start font-medium">
                                            {t('owner.dashboard.unitsSold')}
                                        </th>
                                        <th className="px-4 py-3 text-start font-medium">
                                            {t('owner.dashboard.salesAmount')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-public-border">
                                    {top_products.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={3}
                                                className="px-4 py-8 text-center text-public-muted"
                                            >
                                                {t('owner.dashboard.noTopProducts')}
                                            </td>
                                        </tr>
                                    ) : (
                                        top_products.map((product) => (
                                            <tr key={`${product.product_id}-${product.name}`}>
                                                <td className="px-4 py-3 font-medium text-public-fg">
                                                    {product.name}
                                                </td>
                                                <td className="px-4 py-3 text-public-fg">
                                                    {product.units_sold}
                                                </td>
                                                <td className="px-4 py-3 text-public-fg">
                                                    {formatCurrency(
                                                        product.revenue_amount,
                                                        product.currency,
                                                    )}
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section className="overflow-hidden rounded-2xl border border-public-border bg-public-elevated shadow-public-sm">
                        <div className="border-b border-public-border px-4 py-4 sm:px-5">
                            <h2 className="text-base font-bold text-public-fg">
                                {t('owner.dashboard.lowStock')}
                            </h2>
                            <p className="mt-0.5 text-xs text-public-muted">
                                {t('owner.dashboard.lowStockHint')}
                            </p>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="min-w-full text-sm">
                                <thead className="bg-public-overlay/60 text-public-muted">
                                    <tr>
                                        <th className="px-4 py-3 text-start font-medium">
                                            {t('owner.dashboard.productName')}
                                        </th>
                                        <th className="px-4 py-3 text-start font-medium">
                                            {t('owner.dashboard.stockLeft')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-public-border">
                                    {low_stock_products.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={2}
                                                className="px-4 py-8 text-center text-public-muted"
                                            >
                                                {t('owner.dashboard.noLowStock')}
                                            </td>
                                        </tr>
                                    ) : (
                                        low_stock_products.map((product) => (
                                            <tr key={product.id}>
                                                <td className="px-4 py-3 font-medium text-public-fg">
                                                    {product.name}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <span className="inline-flex rounded-full bg-public-danger-soft px-2.5 py-1 text-xs font-semibold text-public-danger">
                                                        {product.stock_quantity}
                                                    </span>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </div>
        </OwnerLayout>
    );
}
