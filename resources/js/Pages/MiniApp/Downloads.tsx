import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import MiniAppEmptyState from '@/Components/MiniApp/MiniAppEmptyState';
import MiniAppPageTitle from '@/Components/MiniApp/MiniAppPageTitle';
import MiniAppSurface from '@/Components/MiniApp/MiniAppSurface';
import { IconFile } from '@/Components/MiniApp/MiniAppIcons';
import { useI18n } from '@/i18n';
import { Head } from '@inertiajs/react';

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

function formatBytes(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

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
            <MiniAppPageTitle title={t('miniapp.myDownloads')} />

            {!entitlement_active && (
                <p className="mb-4 rounded-xl border border-amber-300/50 bg-amber-50 px-3 py-2.5 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                    {t('miniapp.deliveryUnavailable')}
                </p>
            )}

            {downloads.length === 0 ? (
                <MiniAppEmptyState
                    title={t('miniapp.noDownloads')}
                    actionLabel={t('miniapp.viewOrders')}
                    actionHref={route('miniapp.orders.index', store.slug)}
                />
            ) : (
                <ul className="space-y-3">
                    {downloads.map((row) => (
                        <li key={`${row.order_number}-${row.file.id}`}>
                            <MiniAppSurface className="flex gap-3">
                                <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-public-overlay text-public-muted">
                                    <IconFile />
                                </div>
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm font-semibold text-public-fg">
                                        {row.file.original_name}
                                    </p>
                                    <p className="mt-0.5 text-xs text-public-muted">
                                        {row.product_name}
                                    </p>
                                    <p className="mt-0.5 text-xs text-public-muted">
                                        {t('orders.orderTitle')} {row.order_number} ·{' '}
                                        {formatBytes(row.file.size_bytes)}
                                    </p>
                                    <a
                                        href={route('miniapp.downloads.file', [
                                            store.slug,
                                            row.order_number,
                                            row.file.id,
                                        ])}
                                        className="mt-3 inline-flex min-h-10 items-center justify-center rounded-xl px-4 text-xs font-semibold text-white shadow-public-sm transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-public-ring"
                                        style={{
                                            backgroundColor: appearance.theme.primary_color,
                                        }}
                                    >
                                        {t('common.download')}
                                    </a>
                                </div>
                            </MiniAppSurface>
                        </li>
                    ))}
                </ul>
            )}
        </MiniAppStorefrontLayout>
    );
}
