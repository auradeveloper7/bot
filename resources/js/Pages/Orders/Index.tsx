import EmptyState from '@/Components/App/EmptyState';
import PageHeader from '@/Components/App/PageHeader';
import StatusBadge from '@/Components/App/StatusBadge';
import PublicButton from '@/Components/Public/PublicButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type OrderRow = {
    id: number;
    order_number: string;
    status: string;
    currency: string;
    total_amount: number;
    placed_at: string | null;
    item_count: number;
};

function orderStatusTone(
    status: string,
): 'neutral' | 'success' | 'warning' | 'danger' | 'info' {
    switch (status) {
        case 'paid':
        case 'succeeded':
        case 'completed':
            return 'success';
        case 'pending':
        case 'awaiting_payment':
        case 'awaiting_review':
        case 'processing':
            return 'warning';
        case 'cancelled':
        case 'failed':
            return 'danger';
        default:
            return 'neutral';
    }
}

export default function Index({
    orders,
}: PageProps<{
    orders: OrderRow[];
}>) {
    const { enumLabel, formatCurrency, formatDate, t } = useI18n();

    return (
        <AuthenticatedLayout
            header={<PageHeader title={t('orders.title')} />}
        >
            <Head title={t('orders.title')} />

            {orders.length === 0 ? (
                <EmptyState
                    compact
                    title={t('orders.noOrders')}
                    description={t('orders.noOrdersHint')}
                    action={
                        <PublicButton
                            href={route('store.products.index')}
                            variant="secondary"
                            className="min-h-10"
                        >
                            {t('common.products')}
                        </PublicButton>
                    }
                />
            ) : (
                <div className="space-y-2">
                    {orders.map((order) => (
                        <article
                            key={order.id}
                            className="flex items-center gap-3 rounded-public border border-public-border bg-public-elevated px-3 py-2.5"
                        >
                            <div className="min-w-0 flex-1">
                                <div className="flex items-center justify-between gap-2">
                                    <Link
                                        href={route(
                                            'store.orders.show',
                                            order.id,
                                        )}
                                        className="truncate text-sm font-medium text-public-fg hover:text-public-primary"
                                    >
                                        {order.order_number}
                                    </Link>
                                    <StatusBadge
                                        tone={orderStatusTone(order.status)}
                                    >
                                        {enumLabel(order.status)}
                                    </StatusBadge>
                                </div>
                                <p className="mt-0.5 truncate text-xs text-public-muted">
                                    {formatDate(order.placed_at)}
                                    <span className="mx-1.5 text-public-border">
                                        ·
                                    </span>
                                    <span className="font-medium text-public-fg">
                                        {formatCurrency(
                                            order.total_amount,
                                            order.currency,
                                        )}
                                    </span>
                                </p>
                            </div>

                            <PublicButton
                                href={route('store.orders.show', order.id)}
                                variant="ghost"
                                className="min-h-9 shrink-0 px-2.5 py-1.5 text-xs"
                            >
                                {t('common.details')}
                            </PublicButton>
                        </article>
                    ))}
                </div>
            )}
        </AuthenticatedLayout>
    );
}
