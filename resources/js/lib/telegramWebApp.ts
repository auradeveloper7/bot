/**
 * Minimal Telegram WebApp helpers — no-op outside Telegram.
 */

export type TelegramWebAppLike = {
    initData?: string;
    initDataUnsafe?: Record<string, unknown>;
    version?: string;
    platform?: string;
    ready?: () => void;
    expand?: () => void;
    colorScheme?: 'light' | 'dark';
    themeParams?: Record<string, string | undefined>;
    BackButton?: {
        show: () => void;
        hide: () => void;
        onClick: (cb: () => void) => void;
        offClick: (cb: () => void) => void;
    };
    HapticFeedback?: {
        impactOccurred?: (style: 'light' | 'medium' | 'heavy' | 'rigid' | 'soft') => void;
        notificationOccurred?: (type: 'error' | 'success' | 'warning') => void;
    };
};

declare global {
    interface Window {
        Telegram?: {
            WebApp?: TelegramWebAppLike;
        };
    }
}

export function getTelegramWebApp(): TelegramWebAppLike | null {
    if (typeof window === 'undefined') {
        return null;
    }

    return window.Telegram?.WebApp ?? null;
}

/**
 * True when Telegram WebApp runtime is present (mobile / Telegram Web / Desktop).
 * Do not use empty initData alone — Web clients may expose WebApp before initData is ready.
 */
export function isTelegramWebAppEnvironment(tg: TelegramWebAppLike | null = getTelegramWebApp()): boolean {
    if (tg === null) {
        return false;
    }

    return (
        typeof tg.version === 'string'
        || typeof tg.platform === 'string'
        || typeof tg.initData === 'string'
        || typeof tg.ready === 'function'
    );
}

/** Wait briefly for Telegram to inject WebApp (common race on Telegram Web). */
export async function waitForTelegramWebApp(
    timeoutMs = 2500,
    intervalMs = 50,
): Promise<TelegramWebAppLike | null> {
    const started = Date.now();
    let tg = getTelegramWebApp();
    while (!isTelegramWebAppEnvironment(tg) && Date.now() - started < timeoutMs) {
        await new Promise((resolve) => setTimeout(resolve, intervalMs));
        tg = getTelegramWebApp();
    }

    return isTelegramWebAppEnvironment(tg) ? tg : null;
}

export function telegramReadyAndExpand(): void {
    const tg = getTelegramWebApp();
    try {
        tg?.ready?.();
        tg?.expand?.();
    } catch {
        // ignore
    }
}

export function telegramHapticImpact(
    style: 'light' | 'medium' | 'heavy' = 'light',
): void {
    try {
        getTelegramWebApp()?.HapticFeedback?.impactOccurred?.(style);
    } catch {
        // ignore
    }
}

export function telegramHapticSuccess(): void {
    try {
        getTelegramWebApp()?.HapticFeedback?.notificationOccurred?.('success');
    } catch {
        // ignore
    }
}

export function safeThemeHex(
    value: string | null | undefined,
    fallback: string,
): string {
    if (typeof value === 'string' && /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(value)) {
        return value;
    }

    return fallback;
}
