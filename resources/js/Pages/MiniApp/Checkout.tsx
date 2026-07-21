import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import { useI18n } from '@/i18n';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Cart = {
    subtotal_amount: number;
    currency: string | null;
    item_count: number;
    items: Array<{
        product_name: string;
        quantity: number;
        line_total: number;
        currency: string;
    }>;
};

type Shipping = {
    required: boolean;
    skipped: boolean;
    method: string | null;
    amount_minor: number;
    currency: string;
    requires_customer_address: boolean;
};

export default function Checkout({
    store,
    appearance,
    cart,
    shipping,
    payment_methods,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    cart: Cart;
    shipping: Shipping;
    payment_methods: string[];
}) {
    const { errorMessage, formatCurrency, t } = useI18n();
    const form = useForm({
        notes: '',
        shipping_address: {
            line1: '',
            city: '',
            postal_code: '',
            country: 'IR',
        },
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('miniapp.checkout.place', store.slug));
    };

    const total =
        cart.subtotal_amount +
        (shipping.required ? shipping.amount_minor : 0);

    if (cart.item_count < 1) {
        return (
            <MiniAppStorefrontLayout store={store} appearance={appearance}>
                <Head title={`${t('miniapp.checkout')} · ${store.name}`} />
                <div className="rounded-lg border border-dashed p-6 text-center text-sm opacity-70">
                    {t('miniapp.nothingToCheckout')}
                    <div className="mt-3">
                        <Link
                            href={route('miniapp.cart', store.slug)}
                            className="underline"
                            style={{ color: appearance.theme.primary_color }}
                        >
                            {t('miniapp.backToCart')}
                        </Link>
                    </div>
                </div>
            </MiniAppStorefrontLayout>
        );
    }

    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('miniapp.checkout')} · ${store.name}`} />
            <h2 className="mb-3 text-lg font-semibold">{t('miniapp.checkout')}</h2>
            <ul className="mb-4 space-y-2 text-sm">
                {cart.items.map((item, i) => (
                    <li key={i}>
                        {item.product_name} × {item.quantity} — {formatCurrency(item.line_total, item.currency)}
                    </li>
                ))}
            </ul>
            <div className="mb-2 text-sm">
                {t('common.subtotal')}: {formatCurrency(cart.subtotal_amount, cart.currency)}
            </div>
            <div className="mb-2 text-sm">
                {t('orders.shipping')}
                {shipping.skipped
                    ? ` (${t('common.notRequired')})`
                    : shipping.method
                      ? ` (${shipping.method})`
                      : ''}
                : {formatCurrency(shipping.required ? shipping.amount_minor : 0, shipping.currency)}
            </div>
            <div className="mb-4 font-semibold">
                {t('common.total')}: {formatCurrency(total, cart.currency ?? shipping.currency)}
            </div>
            {payment_methods.length === 0 ? (
                <p className="mb-3 rounded bg-amber-50 px-3 py-2 text-xs text-amber-800">
                    {t('miniapp.noPaymentMethods')}
                </p>
            ) : (
                <p className="mb-3 text-xs opacity-70">
                    {t('miniapp.paymentAfterOrder')}: {payment_methods.join(', ')}
                </p>
            )}
            <form onSubmit={submit} className="space-y-3">
                {shipping.requires_customer_address && (
                    <div className="space-y-2">
                        <input
                            className="w-full rounded border px-3 py-2 text-sm"
                            placeholder={t('miniapp.address')}
                            value={form.data.shipping_address.line1}
                            onChange={(e) =>
                                form.setData('shipping_address', {
                                    ...form.data.shipping_address,
                                    line1: e.target.value,
                                })
                            }
                            required
                        />
                        <input
                            className="w-full rounded border px-3 py-2 text-sm"
                            placeholder={t('miniapp.city')}
                            value={form.data.shipping_address.city}
                            onChange={(e) =>
                                form.setData('shipping_address', {
                                    ...form.data.shipping_address,
                                    city: e.target.value,
                                })
                            }
                            required
                        />
                        <input
                            className="w-full rounded border px-3 py-2 text-sm"
                            placeholder={t('miniapp.postalCode')}
                            value={form.data.shipping_address.postal_code}
                            onChange={(e) =>
                                form.setData('shipping_address', {
                                    ...form.data.shipping_address,
                                    postal_code: e.target.value,
                                })
                            }
                            required
                        />
                        <input
                            className="w-full rounded border px-3 py-2 text-sm"
                            placeholder={t('miniapp.country')}
                            maxLength={2}
                            value={form.data.shipping_address.country}
                            onChange={(e) =>
                                form.setData('shipping_address', {
                                    ...form.data.shipping_address,
                                    country: e.target.value.toUpperCase(),
                                })
                            }
                            required
                        />
                    </div>
                )}
                {form.errors.shipping_address && (
                    <p className="text-sm text-red-600">
                        {errorMessage(String(form.errors.shipping_address))}
                    </p>
                )}
                <label className="block text-sm">
                    {t('miniapp.notesOptional')}
                    <textarea
                        className="mt-1 w-full rounded border px-3 py-2"
                        value={form.data.notes}
                        onChange={(e) => form.setData('notes', e.target.value)}
                    />
                </label>
                <button
                    type="submit"
                    disabled={form.processing}
                    className="w-full rounded px-4 py-2 text-white disabled:opacity-50"
                    style={{ backgroundColor: appearance.theme.primary_color }}
                >
                    {form.processing ? t('miniapp.placingOrder') : t('miniapp.placeOrder')}
                </button>
            </form>
        </MiniAppStorefrontLayout>
    );
}
