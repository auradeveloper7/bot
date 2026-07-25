import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import MiniAppPageTitle from '@/Components/MiniApp/MiniAppPageTitle';
import MiniAppSurface from '@/Components/MiniApp/MiniAppSurface';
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
    card_to_card_unavailable_reason,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    order: Order;
    payment_methods: string[];
    card_to_card_unavailable_reason?: string | null;
}) {
    const { enumLabel, errorMessage, formatCurrency, t } = useI18n();
    const form = useForm({
        method: payment_methods[0] ?? '',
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
            <MiniAppPageTitle
                title={t('miniapp.payOrder')}
                subtitle={`${order.order_number} · ${formatCurrency(order.total_amount, order.currency)}`}
            />

            <p className="mb-4 text-sm text-public-muted">
                {t('common.status')}: {enumLabel(order.status)}
            </p>

            {card_to_card_unavailable_reason === 'card_destination_missing' && (
                <MiniAppSurface className="mb-4 border-amber-300/50 bg-amber-50 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                    {t('miniapp.cardDestinationMissing')}
                </MiniAppSurface>
            )}

            {payment_methods.length === 0 ? (
                <MiniAppSurface className="border-amber-300/50 bg-amber-50 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                    {card_to_card_unavailable_reason === 'card_destination_missing'
                        ? t('miniapp.cardDestinationMissing')
                        : t('miniapp.paymentUnavailable')}
                    <div className="mt-3">
                        <Link
                            href={route('miniapp.orders.show', [
                                store.slug,
                                order.order_number,
                            ])}
                            className="font-semibold underline"
                        >
                            {t('miniapp.backToOrder')}
                        </Link>
                    </div>
                </MiniAppSurface>
            ) : (
                <form onSubmit={submit} className="space-y-4">
                    <fieldset>
                        <legend className="mb-2 text-sm font-semibold text-public-fg">
                            {t('common.method')}
                        </legend>
                        <div className="space-y-2">
                            {payment_methods.map((m) => {
                                const selected = form.data.method === m;
                                return (
                                    <label
                                        key={m}
                                        className={`flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 text-sm transition ${
                                            selected
                                                ? 'border-public-primary bg-public-soft'
                                                : 'border-public-border bg-public-elevated hover:border-public-border-strong'
                                        }`}
                                    >
                                        <input
                                            type="radio"
                                            name="method"
                                            className="h-4 w-4 border-public-border text-public-primary focus:ring-public-ring"
                                            value={m}
                                            checked={selected}
                                            onChange={() => form.setData('method', m)}
                                        />
                                        <span className="font-medium">{enumLabel(m)}</span>
                                    </label>
                                );
                            })}
                        </div>
                    </fieldset>

                    {form.errors.method && (
                        <p className="text-sm text-public-danger" role="alert">
                            {errorMessage(form.errors.method)}
                        </p>
                    )}

                    <button
                        type="submit"
                        disabled={form.processing || !form.data.method}
                        className="flex min-h-12 w-full items-center justify-center rounded-xl px-4 text-sm font-semibold text-white shadow-public-sm transition disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-public-ring"
                        style={{ backgroundColor: appearance.theme.primary_color }}
                    >
                        {form.processing ? t('common.loading') : t('common.continue')}
                    </button>
                </form>
            )}
        </MiniAppStorefrontLayout>
    );
}
