import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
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
            <h2 className="mb-1 text-lg font-semibold">{order.order_number}</h2>
            <p className="mb-4 text-sm opacity-70">
                {order.placed_at
                    ? t('miniapp.orderPlaced', { date: formatDate(order.placed_at) })
                    : t('miniapp.orderDetails')}
            </p>

            <section className="mb-5">
                <h3 className="mb-2 text-sm font-semibold">{t('common.status')}</h3>
                <ol className="space-y-2">
                    {order.timeline.map((step) => (
                        <li
                            key={step.key}
                            className="flex items-center gap-2 text-sm"
                            style={{
                                opacity: step.reached ? 1 : 0.45,
                                fontWeight: step.current ? 600 : 400,
                            }}
                        >
                            <span
                                className="inline-block h-2 w-2 rounded-full"
                                style={{
                                    backgroundColor: step.reached
                                        ? appearance.theme.primary_color
                                        : appearance.theme.secondary_color,
                                }}
                            />
                            {step.label}
                        </li>
                    ))}
                </ol>
            </section>

            <section className="mb-5 text-sm">
                <h3 className="mb-2 font-semibold">{t('miniapp.items')}</h3>
                <ul className="space-y-2">
                    {order.items.map((item, i) => (
                        <li key={i}>
                            {item.product_name} × {item.quantity} —{' '}
                            {formatCurrency(item.line_total, item.currency)}
                            <span className="ms-1 text-xs opacity-60">
                                ({enumLabel(item.product_type)})
                            </span>
                        </li>
                    ))}
                </ul>
                <p className="mt-3 font-semibold">
                    {t('common.total')}: {formatCurrency(order.total_amount, order.currency)}
                </p>
            </section>

            {order.shipping && (
                <section className="mb-5 rounded border bg-white/60 p-3 text-sm">
                    <h3 className="mb-1 font-semibold">{t('orders.shipping')}</h3>
                    <p>
                        {order.shipping.method ?? t('orders.shipping')} ·{' '}
                        {formatCurrency(order.shipping.amount_minor, order.shipping.currency)}
                    </p>
                    {order.shipping.description && (
                        <p className="mt-1 opacity-70">
                            {order.shipping.description}
                        </p>
                    )}
                </section>
            )}

            <section className="mb-5 rounded border bg-white/60 p-3 text-sm">
                <h3 className="mb-1 font-semibold">{t('orders.paymentStatus')}</h3>
                {payment ? (
                    <>
                        <p>
                            {enumLabel(payment.status)}
                            {payment.method ? ` · ${enumLabel(payment.method)}` : ''}
                        </p>
                        <Link
                            href={route('miniapp.payments.show', [
                                store.slug,
                                payment.public_reference,
                            ])}
                            className="mt-2 inline-block underline"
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
                        className="mt-1 inline-block rounded px-4 py-2 text-white"
                        style={{
                            backgroundColor: appearance.theme.primary_color,
                        }}
                    >
                        {t('miniapp.payNow')}
                    </Link>
                )}
            </section>

            {order.digital_downloads &&
                order.digital_downloads.state !== 'no_digital_items' && (
                    <section className="rounded border bg-white/60 p-3 text-sm">
                        <h3 className="mb-1 font-semibold">{t('miniapp.digitalDownloads')}</h3>
                        <p>{digitalMessage(order.digital_downloads.state)}</p>
                        {order.digital_downloads.eligible && (
                            <Link
                                href={route('miniapp.downloads.index', store.slug)}
                                className="mt-2 inline-block underline"
                                style={{
                                    color: appearance.theme.primary_color,
                                }}
                            >
                                {t('miniapp.openDownloads')}
                            </Link>
                        )}
                    </section>
                )}
        </MiniAppStorefrontLayout>
    );
}
