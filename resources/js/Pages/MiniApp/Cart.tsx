import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import MiniAppEmptyState from '@/Components/MiniApp/MiniAppEmptyState';
import MiniAppPageTitle from '@/Components/MiniApp/MiniAppPageTitle';
import MiniAppSurface from '@/Components/MiniApp/MiniAppSurface';
import { IconTrash } from '@/Components/MiniApp/MiniAppIcons';
import { ProductThumb } from '@/Components/ProductThumb';
import { useI18n } from '@/i18n';
import { resolveMiniAppProductImage } from '@/lib/miniappProductImage';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

type CartItem = {
    id: number;
    product_name: string;
    product_slug?: string | null;
    variant_id?: number | null;
    variant_sku?: string | null;
    variant_options?: Array<{ name: string; value: string }>;
    quantity: number;
    unit_price: number;
    line_total: number;
    currency: string;
};

type Cart = {
    subtotal_amount: number;
    currency: string | null;
    items: CartItem[];
};

export default function Cart({
    store,
    appearance,
    cart,
    status,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    cart: Cart;
    status?: string;
}) {
    const { errorMessage, formatCurrency, t } = useI18n();
    const pageErrors = usePage().props.errors as Record<string, string> | undefined;
    const errors = pageErrors ?? {};
    const hasItems = cart.items.length > 0;
    const accent = appearance.theme.primary_color;
    const currency = cart.currency ?? 'IRR';
    const [busyKey, setBusyKey] = useState<string | null>(null);

    const run = (key: string, action: () => void) => {
        if (busyKey) {
            return;
        }
        setBusyKey(key);
        action();
    };

    const finish = {
        onFinish: () => setBusyKey(null),
        onError: () => setBusyKey(null),
    };

    const updateQty = (item: CartItem, next: number) => {
        if (next < 1 || busyKey) {
            return;
        }
        run(`qty-${item.id}`, () => {
            router.put(
                route('miniapp.cart.items.update', [store.slug, item.id]),
                { quantity: next },
                finish,
            );
        });
    };

    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('miniapp.cart')} · ${store.name}`} />
            <MiniAppPageTitle
                title={t('miniapp.cart')}
                subtitle={
                    hasItems
                        ? `${cart.items.length} ${t('miniapp.items')}`
                        : undefined
                }
            />

            {status && (
                <p
                    className="mb-4 rounded-xl border border-public-success/30 bg-public-success-soft px-3 py-2.5 text-sm text-public-success"
                    role="status"
                >
                    {status}
                </p>
            )}

            {(errors?.quantity ||
                errors?.cart_item ||
                errors?.product_id ||
                errors?.variant_id) && (
                <p
                    className="mb-4 rounded-xl border border-public-danger/30 bg-public-danger-soft px-3 py-2.5 text-sm text-public-danger"
                    role="alert"
                >
                    {errorMessage(
                        errors.quantity ||
                            errors.cart_item ||
                            errors.product_id ||
                            errors.variant_id ||
                            '',
                    )}
                </p>
            )}

            {!hasItems ? (
                <MiniAppEmptyState
                    title={t('miniapp.cartEmpty')}
                    actionLabel={t('miniapp.browseProducts')}
                    actionHref={route('miniapp.catalog', store.slug)}
                />
            ) : (
                <div className="space-y-4">
                    <ul className="space-y-3">
                        {cart.items.map((item) => {
                            const image = resolveMiniAppProductImage(
                                null,
                                item.product_slug ?? item.product_name,
                            );
                            const itemBusy = busyKey === `qty-${item.id}` || busyKey === `rm-${item.id}`;

                            return (
                                <li key={item.id}>
                                    <MiniAppSurface className="flex gap-3 !p-3">
                                        <ProductThumb
                                            image={image}
                                            alt={item.product_name}
                                            className="h-16 w-16 rounded-xl object-cover"
                                        />
                                        <div className="min-w-0 flex-1">
                                            <p className="line-clamp-2 text-sm font-bold leading-snug text-public-fg">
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
                                                {formatCurrency(
                                                    item.unit_price,
                                                    item.currency || 'IRR',
                                                )}
                                            </p>
                                            <div className="mt-2 flex items-center gap-2">
                                                <button
                                                    type="button"
                                                    className="flex h-9 w-9 items-center justify-center rounded-lg border border-public-border text-base font-semibold disabled:opacity-40"
                                                    disabled={itemBusy || item.quantity <= 1}
                                                    onClick={() =>
                                                        updateQty(item, item.quantity - 1)
                                                    }
                                                    aria-label="-"
                                                >
                                                    −
                                                </button>
                                                <span className="min-w-8 text-center text-sm font-bold tabular-nums">
                                                    {item.quantity}
                                                </span>
                                                <button
                                                    type="button"
                                                    className="flex h-9 w-9 items-center justify-center rounded-lg border border-public-border text-base font-semibold disabled:opacity-40"
                                                    disabled={itemBusy || item.quantity >= 99}
                                                    onClick={() =>
                                                        updateQty(item, item.quantity + 1)
                                                    }
                                                    aria-label="+"
                                                >
                                                    +
                                                </button>
                                            </div>
                                            <p
                                                className="mt-1.5 text-sm font-bold tabular-nums"
                                                style={{ color: accent }}
                                            >
                                                {formatCurrency(
                                                    item.line_total,
                                                    item.currency || 'IRR',
                                                )}
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            className="flex h-10 w-10 shrink-0 items-center justify-center self-start rounded-xl border border-public-border text-public-muted transition hover:border-public-danger hover:bg-public-danger-soft hover:text-public-danger disabled:opacity-40 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-public-ring"
                                            disabled={Boolean(busyKey)}
                                            onClick={() =>
                                                run(`rm-${item.id}`, () => {
                                                    router.delete(
                                                        route('miniapp.cart.items.destroy', [
                                                            store.slug,
                                                            item.id,
                                                        ]),
                                                        finish,
                                                    );
                                                })
                                            }
                                            aria-label={t('miniapp.remove')}
                                        >
                                            <IconTrash />
                                        </button>
                                    </MiniAppSurface>
                                </li>
                            );
                        })}
                    </ul>

                    <MiniAppSurface className="space-y-2.5">
                        <div className="flex items-center justify-between text-sm">
                            <span className="text-public-muted">{t('common.subtotal')}</span>
                            <span className="font-semibold tabular-nums text-public-fg">
                                {formatCurrency(cart.subtotal_amount, currency)}
                            </span>
                        </div>
                        <div className="flex items-center justify-between border-t border-public-border pt-2.5">
                            <span className="text-sm font-bold text-public-fg">
                                {t('common.total')}
                            </span>
                            <span
                                className="text-lg font-bold tabular-nums"
                                style={{ color: accent }}
                            >
                                {formatCurrency(cart.subtotal_amount, currency)}
                            </span>
                        </div>
                    </MiniAppSurface>

                    <div className="space-y-2.5 pt-1">
                        <Link
                            href={route('miniapp.checkout', store.slug)}
                            className="flex min-h-12 w-full items-center justify-center rounded-xl px-4 text-sm font-bold text-white shadow-public-sm transition active:scale-[0.99] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-public-ring"
                            style={{ backgroundColor: accent }}
                        >
                            {t('miniapp.checkout')}
                        </Link>
                        <button
                            type="button"
                            className="flex min-h-11 w-full items-center justify-center rounded-xl border border-public-border bg-public-elevated text-sm font-semibold text-public-muted transition hover:text-public-danger disabled:opacity-40"
                            disabled={Boolean(busyKey)}
                            onClick={() =>
                                run('clear', () => {
                                    router.delete(
                                        route('miniapp.cart.clear', store.slug),
                                        finish,
                                    );
                                })
                            }
                        >
                            {t('miniapp.clearCart')}
                        </button>
                        <Link
                            href={route('miniapp.catalog', store.slug)}
                            className="flex min-h-11 w-full items-center justify-center rounded-xl border border-public-border bg-public-elevated text-sm font-semibold text-public-fg transition hover:bg-public-overlay"
                        >
                            {t('miniapp.browseProducts')}
                        </Link>
                    </div>
                </div>
            )}
        </MiniAppStorefrontLayout>
    );
}
