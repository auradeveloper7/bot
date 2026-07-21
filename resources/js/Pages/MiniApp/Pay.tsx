import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import { useI18n } from '@/i18n';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Order = {
    order_number: string;
    total_amount: number;
    currency: string;
    status: string;
};

export default function Pay({
    store,
    appearance,
    order,
    payment_methods,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    order: Order;
    payment_methods: string[];
}) {
    const { enumLabel, errorMessage, formatCurrency, t } = useI18n();
    const form = useForm({
        method: payment_methods[0] ?? 'card_to_card',
        idempotency_key: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(
            route('miniapp.orders.pay.store', [store.slug, order.order_number]),
        );
    };

    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('miniapp.payOrder')} · ${order.order_number}`} />
            <h2 className="mb-2 text-lg font-semibold">{t('miniapp.payOrder')}</h2>
            <p className="text-sm">
                {order.order_number} · {formatCurrency(order.total_amount, order.currency)}
            </p>
            <p className="mt-1 text-xs opacity-70">{t('common.status')}: {enumLabel(order.status)}</p>

            {payment_methods.length === 0 ? (
                <div className="mt-4 rounded bg-amber-50 px-3 py-3 text-sm text-amber-800">
                    {t('miniapp.paymentUnavailable')}
                    <div className="mt-2">
                        <Link
                            href={route('miniapp.orders.show', [
                                store.slug,
                                order.order_number,
                            ])}
                            className="underline"
                        >
                            {t('miniapp.backToOrder')}
                        </Link>
                    </div>
                </div>
            ) : (
                <form onSubmit={submit} className="mt-4 space-y-3">
                    <label className="block text-sm">
                        {t('common.method')}
                        <select
                            className="mt-1 w-full rounded border px-3 py-2"
                            value={form.data.method}
                            onChange={(e) =>
                                form.setData('method', e.target.value)
                            }
                        >
                            {payment_methods.map((m) => (
                                <option key={m} value={m}>
                                    {enumLabel(m)}
                                </option>
                            ))}
                        </select>
                    </label>
                    {form.errors.method && (
                        <p className="text-sm text-red-600">
                            {errorMessage(form.errors.method)}
                        </p>
                    )}
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="w-full rounded px-4 py-2 text-white disabled:opacity-50"
                        style={{
                            backgroundColor: appearance.theme.primary_color,
                        }}
                    >
                        {form.processing ? t('common.loading') : t('common.continue')}
                    </button>
                </form>
            )}
        </MiniAppStorefrontLayout>
    );
}
