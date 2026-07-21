import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import { useI18n } from '@/i18n';
import { Head, Link } from '@inertiajs/react';

type OrderRow = {
    order_number: string;
    status: string;
    total_amount: number;
    currency: string;
    placed_at: string | null;
};

export default function Orders({
    store,
    appearance,
    orders,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    orders: OrderRow[];
}) {
    const { enumLabel, formatCurrency, t } = useI18n();
    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('miniapp.orders')} · ${store.name}`} />
            <h2 className="mb-3 text-lg font-semibold">{t('miniapp.myOrders')}</h2>
            {orders.length === 0 ? (
                <div className="rounded-lg border border-dashed p-6 text-center text-sm opacity-70">
                    {t('orders.noOrders')}
                    <div className="mt-3">
                        <Link
                            href={route('miniapp.catalog', store.slug)}
                            className="underline"
                            style={{ color: appearance.theme.primary_color }}
                        >
                            {t('miniapp.startShopping')}
                        </Link>
                    </div>
                </div>
            ) : (
                <ul className="space-y-3">
                    {orders.map((order) => (
                        <li key={order.order_number}>
                            <Link
                                href={route('miniapp.orders.show', [
                                    store.slug,
                                    order.order_number,
                                ])}
                                className="block rounded border bg-white/70 p-3 text-sm"
                            >
                                <div className="font-medium">
                                    {order.order_number}
                                </div>
                                <div className="mt-1 opacity-80">
                                    {enumLabel(order.status)} · {formatCurrency(order.total_amount, order.currency)}
                                </div>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </MiniAppStorefrontLayout>
    );
}
