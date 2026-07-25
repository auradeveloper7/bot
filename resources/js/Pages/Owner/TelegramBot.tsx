import OwnerLayout from '@/Layouts/OwnerLayout';
import { useI18n } from '@/i18n';
import { Head, useForm, usePage } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';

type BotStatus = {
    connection_status: string | null;
    username: string | null;
    display_name: string | null;
    last_checked_at: string | null;
    verified_at: string | null;
    has_token: boolean;
    webhook_configured: boolean;
    webhook_synced_at: string | null;
    menu_button_synced_at: string | null;
    mini_app_url?: string;
    can_manage?: boolean;
} | null;

type TelegramPreferences = {
    order_new: boolean;
    order_status: boolean;
    payment_outcome: boolean;
    billing_warning: boolean;
};

type Props = {
    store: { name: string; slug: string };
    owner: { name: string; email: string };
    bot: BotStatus;
    mini_app_url: string;
    can_manage: boolean;
    status?: string | null;
    notify_deep_link?: string | null;
    notify_link_expires_in?: number | null;
    owner_notify_linked?: boolean;
    owner_notify_linked_at?: string | null;
    telegram_preferences?: TelegramPreferences;
};

function statusVariant(status: string | null | undefined): string {
    switch (status) {
        case 'connected':
            return 'bg-emerald-50 text-emerald-800 border-emerald-200';
        case 'invalid':
            return 'bg-red-50 text-red-800 border-red-200';
        case 'pending':
            return 'bg-amber-50 text-amber-800 border-amber-200';
        case 'disconnected':
        default:
            return 'bg-slate-50 text-slate-700 border-slate-200';
    }
}

export default function TelegramBotPage({
    store,
    owner,
    bot,
    mini_app_url,
    can_manage,
    status,
    notify_deep_link = null,
    owner_notify_linked = false,
    owner_notify_linked_at = null,
    telegram_preferences = {
        order_new: true,
        order_status: true,
        payment_outcome: true,
        billing_warning: true,
    },
}: Props) {
    const { errorMessage, formatDate, t } = useI18n();
    const pageErrors = (usePage().props.errors ?? {}) as Record<string, string>;
    const [copied, setCopied] = useState(false);
    const [notifyCopied, setNotifyCopied] = useState(false);
    const [confirmDisconnect, setConfirmDisconnect] = useState(false);

    const connectForm = useForm({ bot_token: '' });
    const revalidateForm = useForm({});
    const disconnectForm = useForm({});
    const notifyLinkForm = useForm({});
    const prefsForm = useForm({
        order_new: telegram_preferences.order_new,
        order_status: telegram_preferences.order_status,
        payment_outcome: telegram_preferences.payment_outcome,
        billing_warning: telegram_preferences.billing_warning,
    });

    const preferenceKeys: Array<keyof TelegramPreferences> = [
        'order_new',
        'order_status',
        'payment_outcome',
        'billing_warning',
    ];

    const onConnect: FormEventHandler = (e) => {
        e.preventDefault();
        if (!can_manage || connectForm.processing) return;
        connectForm.post(route('owner.telegram-bot.connect'), {
            onSuccess: () => connectForm.reset('bot_token'),
        });
    };

    const onSavePreferences: FormEventHandler = (e) => {
        e.preventDefault();
        if (prefsForm.processing) return;
        prefsForm.post(route('owner.telegram-bot.notification-preferences'), {
            preserveScroll: true,
        });
    };

    const copyUrl = async () => {
        try {
            await navigator.clipboard.writeText(mini_app_url);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2000);
        } catch {
            setCopied(false);
        }
    };

    const copyNotifyLink = async () => {
        if (!notify_deep_link) return;
        try {
            await navigator.clipboard.writeText(notify_deep_link);
            setNotifyCopied(true);
            window.setTimeout(() => setNotifyCopied(false), 2000);
        } catch {
            setNotifyCopied(false);
        }
    };

    const connectionStatus = bot?.connection_status ?? 'disconnected';

    return (
        <OwnerLayout storeName={store.name} ownerName={owner.name}>
            <Head title={t('owner.telegramBot.title')} />

            <div className="mx-auto max-w-3xl space-y-6">
                <header>
                    <h1 className="text-xl font-bold text-public-fg">
                        {t('owner.telegramBot.title')}
                    </h1>
                    <p className="mt-1 text-sm text-public-muted">
                        {t('owner.telegramBot.subtitle')}
                    </p>
                </header>

                {status && (
                    <p
                        className="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800"
                        role="status"
                    >
                        {t(`owner.telegramBot.statusFlash.${status}`)}
                    </p>
                )}

                {(pageErrors.bot || pageErrors.bot_token || pageErrors.notify_link) && (
                    <p
                        className="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800"
                        role="alert"
                    >
                        {errorMessage(
                            pageErrors.notify_link ||
                                pageErrors.bot_token ||
                                pageErrors.bot,
                        )}
                    </p>
                )}

                <section className="rounded-2xl border border-public-border bg-public-elevated p-5 shadow-public-sm space-y-4">
                    <div className="flex flex-wrap items-center gap-2">
                        <h2 className="text-sm font-semibold text-public-fg">
                            {t('owner.telegramBot.connectionStatus')}
                        </h2>
                        <span
                            className={`rounded-full border px-2.5 py-0.5 text-xs font-semibold ${statusVariant(connectionStatus)}`}
                        >
                            {t(`owner.telegramBot.states.${connectionStatus}`)}
                        </span>
                    </div>

                    <dl className="grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt className="text-public-muted">{t('owner.telegramBot.username')}</dt>
                            <dd className="mt-0.5 font-medium text-public-fg" dir="ltr">
                                {bot?.username ? `@${bot.username}` : '—'}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-public-muted">{t('owner.telegramBot.displayName')}</dt>
                            <dd className="mt-0.5 font-medium text-public-fg">
                                {bot?.display_name || '—'}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-public-muted">{t('owner.telegramBot.lastChecked')}</dt>
                            <dd className="mt-0.5 font-medium text-public-fg">
                                {bot?.last_checked_at
                                    ? formatDate(bot.last_checked_at)
                                    : '—'}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-public-muted">{t('owner.telegramBot.sync')}</dt>
                            <dd className="mt-0.5 space-y-1 text-public-fg">
                                <p>
                                    {t('owner.telegramBot.webhook')}:{' '}
                                    {bot?.webhook_synced_at
                                        ? t('owner.telegramBot.synced')
                                        : t('owner.telegramBot.notSynced')}
                                </p>
                                <p>
                                    {t('owner.telegramBot.menuButton')}:{' '}
                                    {bot?.menu_button_synced_at
                                        ? t('owner.telegramBot.synced')
                                        : t('owner.telegramBot.notSynced')}
                                </p>
                            </dd>
                        </div>
                    </dl>

                    {can_manage && bot?.has_token && (
                        <div className="flex flex-wrap gap-2 pt-1">
                            <button
                                type="button"
                                className="rounded-xl border border-public-border bg-public-bg px-4 py-2 text-sm font-semibold text-public-fg disabled:opacity-50"
                                disabled={revalidateForm.processing || disconnectForm.processing}
                                onClick={() =>
                                    revalidateForm.post(route('owner.telegram-bot.revalidate'))
                                }
                            >
                                {revalidateForm.processing
                                    ? t('owner.telegramBot.working')
                                    : t('owner.telegramBot.revalidate')}
                            </button>
                            {!confirmDisconnect ? (
                                <button
                                    type="button"
                                    className="rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-sm font-semibold text-red-700 disabled:opacity-50"
                                    disabled={revalidateForm.processing || disconnectForm.processing}
                                    onClick={() => setConfirmDisconnect(true)}
                                >
                                    {t('owner.telegramBot.disconnect')}
                                </button>
                            ) : (
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-sm text-public-muted">
                                        {t('owner.telegramBot.disconnectConfirm')}
                                    </span>
                                    <button
                                        type="button"
                                        className="rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"
                                        disabled={disconnectForm.processing}
                                        onClick={() =>
                                            disconnectForm.post(
                                                route('owner.telegram-bot.disconnect'),
                                                {
                                                    onFinish: () =>
                                                        setConfirmDisconnect(false),
                                                },
                                            )
                                        }
                                    >
                                        {disconnectForm.processing
                                            ? t('owner.telegramBot.working')
                                            : t('owner.telegramBot.confirmYes')}
                                    </button>
                                    <button
                                        type="button"
                                        className="rounded-xl border border-public-border px-3 py-2 text-sm"
                                        onClick={() => setConfirmDisconnect(false)}
                                    >
                                        {t('common.cancel')}
                                    </button>
                                </div>
                            )}
                        </div>
                    )}
                </section>

                {can_manage && connectionStatus === 'connected' && (
                    <section className="rounded-2xl border border-public-border bg-public-elevated p-5 shadow-public-sm space-y-3">
                        <h2 className="text-sm font-semibold text-public-fg">
                            {t('owner.telegramBot.notifyTitle')}
                        </h2>
                        <p className="text-sm text-public-muted">
                            {t('owner.telegramBot.notifyHint')}
                        </p>
                        <p className="text-sm font-medium text-public-fg">
                            {owner_notify_linked
                                ? t('owner.telegramBot.notifyLinked')
                                : t('owner.telegramBot.notifyNotLinked')}
                            {owner_notify_linked && owner_notify_linked_at
                                ? ` — ${formatDate(owner_notify_linked_at)}`
                                : ''}
                        </p>
                        <button
                            type="button"
                            className="rounded-xl bg-public-primary px-4 py-2.5 text-sm font-bold text-white disabled:opacity-50"
                            disabled={notifyLinkForm.processing}
                            onClick={() =>
                                notifyLinkForm.post(route('owner.telegram-bot.notify-link'))
                            }
                        >
                            {notifyLinkForm.processing
                                ? t('owner.telegramBot.working')
                                : t('owner.telegramBot.notifyCreate')}
                        </button>
                        {notify_deep_link && (
                            <div className="space-y-2 pt-1">
                                <p className="text-xs text-public-muted">
                                    {t('owner.telegramBot.notifyDeepLink')} —{' '}
                                    {t('owner.telegramBot.notifyExpires')}
                                </p>
                                <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    <code
                                        className="block flex-1 truncate rounded-xl border border-public-border bg-public-bg px-3 py-2 text-xs text-public-fg"
                                        dir="ltr"
                                    >
                                        {notify_deep_link}
                                    </code>
                                    <button
                                        type="button"
                                        onClick={copyNotifyLink}
                                        className="rounded-xl border border-public-border px-4 py-2 text-sm font-semibold text-public-fg"
                                    >
                                        {notifyCopied
                                            ? t('owner.telegramBot.copied')
                                            : t('owner.telegramBot.notifyCopyLink')}
                                    </button>
                                </div>
                            </div>
                        )}
                    </section>
                )}

                <section className="rounded-2xl border border-public-border bg-public-elevated p-5 shadow-public-sm space-y-4">
                    <div>
                        <h2 className="text-sm font-semibold text-public-fg">
                            {t('owner.telegramBot.prefsTitle')}
                        </h2>
                        <p className="mt-1 text-sm text-public-muted">
                            {t('owner.telegramBot.prefsHint')}
                        </p>
                    </div>
                    <form onSubmit={onSavePreferences} className="space-y-3">
                        {preferenceKeys.map((key) => (
                            <label
                                key={key}
                                className="flex items-center justify-between gap-3 rounded-xl border border-public-border bg-public-bg px-3 py-2.5"
                            >
                                <span className="text-sm font-medium text-public-fg">
                                    {t(`owner.telegramBot.prefs.${key}`)}
                                </span>
                                <input
                                    type="checkbox"
                                    className="h-4 w-4 rounded border-public-border text-public-primary focus:ring-public-ring"
                                    checked={prefsForm.data[key]}
                                    onChange={(e) =>
                                        prefsForm.setData(key, e.target.checked)
                                    }
                                />
                            </label>
                        ))}
                        {(prefsForm.errors.order_new ||
                            prefsForm.errors.order_status ||
                            prefsForm.errors.payment_outcome ||
                            prefsForm.errors.billing_warning) && (
                            <p className="text-sm text-public-danger" role="alert">
                                {errorMessage(
                                    prefsForm.errors.order_new ||
                                        prefsForm.errors.order_status ||
                                        prefsForm.errors.payment_outcome ||
                                        prefsForm.errors.billing_warning ||
                                        '',
                                )}
                            </p>
                        )}
                        <button
                            type="submit"
                            disabled={prefsForm.processing}
                            className="rounded-xl bg-public-primary px-4 py-2.5 text-sm font-bold text-white disabled:opacity-50"
                        >
                            {prefsForm.processing
                                ? t('owner.telegramBot.working')
                                : t('owner.telegramBot.prefsSave')}
                        </button>
                    </form>
                </section>

                <section className="rounded-2xl border border-public-border bg-public-elevated p-5 shadow-public-sm space-y-3">
                    <h2 className="text-sm font-semibold text-public-fg">
                        {t('owner.telegramBot.miniAppUrl')}
                    </h2>
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <code
                            className="block flex-1 truncate rounded-xl border border-public-border bg-public-bg px-3 py-2 text-xs text-public-fg"
                            dir="ltr"
                        >
                            {mini_app_url}
                        </code>
                        <button
                            type="button"
                            onClick={copyUrl}
                            className="rounded-xl border border-public-border px-4 py-2 text-sm font-semibold text-public-fg"
                        >
                            {copied
                                ? t('owner.telegramBot.copied')
                                : t('owner.telegramBot.copy')}
                        </button>
                    </div>
                </section>

                {can_manage && (
                    <section className="rounded-2xl border border-public-border bg-public-elevated p-5 shadow-public-sm space-y-4">
                        <h2 className="text-sm font-semibold text-public-fg">
                            {t('owner.telegramBot.connectTitle')}
                        </h2>
                        <p className="text-sm text-public-muted">
                            {t('owner.telegramBot.botFatherHint')}
                        </p>
                        <form onSubmit={onConnect} className="space-y-3">
                            <div>
                                <label className="public-label" htmlFor="bot_token">
                                    {t('owner.telegramBot.tokenLabel')}
                                </label>
                                <input
                                    id="bot_token"
                                    type="password"
                                    autoComplete="off"
                                    className="public-input mt-1"
                                    dir="ltr"
                                    value={connectForm.data.bot_token}
                                    onChange={(e) =>
                                        connectForm.setData('bot_token', e.target.value)
                                    }
                                    placeholder="123456:ABC..."
                                />
                                {connectForm.errors.bot_token && (
                                    <p className="mt-1 text-sm text-public-danger" role="alert">
                                        {errorMessage(connectForm.errors.bot_token)}
                                    </p>
                                )}
                                <p className="mt-1 text-xs text-public-muted">
                                    {t('owner.telegramBot.tokenNeverShown')}
                                </p>
                            </div>
                            <button
                                type="submit"
                                disabled={connectForm.processing}
                                className="rounded-xl bg-public-primary px-4 py-2.5 text-sm font-bold text-white disabled:opacity-50"
                            >
                                {connectForm.processing
                                    ? t('owner.telegramBot.working')
                                    : t('owner.telegramBot.connect')}
                            </button>
                        </form>
                    </section>
                )}

                {!can_manage && (
                    <p className="text-sm text-public-muted">
                        {t('owner.telegramBot.viewOnly')}
                    </p>
                )}
            </div>
        </OwnerLayout>
    );
}
