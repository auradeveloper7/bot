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

export default function Index({
    orders,
}: PageProps<{
    orders: OrderRow[];
}>) {
    const { enumLabel, formatCurrency, formatDate, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('orders.title')}
                </h2>
            }
        >
            <Head title={t('orders.title')} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('orders.number')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.status')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('common.total')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('orders.items')}
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium text-gray-500">
                                        {t('orders.placed')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {orders.map((order) => (
                                    <tr key={order.id}>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={route(
                                                    'store.orders.show',
                                                    order.id,
                                                )}
                                                className="text-indigo-600 hover:underline"
                                            >
                                                {order.order_number}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3">
                                            {enumLabel(order.status)}
                                        </td>
                                        <td className="px-4 py-3">
                                            {formatCurrency(order.total_amount, order.currency)}
                                        </td>
                                        <td className="px-4 py-3">
                                            {order.item_count}
                                        </td>
                                        <td className="px-4 py-3">
                                            {formatDate(order.placed_at)}
                                        </td>
                                    </tr>
                                ))}
                                {orders.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            {t('orders.noOrders')}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
