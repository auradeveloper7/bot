import { Head, router } from '@inertiajs/react';
import { I18nProvider, useI18n } from '@/i18n';
import {
    telegramReadyAndExpand,
    waitForTelegramWebApp,
} from '@/lib/telegramWebApp';
import { useEffect, useState } from 'react';

export default function Boot({
    store,
    sessionUrl,
    homeUrl: _homeUrl,
}: {
    store: { name: string; slug: string };
    sessionUrl: string;
    homeUrl: string;
}) {
    return (
        <I18nProvider>
            <BootShell store={store} sessionUrl={sessionUrl} />
        </I18nProvider>
    );
}

function BootShell({
    store,
    sessionUrl,
}: {
    store: { name: string; slug: string };
    sessionUrl: string;
}) {
    const { dir, t, setLang } = useI18n();
    const [error, setError] = useState<string | null>(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        setLang('fa');
    }, [setLang]);

    useEffect(() => {
        let cancelled = false;

        void (async () => {
            const tg = await waitForTelegramWebApp();

            // Temporary diagnostics for Telegram environment detection.
            console.info('[miniapp.telegram-env]', {
                Telegram: window.Telegram ?? null,
                WebApp: window.Telegram?.WebApp ?? null,
                version: window.Telegram?.WebApp?.version ?? null,
                platform: window.Telegram?.WebApp?.platform ?? null,
                initData: window.Telegram?.WebApp?.initData ?? null,
                initDataUnsafe: window.Telegram?.WebApp?.initDataUnsafe ?? null,
            });

            if (cancelled) {
                return;
            }

            // Outside Telegram: no WebApp runtime at all.
            if (tg === null) {
                setLoading(false);
                setError(t('miniapp.openInTelegram'));
                return;
            }

            telegramReadyAndExpand();

            const initData = typeof tg.initData === 'string' ? tg.initData.trim() : '';
            if (initData === '') {
                // Inside Telegram Web/runtime, but launch payload missing — not an "outside Telegram" case.
                setLoading(false);
                setError(t('miniapp.secureSessionFailed'));
                return;
            }

            router.post(
                sessionUrl,
                { init_data: initData },
                {
                    onError: () => {
                        if (!cancelled) {
                            setLoading(false);
                            setError(t('miniapp.secureSessionFailed'));
                        }
                    },
                },
            );
        })();

        return () => {
            cancelled = true;
        };
    }, [sessionUrl, t]);

    return (
        <div
            dir={dir}
            className="mx-auto flex min-h-[100dvh] w-full max-w-md flex-col items-center justify-center bg-public-bg px-4 text-public-fg sm:max-w-lg"
        >
            <Head title={`${store.name} · ${t('miniapp.opening')}`} />

            <div className="w-full max-w-xs rounded-2xl border border-public-border bg-public-elevated p-6 text-center shadow-public">
                <div
                    className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-public-soft text-xl font-bold text-public-soft-fg"
                    aria-hidden
                >
                    {store.name.slice(0, 1)}
                </div>
                <h1 className="text-lg font-semibold text-public-fg">{store.name}</h1>

                {error ? (
                    <>
                        <p className="mt-3 text-sm text-public-danger" role="alert">
                            {error}
                        </p>
                        {error === t('miniapp.openInTelegram') ? (
                            <p className="mt-2 text-xs text-public-muted">
                                {t('miniapp.openInTelegram')}
                            </p>
                        ) : null}
                    </>
                ) : (
                    <>
                        <div
                            className="mx-auto mt-4 h-8 w-8 animate-spin rounded-full border-2 border-public-border border-t-public-primary"
                            role="status"
                            aria-label={t('miniapp.validatingSession')}
                        />
                        <p className="mt-3 text-sm text-public-muted">
                            {loading ? t('miniapp.validatingSession') : t('miniapp.opening')}
                        </p>
                    </>
                )}
            </div>
        </div>
    );
}
