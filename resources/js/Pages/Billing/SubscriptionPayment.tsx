import CardDestinationPanel, {
    CardDestination,
} from '@/Components/Payments/CardDestinationPanel';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Payable = {
    type: string;
    id: number;
    label: string | null;
    amount_minor: number | null;
    currency: string | null;
    store_id: number;
};

export default function SubscriptionPayment({
    subscription,
    payable,
    methods,
    destination,
    card_to_card_unavailable_reason,
    status,
}: PageProps<{
    subscription: { id: number; status: string };
    payable: Payable;
    methods: string[];
    destination?: CardDestination | null;
    card_to_card_unavailable_reason?: string | null;
    status?: string;
}>) {
    const { enumLabel, formatCurrency, t } = useI18n();
    const form = useForm({
        method: methods[0] ?? '',
        idempotency_key: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('store.billing.subscription.pay.store'));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('billing.paySubscription')}
                </h2>
            }
        >
            <Head title={t('billing.paySubscription')} />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    {card_to_card_unavailable_reason ===
                        'card_destination_missing' && (
                        <div className="rounded-md bg-amber-50 p-3 text-sm text-amber-900">
                            {t('miniapp.cardDestinationMissing')}
                        </div>
                    )}
                    {destination && (
                        <CardDestinationPanel
                            destination={destination}
                            amountMinor={payable.amount_minor}
                            currency={payable.currency}
                        />
                    )}
                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        <dl className="mb-6 grid gap-3 sm:grid-cols-2">
                            <div>
                                <dt className="text-sm text-gray-500">{t('billing.plan')}</dt>
                                <dd className="font-medium">{payable.label}</dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('billing.subscriptionTitle')}
                                </dt>
                                <dd className="font-medium">
                                    {enumLabel(subscription.status)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">{t('common.amount')}</dt>
                                <dd className="font-medium">
                                    {formatCurrency(
                                        payable.amount_minor,
                                        payable.currency,
                                    )}
                                </dd>
                            </div>
                        </dl>
                        {methods.length === 0 ? (
                            <p className="text-sm text-amber-800">
                                {t('miniapp.paymentUnavailable')}
                            </p>
                        ) : (
                            <form onSubmit={submit} className="space-y-4">
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">
                                        {t('common.method')}
                                    </label>
                                    <select
                                        className="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                                        value={form.data.method}
                                        onChange={(e) =>
                                            form.setData('method', e.target.value)
                                        }
                                    >
                                        {methods.map((m) => (
                                            <option key={m} value={m}>
                                                {enumLabel(m)}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <button
                                    type="submit"
                                    disabled={form.processing || !form.data.method}
                                    className="rounded-md bg-gray-800 px-4 py-2 text-sm text-white"
                                >
                                    {t('billing.continueToPayment')}
                                </button>
                            </form>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
