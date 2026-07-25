import { I18nProvider, useI18n } from '@/i18n';
import {
    IconBell,
    IconCart,
    IconDownloads,
    IconHome,
    IconOrders,
    IconShop,
} from '@/Components/MiniApp/MiniAppIcons';
import {
    getTelegramWebApp,
    safeThemeHex,
    telegramReadyAndExpand,
} from '@/lib/telegramWebApp';
import { PageProps } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import { CSSProperties, PropsWithChildren, ReactNode, useEffect } from 'react';

export type StorefrontAppearance = {
    layout: string;
    theme: {
        primary_color: string;
        secondary_color: string;
        background_color: string;
        text_color: string;
        font_family: string;
        border_radius: string;
    };
    header: {
        show_logo: boolean;
        show_store_name: boolean;
        style: string;
    };
    product_grid: {
        columns: number;
        show_price: boolean;
        card_style: string;
    };
};

export type StorefrontStore = {
    name: string;
    slug: string;
    description: string | null;
    logo_url: string | null;
    primary_color: string | null;
    default_language: string | null;
    default_currency: string | null;
};

const radiusMap: Record<string, string> = {
    none: '0',
    sm: '0.375rem',
    md: '0.5rem',
    lg: '0.75rem',
};

const MINIAPP_FONT =
    'Vazirmatn, Figtree, ui-sans-serif, system-ui, sans-serif';

const NAV_BOTTOM = 'calc(4.25rem + env(safe-area-inset-bottom))';

type MiniAppNavItem = {
    labelKey: string;
    route: string;
    active: string | string[];
    icon: ReactNode;
    badge?: number;
};

function isMiniAppNavActive(active: string | string[]): boolean {
    if (Array.isArray(active)) {
        return active.some((pattern) => route().current(pattern));
    }

    return Boolean(route().current(active));
}

/**
 * Shared Mini App storefront renderer — appearance-only; one layout for all templates.
 */
export default function MiniAppStorefrontLayout({
    store,
    appearance,
    children,
}: PropsWithChildren<{
    store: StorefrontStore;
    appearance: StorefrontAppearance;
}>) {
    return (
        <I18nProvider>
            <MiniAppShell store={store} appearance={appearance}>
                {children}
            </MiniAppShell>
        </I18nProvider>
    );
}

function MiniAppShell({
    store,
    appearance,
    children,
}: PropsWithChildren<{
    store: StorefrontStore;
    appearance: StorefrontAppearance;
}>) {
    const { dir, t, setLang } = useI18n();
    const { miniapp, notifications } = usePage<PageProps>().props;
    const radius = radiusMap[appearance.theme.border_radius] ?? '0.75rem';
    const unreadCount = notifications?.unread_count ?? 0;
    const cartCount = miniapp?.cart_item_count ?? 0;

    const primary = safeThemeHex(
        appearance.theme.primary_color || store.primary_color,
        '#0F766E',
    );
    const background = safeThemeHex(appearance.theme.background_color, '#F8FAFC');
    const textColor = safeThemeHex(appearance.theme.text_color, '#0F172A');

    useEffect(() => {
        setLang('fa');
    }, [setLang]);

    useEffect(() => {
        telegramReadyAndExpand();

        const tg = getTelegramWebApp();
        if (tg?.colorScheme === 'dark') {
            document.documentElement.classList.add('dark');
            document.documentElement.dataset.theme = 'dark';
        }

        const isHome = Boolean(route().current('miniapp.home'));
        const back = tg?.BackButton;
        if (!back) {
            return;
        }

        const onBack = () => {
            if (window.history.length > 1) {
                window.history.back();
                return;
            }
            router.visit(route('miniapp.home', store.slug));
        };

        try {
            if (isHome) {
                back.hide();
                back.offClick(onBack);
            } else {
                back.show();
                back.onClick(onBack);
            }
        } catch {
            // ignore
        }

        return () => {
            try {
                back.offClick(onBack);
                back.hide();
            } catch {
                // ignore
            }
        };
    }, [store.slug]);

    const shell: CSSProperties = {
        fontFamily: MINIAPP_FONT,
        minHeight: '100dvh',
        backgroundColor: background,
        color: textColor,
        ['--miniapp-accent' as string]: primary,
        ['--miniapp-bg' as string]: background,
        ['--miniapp-fg' as string]: textColor,
    };

    const nav: MiniAppNavItem[] = [
        {
            labelKey: 'app.miniapp.home',
            route: 'miniapp.home',
            active: 'miniapp.home',
            icon: <IconHome />,
        },
        {
            labelKey: 'app.miniapp.shop',
            route: 'miniapp.catalog',
            active: ['miniapp.catalog', 'miniapp.products.show'],
            icon: <IconShop />,
        },
        {
            labelKey: 'app.miniapp.cart',
            route: 'miniapp.cart',
            active: ['miniapp.cart', 'miniapp.checkout', 'miniapp.checkout.place'],
            icon: <IconCart />,
            badge: cartCount > 0 ? cartCount : undefined,
        },
        {
            labelKey: 'app.miniapp.orders',
            route: 'miniapp.orders.index',
            active: ['miniapp.orders.*', 'miniapp.orders.pay', 'miniapp.orders.pay.store'],
            icon: <IconOrders />,
        },
        {
            labelKey: 'app.miniapp.downloads',
            route: 'miniapp.downloads.index',
            active: ['miniapp.downloads.*'],
            icon: <IconDownloads />,
        },
    ];

    return (
        <div
            dir={dir}
            style={shell}
            className="miniapp-shell mx-auto flex min-h-[100dvh] w-full max-w-md flex-col sm:max-w-lg"
        >
            <header className="sticky top-0 z-20 border-b border-public-border bg-public-elevated/95 backdrop-blur-sm">
                <div className="flex items-center justify-between gap-3 px-3.5 py-2.5 sm:px-4">
                    <div className="flex min-w-0 items-center gap-2.5">
                        {appearance.header.show_logo && store.logo_url && (
                            <img
                                src={store.logo_url}
                                alt=""
                                className="h-9 w-9 shrink-0 object-cover ring-1 ring-public-border"
                                style={{ borderRadius: radius }}
                            />
                        )}
                        {appearance.header.show_logo && !store.logo_url && (
                            <div
                                className="flex h-9 w-9 shrink-0 items-center justify-center text-sm font-bold text-white"
                                style={{
                                    backgroundColor: primary,
                                    borderRadius: radius,
                                }}
                                aria-hidden
                            >
                                {store.name.slice(0, 1)}
                            </div>
                        )}
                        <div className="min-w-0">
                            {appearance.header.show_store_name && (
                                <p className="truncate text-[14px] font-bold leading-tight tracking-tight">
                                    {store.name}
                                </p>
                            )}
                            <p className="truncate text-[11px] font-medium text-public-muted">
                                {t('app.shell.miniappTitle')}
                            </p>
                        </div>
                        {miniapp?.local_preview && (
                            <span className="shrink-0 rounded-md border border-amber-300/60 bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium tracking-wide text-amber-800 dark:border-amber-700/50 dark:bg-amber-950/40 dark:text-amber-300">
                                پیش‌نمایش
                            </span>
                        )}
                    </div>

                    <Link
                        href={route('miniapp.notifications.index', store.slug)}
                        className="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-public-border bg-public-elevated text-public-fg transition hover:bg-public-overlay focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-public-ring"
                        aria-label={t('common.notifications')}
                    >
                        <IconBell />
                        {unreadCount > 0 && (
                            <span className="absolute end-1.5 top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-public-danger px-1 text-[10px] font-bold text-white">
                                {unreadCount > 9 ? '9+' : unreadCount}
                            </span>
                        )}
                    </Link>
                </div>
            </header>

            <main
                className="flex-1 px-3.5 py-3 sm:px-4 sm:py-4"
                style={{ paddingBottom: NAV_BOTTOM }}
            >
                {children}
            </main>

            <nav
                className="fixed inset-x-0 bottom-0 z-30 mx-auto w-full max-w-md border-t border-public-border bg-public-elevated/95 shadow-[0_-8px_24px_-18px_rgba(15,23,42,0.35)] backdrop-blur-sm sm:max-w-lg"
                aria-label={t('app.shell.nav')}
            >
                <div className="flex items-stretch justify-around gap-0.5 px-1.5 pt-1.5 pb-[max(0.4rem,env(safe-area-inset-bottom))]">
                    {nav.map((item) => {
                        const active = isMiniAppNavActive(item.active);
                        return (
                            <Link
                                key={item.route}
                                href={route(item.route, store.slug)}
                                className={`miniapp-nav-item relative flex min-h-[3.25rem] min-w-0 flex-1 flex-col items-center justify-center gap-0.5 rounded-2xl px-0.5 py-1 text-[10px] font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-public-ring ${
                                    active
                                        ? 'text-[var(--miniapp-accent)]'
                                        : 'text-public-muted hover:text-public-fg'
                                }`}
                                aria-current={active ? 'page' : undefined}
                            >
                                <span
                                    className="miniapp-nav-icon relative flex h-8 w-8 items-center justify-center rounded-xl transition"
                                    style={
                                        active
                                            ? {
                                                  backgroundColor: primary + '1f',
                                                  color: primary,
                                              }
                                            : undefined
                                    }
                                >
                                    {item.icon}
                                    {item.badge !== undefined && (
                                        <span className="absolute -end-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-public-danger px-1 text-[9px] font-bold text-white">
                                            {item.badge > 9 ? '9+' : item.badge}
                                        </span>
                                    )}
                                </span>
                                <span className="max-w-full truncate leading-none">
                                    {t(item.labelKey)}
                                </span>
                                <span
                                    className="mt-0.5 h-1 w-1 rounded-full transition"
                                    style={{
                                        backgroundColor: active ? primary : 'transparent',
                                    }}
                                    aria-hidden
                                />
                            </Link>
                        );
                    })}
                </div>
            </nav>
        </div>
    );
}

export { NAV_BOTTOM };
