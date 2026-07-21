import { I18nProvider, useI18n } from '@/i18n';
import { Link } from '@inertiajs/react';
import { CSSProperties, PropsWithChildren } from 'react';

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
    sm: '0.25rem',
    md: '0.5rem',
    lg: '0.75rem',
};

const fontMap: Record<string, string> = {
    sans: 'ui-sans-serif, system-ui, sans-serif',
    serif: 'ui-serif, Georgia, serif',
    display: 'ui-sans-serif, system-ui, sans-serif',
};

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
    const { dir, t } = useI18n();
    const radius = radiusMap[appearance.theme.border_radius] ?? '0.5rem';
    const shell: CSSProperties = {
        backgroundColor: appearance.theme.background_color,
        color: appearance.theme.text_color,
        fontFamily: fontMap[appearance.theme.font_family] ?? fontMap.sans,
        minHeight: '100vh',
    };

    const nav = [
        { label: t('common.dashboard'), route: 'miniapp.home' as const },
        { label: t('miniapp.products'), route: 'miniapp.catalog' as const },
        { label: t('miniapp.cart'), route: 'miniapp.cart' as const },
        { label: t('miniapp.orders'), route: 'miniapp.orders.index' as const },
        { label: t('miniapp.downloads'), route: 'miniapp.downloads.index' as const },
        { label: t('miniapp.notifications'), route: 'miniapp.notifications.index' as const },
    ];

    return (
        <div dir={dir} style={shell} className="mx-auto max-w-lg pb-8">
            <header
                className={
                    appearance.header.style === 'banner' ? 'px-4 py-6' : 'px-4 py-3'
                }
                style={{
                    backgroundColor: appearance.theme.primary_color,
                    color: '#fff',
                }}
            >
                <div className="flex items-center gap-3">
                    {appearance.header.show_logo && store.logo_url && (
                        <img
                            src={store.logo_url}
                            alt=""
                            className="h-10 w-10 object-cover"
                            style={{ borderRadius: radius }}
                        />
                    )}
                    {appearance.header.show_logo && !store.logo_url && (
                        <div
                            className="flex h-10 w-10 items-center justify-center text-xs font-semibold"
                            style={{
                                backgroundColor: appearance.theme.secondary_color,
                                borderRadius: radius,
                            }}
                        >
                            {store.name.slice(0, 1)}
                        </div>
                    )}
                    {appearance.header.show_store_name && (
                        <div className="text-lg font-semibold">{store.name}</div>
                    )}
                </div>
            </header>

            <nav className="flex gap-1 overflow-x-auto border-b px-2 py-2 text-sm">
                {nav.map((item) => {
                    const active = route().current(item.route);
                    return (
                        <Link
                            key={item.route}
                            href={route(item.route, store.slug)}
                            className="shrink-0 rounded px-3 py-1.5"
                            style={{
                                backgroundColor: active
                                    ? appearance.theme.primary_color + '22'
                                    : 'transparent',
                                color: active
                                    ? appearance.theme.primary_color
                                    : appearance.theme.text_color,
                                fontWeight: active ? 600 : 400,
                            }}
                        >
                            {item.label}
                        </Link>
                    );
                })}
            </nav>

            <main className="px-4 py-4">{children}</main>
        </div>
    );
}
