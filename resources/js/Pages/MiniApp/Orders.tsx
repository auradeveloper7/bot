import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import MiniAppEmptyState from '@/Components/MiniApp/MiniAppEmptyState';
import MiniAppPageTitle from '@/Components/MiniApp/MiniAppPageTitle';
import MiniAppStatusBadge from '@/Components/MiniApp/MiniAppStatusBadge';
import { IconChevronRight } from '@/Components/MiniApp/MiniAppIcons';
import { useI18n } from '@/i18n';
import { Head, Link } from '@inertiajs/react';

type OrderRow = {
    order_number: string;
    status: string;
    total_amount: number;
    currency: string;
    placed_at: string | null;
};

function orderStatusVariant(
    status: string,
): 'primary' | 'success' | 'warning' | 'danger' | 'neutral' {
    if (['completed', 'delivered', 'paid', 'succeeded'].includes(status)) {
        return 'success';
    }
    if (['cancelled', 'failed', 'refunded'].includes(status)) {
        return 'danger';
    }
    if (['pending', 'awaiting_payment', 'processing', 'awaiting_review'].includes(status)) {
        return 'warning';
    }
    return 'neutral';
}

export default function Orders({
    store,
    appearance,
    orders,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    orders: OrderRow[];
}) {
    const { enumLabel, formatCurrency, formatDate, t } = useI18n();
    const accent = appearance.theme.primary_color;

    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('miniapp.orders')} · ${store.name}`} />
            <MiniAppPageTitle title={t('miniapp.myOrders')} />

            {orders.length === 0 ? (
                <MiniAppEmptyState
                    title={t('orders.noOrders')}
                    description={t('orders.noOrdersHint')}
                    actionLabel={t('miniapp.startShopping')}
                    actionHref={route('miniapp.catalog', store.slug)}
                />
            ) : (
                <ul className="space-y-3">
                    {orders.map((order) => (
                        <li key={order.order_number}>
                            <div className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm">
                                <div className="flex items-start gap-3">
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <p className="text-sm font-bold text-public-fg">
                                                {t('miniapp.orderNumber')}: {order.order_number}
                                            </p>
                                            <MiniAppStatusBadge
                                                variant={orderStatusVariant(order.status)}
                                            >
                                                {enumLabel(order.status)}
                                            </MiniAppStatusBadge>
                                        </div>
                                        <p className="mt-1.5 text-xs text-public-muted">
                                            {order.placed_at
                                                ? formatDate(order.placed_at)
                                                : t('miniapp.orderDetails')}
                                        </p>
                                        <p
                                            className="mt-2 text-base font-bold tabular-nums"
                                            style={{ color: accent }}
                                        >
                                            {formatCurrency(order.total_amount, order.currency)}
                                        </p>
                                    </div>
                                    <IconChevronRight className="mt-1 h-5 w-5 shrink-0 text-public-muted" />
                                </div>
                                <Link
                                    href={route('miniapp.orders.show', [
                                        store.slug,
                                        order.order_number,
                                    ])}
                                    className="mt-3 flex min-h-10 w-full items-center justify-center rounded-xl text-sm font-bold text-white"
                                    style={{ backgroundColor: accent }}
                                >
                                    {t('miniapp.viewOrderDetails')}
                                </Link>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </MiniAppStorefrontLayout>
    );
}
