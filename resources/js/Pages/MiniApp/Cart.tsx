import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import { useI18n } from '@/i18n';
import { Head, Link, router } from '@inertiajs/react';

type CartItem = {
    id: number;
    product_name: string;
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
    const { formatCurrency, t } = useI18n();
    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('miniapp.cart')} · ${store.name}`} />
            <h2 className="mb-3 text-lg font-semibold">{t('miniapp.cart')}</h2>
            {status && (
                <p className="mb-3 rounded bg-green-50 px-3 py-2 text-sm text-green-800">
                    {status}
                </p>
            )}
            {cart.items.length === 0 ? (
                <div className="rounded-lg border border-dashed p-6 text-center text-sm opacity-70">
                    {t('miniapp.cartEmpty')}
                    <div className="mt-3">
                        <Link
                            href={route('miniapp.catalog', store.slug)}
                            className="underline"
                            style={{ color: appearance.theme.primary_color }}
                        >
                            {t('miniapp.browseProducts')}
                        </Link>
                    </div>
                </div>
            ) : (
                <>
                    <ul className="space-y-3">
                        {cart.items.map((item) => (
                            <li
                                key={item.id}
                                className="rounded border bg-white/70 p-3 text-sm"
                            >
                                <div className="font-medium">
                                    {item.product_name}
                                </div>
                                <div className="mt-1 opacity-80">
                                    {item.quantity} × {formatCurrency(item.unit_price, item.currency)}
                                </div>
                                <button
                                    type="button"
                                    className="mt-2 text-xs underline"
                                    onClick={() =>
                                        router.delete(
                                            route('miniapp.cart.items.destroy', [
                                                store.slug,
                                                item.id,
                                            ]),
                                        )
                                    }
                                >
                                    {t('miniapp.remove')}
                                </button>
                            </li>
                        ))}
                    </ul>
                    <div className="mt-4 space-y-3">
                        <div className="font-semibold">
                            {t('common.subtotal')}: {formatCurrency(cart.subtotal_amount, cart.currency)}
                        </div>
                        <Link
                            href={route('miniapp.checkout', store.slug)}
                            className="inline-block rounded px-4 py-2 text-white"
                            style={{
                                backgroundColor: appearance.theme.primary_color,
                            }}
                        >
                            {t('miniapp.checkout')}
                        </Link>
                    </div>
                </>
            )}
        </MiniAppStorefrontLayout>
    );
}
