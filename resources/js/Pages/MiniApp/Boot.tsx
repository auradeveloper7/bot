import { Head, router } from '@inertiajs/react';
import { I18nProvider, useI18n } from '@/i18n';
import { useEffect, useState } from 'react';

declare global {
    interface Window {
        Telegram?: {
            WebApp?: {
                initData?: string;
                ready?: () => void;
                expand?: () => void;
            };
        };
    }
}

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
    const { t } = useI18n();
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        const tg = window.Telegram?.WebApp;
        tg?.ready?.();
        tg?.expand?.();

        const initData = tg?.initData ?? '';
        if (!initData) {
            setError(t('miniapp.openInTelegram'));
            return;
        }

        router.post(
            sessionUrl,
            { init_data: initData },
            {
                onError: () => setError(t('miniapp.secureSessionFailed')),
            },
        );
    }, [sessionUrl, t]);

    return (
        <div className="mx-auto flex min-h-screen max-w-lg flex-col items-center justify-center gap-3 px-4">
            <Head title={`${store.name} · ${t('miniapp.opening')}`} />
            <h1 className="text-xl font-semibold">{store.name}</h1>
            <p className="text-sm text-gray-600">
                {error ?? t('miniapp.validatingSession')}
            </p>
        </div>
    );
}
