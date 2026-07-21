import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import { useI18n } from '@/i18n';
import { Head, router } from '@inertiajs/react';

type NotificationRow = {
    id: string;
    title: string;
    message: string;
    category: string;
    action_url: string | null;
    read_at: string | null;
    created_at: string | null;
};

export default function Notifications({
    store,
    appearance,
    notifications,
    unread_count,
    status,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    notifications: NotificationRow[];
    unread_count: number;
    status?: string;
}) {
    const { enumLabel, formatDate, t } = useI18n();
    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('miniapp.notifications')} · ${store.name}`} />
            <div className="mb-3 flex items-center justify-between gap-3">
                <h2 className="text-lg font-semibold">{t('miniapp.alerts')}</h2>
                {unread_count > 0 && (
                    <button
                        type="button"
                        className="text-sm underline"
                        style={{ color: appearance.theme.primary_color }}
                        onClick={() =>
                            router.post(
                                route('miniapp.notifications.read-all', store.slug),
                            )
                        }
                    >
                        {t('notifications.markAllRead')}
                    </button>
                )}
            </div>
            {status && (
                <p className="mb-3 rounded bg-green-50 px-3 py-2 text-sm text-green-800">
                    {status}
                </p>
            )}
            {notifications.length === 0 ? (
                <div className="rounded-lg border border-dashed p-6 text-center text-sm opacity-70">
                    {t('miniapp.noAlerts')}
                </div>
            ) : (
                <ul className="divide-y overflow-hidden rounded border bg-white/70">
                    {notifications.map((row) => (
                        <li
                            key={row.id}
                            className={`px-3 py-3 text-sm ${row.read_at ? '' : 'bg-indigo-50/40'}`}
                        >
                            <div className="font-medium">{row.title}</div>
                            <p className="mt-1 opacity-80">{row.message}</p>
                            <div className="mt-2 flex items-center justify-between gap-2 text-xs opacity-60">
                                <span>{enumLabel(row.category)}{row.created_at ? ` · ${formatDate(row.created_at)}` : ''}</span>
                                {!row.read_at && (
                                    <button
                                        type="button"
                                        className="underline"
                                        onClick={() =>
                                            router.post(
                                                route(
                                                    'miniapp.notifications.read',
                                                    [store.slug, row.id],
                                                ),
                                            )
                                        }
                                    >
                                        {t('notifications.markRead')}
                                    </button>
                                )}
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </MiniAppStorefrontLayout>
    );
}
