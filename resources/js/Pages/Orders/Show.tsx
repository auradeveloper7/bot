import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type OrderItem = {
    id: number;
    product_name: string;
    product_sku: string | null;
    product_type: string;
    quantity: number;
    unit_price: number;
    line_total: number;
    currency: string;
};

type OrderPayload = {
    id: number;
    order_number: string;
    status: string;
    currency: string;
    subtotal_amount: number;
    shipping_amount_minor: number;
    shipping_method: string | null;
    shipping_required: boolean;
    total_amount: number;
    notes: string | null;
    placed_at: string | null;
    items: OrderItem[];
};

export default function Show({
    order,
}: PageProps<{
    order: OrderPayload;
}>) {
    const { enumLabel, formatCurrency, formatDate, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('orders.orderTitle')} {order.order_number}
                </h2>
            }
        >
            <Head title={`${t('orders.orderTitle')} ${order.order_number}`} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <Link
                        href={route('store.orders.index')}
                        className="text-sm text-indigo-600 hover:underline"
                    >
                        {t('common.backToOrders')}
                    </Link>

                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        <dl className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt className="text-sm text-gray-500">{t('common.status')}</dt>
                                <dd className="font-medium">{enumLabel(order.status)}</dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">{t('common.total')}</dt>
                                <dd className="font-medium">
                                    {formatCurrency(order.total_amount, order.currency)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('common.subtotal')}
                                </dt>
                                <dd className="font-medium">
                                    {formatCurrency(order.subtotal_amount, order.currency)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('orders.shipping')}
                                </dt>
                                <dd className="font-medium">
                                    {order.shipping_required
                                        ? `${formatCurrency(order.shipping_amount_minor, order.currency)} (${order.shipping_method ?? t('common.notAvailable')})`
                                        : t('common.notRequired')}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">{t('orders.placed')}</dt>
                                <dd className="font-medium">
                                    {formatDate(order.placed_at)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">{t('common.notes')}</dt>
                                <dd className="font-medium">
                                    {order.notes ?? '—'}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('orders.product')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('orders.qty')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('orders.unit')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('orders.line')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {order.items.map((item) => (
                                    <tr key={item.id}>
                                        <td className="px-4 py-3">
                                            <div>{item.product_name}</div>
                                            <div className="text-xs text-gray-500">
                                                {enumLabel(item.product_type)}
                                                {item.product_sku
                                                    ? ` · ${item.product_sku}`
                                                    : ''}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {item.quantity}
                                        </td>
                                        <td className="px-4 py-3">
                                            {formatCurrency(item.unit_price, item.currency)}
                                        </td>
                                        <td className="px-4 py-3">
                                            {formatCurrency(item.line_total, item.currency)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
