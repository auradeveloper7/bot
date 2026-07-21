import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import { useI18n } from '@/i18n';
import { Head, Link } from '@inertiajs/react';

type DownloadRow = {
    order_number: string;
    product_name: string;
    file: {
        id: number;
        original_name: string;
        mime_type: string;
        size_bytes: number;
    };
};

export default function Downloads({
    store,
    appearance,
    downloads,
    entitlement_active,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    downloads: DownloadRow[];
    entitlement_active: boolean;
}) {
    const { t } = useI18n();
    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('miniapp.downloads')} · ${store.name}`} />
            <h2 className="mb-3 text-lg font-semibold">{t('miniapp.myDownloads')}</h2>
            {!entitlement_active && (
                <p className="mb-3 rounded bg-amber-50 px-3 py-2 text-sm text-amber-800">
                    {t('miniapp.deliveryUnavailable')}
                </p>
            )}
            {downloads.length === 0 ? (
                <div className="rounded-lg border border-dashed p-6 text-center text-sm opacity-70">
                    {t('miniapp.noDownloads')}
                    <div className="mt-3">
                        <Link
                            href={route('miniapp.orders.index', store.slug)}
                            className="underline"
                            style={{ color: appearance.theme.primary_color }}
                        >
                            {t('miniapp.viewOrders')}
                        </Link>
                    </div>
                </div>
            ) : (
                <ul className="space-y-3">
                    {downloads.map((row) => (
                        <li
                            key={`${row.order_number}-${row.file.id}`}
                            className="rounded border bg-white/70 p-3 text-sm"
                        >
                            <div className="font-medium">
                                {row.file.original_name}
                            </div>
                            <div className="mt-1 opacity-70">
                                {row.product_name} · {t('orders.orderTitle')} {row.order_number}
                            </div>
                            <a
                                href={route('miniapp.downloads.file', [
                                    store.slug,
                                    row.order_number,
                                    row.file.id,
                                ])}
                                className="mt-2 inline-block rounded px-3 py-1.5 text-white"
                                style={{
                                    backgroundColor:
                                        appearance.theme.primary_color,
                                }}
                            >
                                {t('common.download')}
                            </a>
                        </li>
                    ))}
                </ul>
            )}
        </MiniAppStorefrontLayout>
    );
}
