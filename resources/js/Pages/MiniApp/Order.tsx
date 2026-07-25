import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import MiniAppSection from '@/Components/MiniApp/MiniAppSection';
import MiniAppStatusBadge from '@/Components/MiniApp/MiniAppStatusBadge';
import MiniAppSurface from '@/Components/MiniApp/MiniAppSurface';
import { useI18n } from '@/i18n';
import { Head, Link } from '@inertiajs/react';

type TimelineStep = {
    key: string;
    label: string;
    reached: boolean;
    current: boolean;
};

type Order = {
    order_number: string;
    status: string;
    total_amount: number;
    subtotal_amount: number;
    currency: string;
    placed_at: string | null;
    timeline: TimelineStep[];
    shipping: {
        method: string | null;
        amount_minor: number;
        currency: string;
        description: string | null;
    } | null;
    digital_downloads: {
        eligible: boolean;
        state: string;
        files_count: number;
    } | null;
    items: Array<{
        product_name: string;
        product_type: string;
        quantity: number;
        line_total: number;
        currency: string;
        variant_sku?: string | null;
        variant_options?: Array<{ name: string; value: string }>;
    }>;
};

type Payment = {
    public_reference: string;
    status: string;
    method: string | null;
    amount_minor: number;
    currency: string;
} | null;

export default function Order({
    store,
    appearance,
    order,
    payment,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    order: Order;
    payment: Payment;
}) {
    const { enumLabel, formatCurrency, formatDate, t } = useI18n();
    const digitalMessage = (state: string): string => {
        switch (state) {
            case 'available':
                return t('miniapp.downloadsReady');
            case 'awaiting_payment':
                return t('miniapp.downloadsAfterPayment');
            case 'entitlement_inactive':
                return t('miniapp.downloadsSoon');
            case 'cancelled':
                return t('miniapp.downloadsUnavailableCancelled');
            default:
                return t('miniapp.noDownloadsForOrder');
        }
    };

    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('orders.orderTitle')} · ${order.order_number}`} />

            <header className="mb-4">
                <h1 className="text-lg font-semibold text-public-fg">{order.order_number}</h1>
                <p className="mt-0.5 text-sm text-public-muted">
                    {order.placed_at
                        ? t('miniapp.orderPlaced', { date: formatDate(order.placed_at) })
                        : t('miniapp.orderDetails')}
                </p>
                <div className="mt-2">
                    <MiniAppStatusBadge
                        variant={
                            ['completed', 'delivered', 'paid'].includes(order.status)
                                ? 'success'
                                : ['cancelled', 'failed', 'refunded'].includes(order.status)
                                  ? 'danger'
                                  : 'warning'
                        }
                    >
                        {enumLabel(order.status)}
                    </MiniAppStatusBadge>
                </div>
            </header>

            <MiniAppSection title={t('common.status')} className="mb-4">
                <MiniAppSurface>
                    <ol className="space-y-3">
                        {order.timeline.map((step) => (
                            <li
                                key={step.key}
                                className="flex items-start gap-3 text-sm"
                                style={{ opacity: step.reached ? 1 : 0.4 }}
                            >
                                <span
                                    className="mt-1.5 flex h-3 w-3 shrink-0 rounded-full ring-2 ring-offset-2 ring-offset-public-elevated"
                                    style={{
                                        backgroundColor: step.reached
                                            ? appearance.theme.primary_color
                                            : 'transparent',
                                        borderColor: step.reached
                                            ? appearance.theme.primary_color
                                            : appearance.theme.secondary_color,
                                        borderWidth: step.reached ? 0 : 2,
                                        fontWeight: step.current ? 600 : 400,
                                    }}
                                    aria-hidden
                                />
                                <span
                                    className={
                                        step.current
                                            ? 'font-semibold text-public-fg'
                                            : 'text-public-muted'
                                    }
                                >
                                    {step.label}
                                </span>
                            </li>
                        ))}
                    </ol>
                </MiniAppSurface>
            </MiniAppSection>

            <MiniAppSection title={t('miniapp.items')} className="mb-4">
                <MiniAppSurface className="divide-y divide-public-border p-0">
                    {order.items.map((item, i) => (
                        <div key={i} className="flex items-start justify-between gap-3 px-4 py-3 text-sm">
                            <div className="min-w-0">
                                <p className="font-medium text-public-fg">{item.product_name}</p>
                                {item.variant_options &&
                                    item.variant_options.length > 0 && (
                                        <p className="mt-0.5 text-xs text-public-muted">
                                            {item.variant_options
                                                .map(
                                                    (opt) =>
                                                        `${opt.name}: ${opt.value}`,
                                                )
                                                .join(' · ')}
                                        </p>
                                    )}
                                {item.variant_sku && (
                                    <p
                                        className="mt-0.5 text-[11px] text-public-muted/80"
                                        dir="ltr"
                                    >
                                        SKU: {item.variant_sku}
                                    </p>
                                )}
                                <p className="mt-0.5 text-xs text-public-muted">
                                    {enumLabel(item.product_type)} · × {item.quantity}
                                </p>
                            </div>
                            <span className="shrink-0 font-semibold">
                                {formatCurrency(item.line_total, item.currency)}
                            </span>
                        </div>
                    ))}
                    <div className="flex justify-between px-4 py-3 text-sm font-bold">
                        <span>{t('common.total')}</span>
                        <span style={{ color: appearance.theme.primary_color }}>
                            {formatCurrency(order.total_amount, order.currency)}
                        </span>
                    </div>
                </MiniAppSurface>
            </MiniAppSection>

            {order.shipping && (
                <MiniAppSection title={t('orders.shipping')} className="mb-4">
                    <MiniAppSurface className="text-sm">
                        <p className="font-medium text-public-fg">
                            {order.shipping.method ?? t('orders.shipping')} ·{' '}
                            {formatCurrency(order.shipping.amount_minor, order.shipping.currency)}
                        </p>
                        {order.shipping.description && (
                            <p className="mt-1 text-public-muted">
                                {order.shipping.description}
                            </p>
                        )}
                    </MiniAppSurface>
                </MiniAppSection>
            )}

            <MiniAppSection title={t('orders.paymentStatus')} className="mb-4">
                <MiniAppSurface className="text-sm">
                    {payment ? (
                        <>
                            <div className="flex flex-wrap items-center gap-2">
                                <MiniAppStatusBadge
                                    variant={
                                        ['succeeded', 'paid', 'completed'].includes(
                                            payment.status,
                                        )
                                            ? 'success'
                                            : ['failed', 'rejected', 'cancelled'].includes(
                                                    payment.status,
                                                )
                                              ? 'danger'
                                              : 'warning'
                                    }
                                >
                                    {enumLabel(payment.status)}
                                </MiniAppStatusBadge>
                                {payment.method && (
                                    <span className="text-public-muted">
                                        {enumLabel(payment.method)}
                                    </span>
                                )}
                            </div>
                            <p className="mt-2 font-semibold tabular-nums text-public-fg">
                                {formatCurrency(payment.amount_minor, payment.currency)}
                            </p>
                            <Link
                                href={route('miniapp.payments.show', [
                                    store.slug,
                                    payment.public_reference,
                                ])}
                                className="mt-3 inline-flex min-h-10 items-center text-sm font-semibold underline"
                                style={{ color: appearance.theme.primary_color }}
                            >
                                {t('miniapp.reviewPayment')}
                            </Link>
                        </>
                    ) : (
                        <Link
                            href={route('miniapp.orders.pay', [
                                store.slug,
                                order.order_number,
                            ])}
                            className="inline-flex min-h-11 w-full items-center justify-center rounded-xl px-4 text-sm font-semibold text-white shadow-public-sm"
                            style={{ backgroundColor: appearance.theme.primary_color }}
                        >
                            {t('miniapp.payNow')}
                        </Link>
                    )}
                </MiniAppSurface>
            </MiniAppSection>

            {order.digital_downloads &&
                order.digital_downloads.state !== 'no_digital_items' && (
                    <MiniAppSection title={t('miniapp.digitalDownloads')}>
                        <MiniAppSurface className="text-sm">
                            <p className="text-public-muted">
                                {digitalMessage(order.digital_downloads.state)}
                            </p>
                            {order.digital_downloads.eligible && (
                                <Link
                                    href={route('miniapp.downloads.index', store.slug)}
                                    className="mt-3 inline-flex min-h-10 items-center text-sm font-semibold underline"
                                    style={{ color: appearance.theme.primary_color }}
                                >
                                    {t('miniapp.openDownloads')}
                                </Link>
                            )}
                        </MiniAppSurface>
                    </MiniAppSection>
                )}

            <div className="mt-6">
                <Link
                    href={route('miniapp.catalog', store.slug)}
                    className="flex min-h-11 w-full items-center justify-center rounded-xl border border-public-border bg-public-elevated text-sm font-semibold text-public-fg"
                >
                    {t('miniapp.continueShopping')}
                </Link>
            </div>
        </MiniAppStorefrontLayout>
    );
}
