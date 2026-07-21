import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type PaymentPayload = {
    public_reference: string;
    status: string;
    method: string;
    amount_minor: number;
    currency: string;
    failure_reason: string | null;
} | null;

export default function PaymentStatus({
    order,
    payment,
}: PageProps<{
    order: {
        id: number;
        order_number: string;
        status: string;
        total_amount: number;
        currency: string;
    };
    payment: PaymentPayload;
}>) {
    const { enumLabel, formatCurrency, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('orders.orderPaymentStatus')}
                </h2>
            }
        >
            <Head title={`${t('orders.orderPaymentStatus')} · ${order.order_number}`} />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    <Link
                        href={route('store.orders.show', order.id)}
                        className="text-sm text-indigo-600 hover:underline"
                    >
                        {t('common.back')}
                    </Link>
                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        <dl className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt className="text-sm text-gray-500">{t('orders.orderTitle')}</dt>
                                <dd className="font-medium">
                                    {order.order_number}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('orders.orderStatus')}
                                </dt>
                                <dd className="font-medium">{enumLabel(order.status)}</dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">{t('common.total')}</dt>
                                <dd className="font-medium">
                                    {formatCurrency(order.total_amount, order.currency)}
                                </dd>
                            </div>
                        </dl>
                    </div>
                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        {payment ? (
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <dt className="text-sm text-gray-500">
                                        {t('orders.paymentRef')}
                                    </dt>
                                    <dd className="font-medium">
                                        {payment.public_reference}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-sm text-gray-500">
                                        {t('orders.paymentStatus')}
                                    </dt>
                                    <dd className="font-medium">
                                        {enumLabel(payment.status)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-sm text-gray-500">
                                        {t('common.method')}
                                    </dt>
                                    <dd className="font-medium">
                                        {enumLabel(payment.method)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-sm text-gray-500">
                                        {t('common.amount')}
                                    </dt>
                                    <dd className="font-medium">
                                        {formatCurrency(payment.amount_minor, payment.currency)}
                                    </dd>
                                </div>
                                {payment.failure_reason && (
                                    <div className="sm:col-span-2">
                                        <dt className="text-sm text-gray-500">
                                            {t('orders.failureReason')}
                                        </dt>
                                        <dd className="font-medium text-red-700">
                                            {payment.failure_reason}
                                        </dd>
                                    </div>
                                )}
                            </dl>
                        ) : (
                            <p className="text-sm text-gray-600">
                                {t('orders.noPaymentYet')}
                            </p>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
