import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import MiniAppEmptyState from '@/Components/MiniApp/MiniAppEmptyState';
import MiniAppPageTitle from '@/Components/MiniApp/MiniAppPageTitle';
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
            <MiniAppPageTitle
                title={t('miniapp.alerts')}
                action={
                    unread_count > 0 ? (
                        <button
                            type="button"
                            className="shrink-0 text-sm font-medium underline"
                            style={{ color: appearance.theme.primary_color }}
                            onClick={() =>
                                router.post(
                                    route('miniapp.notifications.read-all', store.slug),
                                )
                            }
                        >
                            {t('notifications.markAllRead')}
                        </button>
                    ) : undefined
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

            {notifications.length === 0 ? (
                <MiniAppEmptyState title={t('miniapp.noAlerts')} />
            ) : (
                <ul className="space-y-2">
                    {notifications.map((row) => {
                        const unread = !row.read_at;
                        return (
                            <li
                                key={row.id}
                                className={`rounded-2xl border p-4 text-sm shadow-public-sm ${
                                    unread
                                        ? 'border-public-primary/30 bg-public-soft'
                                        : 'border-public-border bg-public-elevated'
                                }`}
                            >
                                <div className="flex items-start gap-2">
                                    {unread && (
                                        <span
                                            className="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-public-primary"
                                            aria-hidden
                                        />
                                    )}
                                    <div className="min-w-0 flex-1">
                                        <p className="font-semibold text-public-fg">
                                            {row.title}
                                        </p>
                                        <p className="mt-1 text-public-muted">{row.message}</p>
                                        <div className="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-public-muted">
                                            <span>
                                                {enumLabel(row.category)}
                                                {row.created_at
                                                    ? ` · ${formatDate(row.created_at)}`
                                                    : ''}
                                            </span>
                                            {unread && (
                                                <button
                                                    type="button"
                                                    className="font-medium underline"
                                                    style={{
                                                        color: appearance.theme.primary_color,
                                                    }}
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
                                    </div>
                                </div>
                            </li>
                        );
                    })}
                </ul>
            )}
        </MiniAppStorefrontLayout>
    );
}
