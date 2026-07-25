import { I18nProvider, useI18n } from '@/i18n';
import { ThemeProvider } from '@/theme/ThemeProvider';
import { PageProps } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import {
    PropsWithChildren,
    ReactNode,
    useEffect,
    useMemo,
    useState,
} from 'react';

type OwnerNavItem = {
    key: string;
    label: string;
    href: string;
    active: boolean;
    routeName: string;
    badge?: number | string | null;
    soon?: boolean;
};

function IconDashboard({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5H4V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v9h-6V5zM4 13h6v6H5a1 1 0 01-1-1v-5zm10 4h6v2a1 1 0 01-1 1h-5v-3z" />
        </svg>
    );
}

function IconBox({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M21 7.5l-9-4.5-9 4.5m18 0l-9 4.5m9-4.5v9l-9 4.5m0-9L3 7.5m9 4.5v9M3 7.5v9l9 4.5" />
        </svg>
    );
}

function IconOrders({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
        </svg>
    );
}

function IconPay({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
        </svg>
    );
}

function IconSettings({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>
    );
}

function IconBilling({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M9 14.25h6m-9 4.5h12a2.25 2.25 0 002.25-2.25V7.5A2.25 2.25 0 0018 5.25H6A2.25 2.25 0 003.75 7.5v8.999A2.25 2.25 0 006 18.75z" />
        </svg>
    );
}

function IconTrial({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z" />
        </svg>
    );
}

function IconLogout({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
        </svg>
    );
}

function IconMenu({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M4 6h16M4 12h16M4 18h16" />
        </svg>
    );
}

function IconBot({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M12 3v2m0 14v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M3 12h2m14 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41M9 12a3 3 0 106 0 3 3 0 00-6 0z" />
        </svg>
    );
}

function IconTemplate({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M4 5a1 1 0 011-1h14a1 1 0 011 1v3H4V5zm0 5h7v9H5a1 1 0 01-1-1v-8zm9 0h7v8a1 1 0 01-1 1h-6v-9z" />
        </svg>
    );
}

function IconSpark({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z" />
        </svg>
    );
}

function IconKey({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M15.75 5.25a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
        </svg>
    );
}

function IconTruck({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m9.75 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.875c.621 0 1.125-.504 1.125-1.125V11.25a.75.75 0 00-.75-.75H8.25m9 6.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m9-9.75h-3.375a.75.75 0 00-.75.75v7.5c0 .621.504 1.125 1.125 1.125h.375m3-9.75V8.25a2.25 2.25 0 00-2.25-2.25H15" />
        </svg>
    );
}

function IconUsers({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
        </svg>
    );
}

function IconBell({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
        </svg>
    );
}

function IconProfile({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>
    );
}

function IconFolder({ className = 'h-5 w-5' }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d="M3.75 6.75A2.25 2.25 0 016 4.5h3.879a1.5 1.5 0 011.06.44l1.122 1.12A1.5 1.5 0 0014.122 6.5H18a2.25 2.25 0 012.25 2.25v9A2.25 2.25 0 0118 20.25H6a2.25 2.25 0 01-2.25-2.25v-11z" />
        </svg>
    );
}

const icons: Record<string, ReactNode> = {
    dashboard: <IconDashboard />,
    products: <IconBox />,
    categories: <IconFolder />,
    orders: <IconOrders />,
    payments: <IconPay />,
    settings: <IconSettings />,
    telegramBot: <IconBot />,
    templates: <IconTemplate />,
    features: <IconSpark />,
    entitlements: <IconKey />,
    shipping: <IconTruck />,
    referrals: <IconUsers />,
    notifications: <IconBell />,
    profile: <IconProfile />,
    plans: <IconBilling />,
    subscription: <IconPay />,
    trial: <IconTrial />,
};

function routeExists(name: string): boolean {
    try {
        return Boolean(route().has(name));
    } catch {
        return false;
    }
}

export default function OwnerLayout({
    storeName,
    ownerName,
    children,
}: PropsWithChildren<{
    storeName: string;
    ownerName: string;
}>) {
    return (
        <ThemeProvider>
            <I18nProvider>
                <OwnerShell storeName={storeName} ownerName={ownerName}>
                    {children}
                </OwnerShell>
            </I18nProvider>
        </ThemeProvider>
    );
}

function OwnerShell({
    storeName,
    ownerName,
    children,
}: PropsWithChildren<{
    storeName: string;
    ownerName: string;
}>) {
    const { t, setLang, dir } = useI18n();
    const [mobileOpen, setMobileOpen] = useState(false);
    const page = usePage<PageProps>().props;
    const unreadCount = page.notifications?.unread_count ?? 0;

    useEffect(() => {
        setLang('fa');
    }, [setLang]);

    const mainNav = useMemo((): OwnerNavItem[] => {
        const definitions: Array<Omit<OwnerNavItem, 'href'> & { routeName: string }> = [
            {
                key: 'dashboard',
                routeName: 'owner.dashboard',
                label: t('owner.nav.dashboard'),
                active: Boolean(route().current('owner.dashboard')),
            },
            {
                key: 'orders',
                routeName: 'owner.orders.index',
                label: t('owner.nav.orders'),
                active: Boolean(route().current('owner.orders.*')),
            },
            {
                key: 'products',
                routeName: 'owner.products.index',
                label: t('owner.nav.products'),
                active: Boolean(route().current('owner.products.*')),
            },
            {
                key: 'categories',
                routeName: 'owner.categories.index',
                label: t('owner.nav.categories'),
                active: Boolean(route().current('owner.categories.*')),
            },
            {
                key: 'payments',
                routeName: 'owner.payments.index',
                label: t('owner.nav.payments'),
                active: Boolean(route().current('owner.payments.*')),
            },
        ];

        return definitions
            .filter((item) => routeExists(item.routeName))
            .map((item) => ({
                ...item,
                href: route(item.routeName),
            }));
    }, [t]);

    const storeNav = useMemo((): OwnerNavItem[] => {
        const definitions: Array<Omit<OwnerNavItem, 'href'> & { routeName: string }> = [
            {
                key: 'templates',
                routeName: 'store.templates.catalog',
                label: t('owner.nav.templates'),
                active: Boolean(route().current('store.templates.*')),
            },
            {
                key: 'settings',
                routeName: 'owner.settings.edit',
                label: t('owner.nav.settings'),
                active: Boolean(route().current('owner.settings.*')),
            },
            {
                key: 'telegramBot',
                routeName: 'owner.telegram-bot.show',
                label: t('owner.nav.telegramBot'),
                active: Boolean(route().current('owner.telegram-bot.*')),
            },
            {
                key: 'shipping',
                routeName: 'store.shipping.show',
                label: t('owner.nav.shipping'),
                active: Boolean(route().current('store.shipping.*')),
            },
            {
                key: 'features',
                routeName: 'store.features.catalog',
                label: t('owner.nav.features'),
                active: Boolean(route().current('store.features.*')),
            },
            {
                key: 'entitlements',
                routeName: 'store.entitlements.index',
                label: t('owner.nav.entitlements'),
                active: Boolean(route().current('store.entitlements.*')),
            },
            {
                key: 'referrals',
                routeName: 'store.referrals.settings',
                label: t('owner.nav.referrals'),
                active: Boolean(route().current('store.referrals.*')),
            },
        ];

        return definitions
            .filter((item) => routeExists(item.routeName))
            .map((item) => ({
                ...item,
                href: route(item.routeName),
            }));
    }, [t]);

    const billingNav = useMemo((): OwnerNavItem[] => {
        const definitions: Array<Omit<OwnerNavItem, 'href'> & { routeName: string }> = [
            {
                key: 'plans',
                routeName: 'store.billing.plans',
                label: t('owner.nav.plans'),
                active: Boolean(
                    route().current('store.billing.plans') ||
                        route().current('store.billing.plans.select'),
                ),
            },
            {
                key: 'subscription',
                routeName: 'store.billing.subscription',
                label: t('owner.nav.subscription'),
                active: Boolean(
                    route().current('store.billing.subscription') ||
                        route().current('store.billing.subscription.*'),
                ),
            },
            {
                key: 'trial',
                routeName: 'store.billing.trial',
                label: t('owner.nav.trial'),
                active: Boolean(
                    route().current('store.billing.trial') ||
                        route().current('store.billing.trial.*'),
                ),
            },
        ];

        return definitions
            .filter((item) => routeExists(item.routeName))
            .map((item) => ({
                ...item,
                href: route(item.routeName),
            }));
    }, [t]);

    const accountNav = useMemo((): OwnerNavItem[] => {
        const definitions: Array<Omit<OwnerNavItem, 'href'> & { routeName: string }> = [
            {
                key: 'notifications',
                routeName: 'notifications.index',
                label: t('owner.nav.notifications'),
                active: Boolean(route().current('notifications.*')),
                badge: unreadCount > 0 ? unreadCount : null,
            },
            {
                key: 'profile',
                routeName: 'profile.edit',
                label: t('owner.nav.profile'),
                active: Boolean(route().current('profile.*')),
            },
        ];

        return definitions
            .filter((item) => routeExists(item.routeName))
            .map((item) => ({
                ...item,
                href: route(item.routeName),
            }));
    }, [t, unreadCount]);

    const renderNavItem = (item: OwnerNavItem) => {
        const className = `flex items-center gap-3 rounded-public px-3 py-2.5 text-sm font-medium transition ${
            item.active
                ? 'bg-public-soft text-public-soft-fg'
                : 'text-public-muted hover:bg-public-overlay hover:text-public-fg'
        }`;

        const content = (
            <>
                <span
                    className={
                        item.active
                            ? 'text-public-primary'
                            : 'text-public-muted'
                    }
                >
                    {icons[item.key]}
                </span>
                <span className="flex-1">{item.label}</span>
                {item.badge != null && Number(item.badge) > 0 ? (
                    <span className="rounded-md bg-public-primary px-1.5 py-0.5 text-[10px] font-semibold text-public-primary-fg">
                        {Number(item.badge) > 9 ? '9+' : String(item.badge)}
                    </span>
                ) : null}
                {item.soon && (
                    <span className="rounded-md bg-public-overlay px-1.5 py-0.5 text-[10px] font-semibold text-public-muted">
                        {t('owner.soon')}
                    </span>
                )}
            </>
        );

        if (item.soon) {
            return (
                <span
                    key={item.key}
                    className={`${className} cursor-default opacity-70`}
                    aria-disabled="true"
                >
                    {content}
                </span>
            );
        }

        return (
            <Link
                key={item.key}
                href={item.href}
                onClick={() => setMobileOpen(false)}
                className={className}
                aria-current={item.active ? 'page' : undefined}
            >
                {content}
            </Link>
        );
    };

    const renderSection = (label: string, items: OwnerNavItem[]) => {
        if (items.length === 0) {
            return null;
        }

        return (
            <>
                <div className="px-3 pb-1 pt-4">
                    <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-public-muted">
                        {label}
                    </p>
                </div>
                {items.map(renderNavItem)}
            </>
        );
    };

    return (
        <div
            dir={dir}
            className="min-h-screen bg-public-bg text-public-fg antialiased"
        >
            <div className="mx-auto flex min-h-screen max-w-[1400px]">
                <aside
                    className={`fixed inset-y-0 right-0 z-40 w-64 border-s border-public-border bg-public-elevated shadow-public transition-transform duration-200 lg:static lg:translate-x-0 ${
                        mobileOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'
                    }`}
                >
                    <div className="flex h-full flex-col">
                        <div className="border-b border-public-border px-5 py-5">
                            <p className="text-[11px] font-semibold uppercase tracking-[0.16em] text-public-primary">
                                Aura Owner
                            </p>
                            <p className="mt-1 truncate text-base font-bold text-public-fg">
                                {storeName}
                            </p>
                        </div>

                        <nav
                            className="flex-1 space-y-1 overflow-y-auto px-3 py-4"
                            aria-label={t('owner.navLabel')}
                            data-testid="owner-navigation"
                        >
                            {mainNav.map(renderNavItem)}
                            {renderSection(t('owner.nav.storeSection'), storeNav)}
                            {renderSection(t('owner.nav.billingSection'), billingNav)}
                            {renderSection(t('owner.nav.accountSection'), accountNav)}
                        </nav>

                        <div className="space-y-3 border-t border-public-border px-3 py-4">
                            {routeExists('logout') ? (
                                <Link
                                    href={route('logout')}
                                    method="post"
                                    as="button"
                                    onClick={() => setMobileOpen(false)}
                                    className="flex w-full items-center gap-3 rounded-public px-3 py-2.5 text-sm font-medium text-public-muted transition hover:bg-public-overlay hover:text-public-fg"
                                >
                                    <span className="text-public-muted">
                                        <IconLogout />
                                    </span>
                                    <span className="flex-1 text-start">
                                        {t('common.logout')}
                                    </span>
                                </Link>
                            ) : null}
                            <p className="px-1 text-xs text-public-muted">
                                {t('owner.panelHint')}
                            </p>
                        </div>
                    </div>
                </aside>

                {mobileOpen && (
                    <button
                        type="button"
                        className="fixed inset-0 z-30 bg-slate-900/30 lg:hidden"
                        aria-label={t('owner.closeMenu')}
                        onClick={() => setMobileOpen(false)}
                    />
                )}

                <div className="flex min-w-0 flex-1 flex-col">
                    <header className="sticky top-0 z-20 border-b border-public-border bg-public-elevated/90 backdrop-blur">
                        <div className="flex items-center justify-between gap-3 px-4 py-3 sm:px-6">
                            <div className="flex min-w-0 items-center gap-3">
                                <button
                                    type="button"
                                    className="flex h-10 w-10 items-center justify-center rounded-public border border-public-border text-public-muted lg:hidden"
                                    onClick={() => setMobileOpen(true)}
                                    aria-label={t('owner.openMenu')}
                                    data-testid="owner-open-menu"
                                >
                                    <IconMenu />
                                </button>
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-bold text-public-fg">
                                        {storeName}
                                    </p>
                                    <p className="truncate text-xs text-public-muted">
                                        {t('owner.panelTitle')}
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-center gap-2.5">
                                <div className="hidden text-end sm:block">
                                    <p className="text-sm font-semibold text-public-fg">
                                        {ownerName}
                                    </p>
                                    <p className="text-xs text-public-muted">
                                        {t('owner.ownerRole')}
                                    </p>
                                </div>
                                <div
                                    className="flex h-10 w-10 items-center justify-center rounded-full bg-public-primary text-sm font-bold text-public-primary-fg"
                                    aria-hidden
                                >
                                    {ownerName.slice(0, 1)}
                                </div>
                            </div>
                        </div>
                    </header>

                    <main className="flex-1 px-4 py-5 sm:px-6 sm:py-6">{children}</main>
                </div>
            </div>
        </div>
    );
}
