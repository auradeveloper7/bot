import MiniAppStorefrontLayout, {
    NAV_BOTTOM,
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import MiniAppEmptyState from '@/Components/MiniApp/MiniAppEmptyState';
import MiniAppPageTitle from '@/Components/MiniApp/MiniAppPageTitle';
import MiniAppSection from '@/Components/MiniApp/MiniAppSection';
import MiniAppSurface from '@/Components/MiniApp/MiniAppSurface';
import { useI18n } from '@/i18n';
import { telegramHapticSuccess } from '@/lib/telegramWebApp';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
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
        variant_sku?: string | null;
        variant_options?: Array<{ name: string; value: string }>;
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
    customer,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    cart: Cart;
    shipping: Shipping;
    payment_methods: string[];
    customer: { name: string; mobile: string | null };
}) {
    const { enumLabel, errorMessage, formatCurrency, t } = useI18n();
    const pageErrors = (usePage().props.errors ?? {}) as Record<string, string>;
    const form = useForm({
        mobile: customer.mobile ?? '',
        notes: '',
        shipping_address: {
            line1: '',
            city: '',
            postal_code: '',
            country: 'IR',
        },
    });
    const accent = appearance.theme.primary_color;
    const stockError =
        pageErrors.cart || pageErrors.quantity || pageErrors.product_id || '';

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (form.processing) {
            return;
        }
        form.post(route('miniapp.checkout.place', store.slug), {
            onSuccess: () => telegramHapticSuccess(),
        });
    };

    const total =
        cart.subtotal_amount +
        (shipping.required ? shipping.amount_minor : 0);

    const shippingLabel = shipping.skipped
        ? t('common.notRequired')
        : shipping.method
          ? enumLabel(shipping.method) !== shipping.method
            ? enumLabel(shipping.method)
            : shipping.method
          : t('orders.shipping');

    if (cart.item_count < 1) {
        return (
            <MiniAppStorefrontLayout store={store} appearance={appearance}>
                <Head title={`${t('miniapp.checkout')} · ${store.name}`} />
                <MiniAppEmptyState
                    title={t('miniapp.nothingToCheckout')}
                    actionLabel={t('miniapp.backToCart')}
                    actionHref={route('miniapp.cart', store.slug)}
                />
            </MiniAppStorefrontLayout>
        );
    }

    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('miniapp.checkout')} · ${store.name}`} />
            <MiniAppPageTitle title={t('miniapp.checkout')} />

            <form onSubmit={submit} className="space-y-4 pb-28">
                <MiniAppSection title={t('miniapp.items')}>
                    <MiniAppSurface className="divide-y divide-public-border !p-0">
                        {cart.items.map((item, i) => (
                            <div
                                key={i}
                                className="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                            >
                                <div className="min-w-0">
                                    <p className="truncate font-semibold text-public-fg">
                                        {item.product_name}
                                    </p>
                                    {item.variant_options &&
                                        item.variant_options.length > 0 && (
                                            <p className="mt-0.5 text-xs text-public-muted">
                                                {item.variant_options
                                                    .map(
                                                        (opt) =>
                                                            `${opt.name}: ${opt.value}`,
                                                    )
                                                    .join(' · ')}
                                            </p>
                                        )}
                                    {item.variant_sku && (
                                        <p
                                            className="mt-0.5 text-[11px] text-public-muted/80"
                                            dir="ltr"
                                        >
                                            SKU: {item.variant_sku}
                                        </p>
                                    )}
                                    <p className="mt-0.5 text-xs text-public-muted">
                                        {t('common.quantity')}: {item.quantity}
                                    </p>
                                </div>
                                <span
                                    className="shrink-0 font-bold tabular-nums"
                                    style={{ color: accent }}
                                >
                                    {formatCurrency(item.line_total, item.currency || 'IRR')}
                                </span>
                            </div>
                        ))}
                    </MiniAppSurface>
                </MiniAppSection>

                <MiniAppSection title={t('miniapp.customerMobile')}>
                    <MiniAppSurface>
                        <input
                            className="public-input"
                            inputMode="numeric"
                            pattern="09[0-9]{9}"
                            maxLength={11}
                            placeholder="09xxxxxxxxx"
                            value={form.data.mobile}
                            onChange={(e) => form.setData('mobile', e.target.value)}
                            required
                            dir="ltr"
                            aria-label={t('miniapp.customerMobile')}
                        />
                        {form.errors.mobile && (
                            <p className="mt-2 text-sm text-public-danger" role="alert">
                                {errorMessage(form.errors.mobile)}
                            </p>
                        )}
                    </MiniAppSurface>
                </MiniAppSection>

                {shipping.requires_customer_address && (
                    <MiniAppSection title={t('orders.shipping')}>
                        <MiniAppSurface className="space-y-3">
                            <input
                                className="public-input"
                                placeholder={t('miniapp.address')}
                                value={form.data.shipping_address.line1}
                                onChange={(e) =>
                                    form.setData('shipping_address', {
                                        ...form.data.shipping_address,
                                        line1: e.target.value,
                                    })
                                }
                                required
                                aria-label={t('miniapp.address')}
                            />
                            <input
                                className="public-input"
                                placeholder={t('miniapp.city')}
                                value={form.data.shipping_address.city}
                                onChange={(e) =>
                                    form.setData('shipping_address', {
                                        ...form.data.shipping_address,
                                        city: e.target.value,
                                    })
                                }
                                required
                                aria-label={t('miniapp.city')}
                            />
                            <div className="grid grid-cols-2 gap-3">
                                <input
                                    className="public-input"
                                    placeholder={t('miniapp.postalCode')}
                                    value={form.data.shipping_address.postal_code}
                                    onChange={(e) =>
                                        form.setData('shipping_address', {
                                            ...form.data.shipping_address,
                                            postal_code: e.target.value,
                                        })
                                    }
                                    required
                                    aria-label={t('miniapp.postalCode')}
                                />
                                <input
                                    className="public-input"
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
                                    aria-label={t('miniapp.country')}
                                />
                            </div>
                            {form.errors.shipping_address && (
                                <p className="text-sm text-public-danger" role="alert">
                                    {errorMessage(String(form.errors.shipping_address))}
                                </p>
                            )}
                        </MiniAppSurface>
                    </MiniAppSection>
                )}

                <MiniAppSection title={t('common.notes')}>
                    <textarea
                        className="public-input min-h-24"
                        placeholder={t('miniapp.notesOptional')}
                        value={form.data.notes}
                        onChange={(e) => form.setData('notes', e.target.value)}
                        aria-label={t('miniapp.notesOptional')}
                    />
                </MiniAppSection>

                {stockError && (
                    <p
                        className="rounded-xl border border-public-danger/30 bg-public-danger-soft px-3 py-2.5 text-sm text-public-danger"
                        role="alert"
                    >
                        {errorMessage(stockError)}
                    </p>
                )}

                <MiniAppSection title={t('common.total')}>
                    <MiniAppSurface className="space-y-2.5 text-sm">
                        <div className="flex justify-between">
                            <span className="text-public-muted">{t('common.subtotal')}</span>
                            <span className="font-semibold tabular-nums">
                                {formatCurrency(cart.subtotal_amount, cart.currency ?? 'IRR')}
                            </span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-public-muted">
                                {t('orders.shipping')}
                                {shippingLabel ? ` (${shippingLabel})` : ''}
                            </span>
                            <span className="tabular-nums">
                                {formatCurrency(
                                    shipping.required ? shipping.amount_minor : 0,
                                    shipping.currency || 'IRR',
                                )}
                            </span>
                        </div>
                        <div className="flex justify-between border-t border-public-border pt-2.5 text-base font-bold">
                            <span>{t('common.total')}</span>
                            <span className="tabular-nums" style={{ color: accent }}>
                                {formatCurrency(total, cart.currency ?? shipping.currency ?? 'IRR')}
                            </span>
                        </div>
                    </MiniAppSurface>
                </MiniAppSection>

                {payment_methods.length === 0 ? (
                    <p className="rounded-xl border border-amber-300/50 bg-amber-50 px-3 py-2.5 text-xs text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                        {t('miniapp.noPaymentMethods')}
                    </p>
                ) : (
                    <MiniAppSurface className="text-sm">
                        <p className="font-semibold text-public-fg">
                            {t('miniapp.paymentAfterOrder')}
                        </p>
                        <p className="mt-1 text-public-muted">
                            {payment_methods.map((m) => enumLabel(m)).join(' · ')}
                        </p>
                    </MiniAppSurface>
                )}

                <div className="pt-1">
                    <Link
                        href={route('miniapp.cart', store.slug)}
                        className="text-sm font-medium text-public-muted underline"
                    >
                        {t('miniapp.backToCart')}
                    </Link>
                </div>

                <div
                    className="fixed inset-x-0 z-20 mx-auto max-w-md border-t border-public-border bg-public-elevated/95 px-3.5 py-3 shadow-[0_-8px_24px_-18px_rgba(15,23,42,0.35)] backdrop-blur-sm sm:max-w-lg sm:px-4"
                    style={{ bottom: NAV_BOTTOM }}
                >
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="flex min-h-12 w-full items-center justify-center rounded-xl px-4 text-sm font-bold text-white shadow-public-sm transition active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-public-ring"
                        style={{ backgroundColor: accent }}
                    >
                        {form.processing
                            ? t('miniapp.placingOrder')
                            : `${t('miniapp.placeOrder')} · ${formatCurrency(total, cart.currency ?? shipping.currency ?? 'IRR')}`}
                    </button>
                </div>
            </form>
        </MiniAppStorefrontLayout>
    );
}
