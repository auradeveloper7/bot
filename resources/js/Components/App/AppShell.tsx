import DesktopAppNav from '@/Components/App/DesktopAppNav';
import MobileBottomNav from '@/Components/App/MobileBottomNav';
import {
    AppNavItem,
    PLATFORM_OWNER_NAV,
    STORE_OWNER_NAV,
} from '@/Components/App/navConfig';
import ApplicationLogo from '@/Components/ApplicationLogo';
import Dropdown from '@/Components/Dropdown';
import { useI18n } from '@/i18n';
import { Link } from '@inertiajs/react';
import { PropsWithChildren, ReactNode } from 'react';

export default function AppShell({
    children,
    header,
    isPlatformAdmin,
    unreadCount,
    userName,
}: PropsWithChildren<{
    header?: ReactNode;
    isPlatformAdmin: boolean;
    unreadCount: number;
    userName: string;
}>) {
    const { dir, isFa, lang, setLang, t } = useI18n();
    const navItems: AppNavItem[] = isPlatformAdmin
        ? PLATFORM_OWNER_NAV
        : STORE_OWNER_NAV;

    return (
        <div
            dir={dir}
            className={`min-h-screen bg-public-bg text-public-fg ${isFa ? 'text-right' : 'text-left'}`}
        >
            <header className="sticky top-0 z-30 border-b border-public-border bg-public-elevated/95 backdrop-blur">
                <div className="mx-auto flex h-14 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                    <Link
                        href={route(
                            isPlatformAdmin ? 'platform.overview' : 'dashboard',
                        )}
                        className="flex shrink-0 items-center gap-2"
                    >
                        <ApplicationLogo className="h-8 w-8 fill-current text-public-primary" />
                        <span className="hidden text-sm font-semibold sm:inline">
                            Aura
                        </span>
                    </Link>

                    <DesktopAppNav items={navItems} />

                    <div className="flex items-center gap-2">
                        <Link
                            href={route('notifications.index')}
                            className="relative rounded-lg p-2 text-public-muted transition hover:bg-public-overlay hover:text-public-fg"
                            aria-label={t('common.notifications')}
                        >
                            <svg
                                className="h-5 w-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                aria-hidden
                            >
                                <path
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    strokeWidth={1.75}
                                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"
                                />
                            </svg>
                            {unreadCount > 0 && (
                                <span className="absolute end-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-public-danger px-1 text-[10px] font-semibold text-white">
                                    {unreadCount > 99 ? '99+' : unreadCount}
                                </span>
                            )}
                        </Link>

                        <div className="hidden items-center gap-1 text-xs text-public-muted sm:flex">
                            <button
                                type="button"
                                className={
                                    lang === 'fa'
                                        ? 'font-semibold text-public-fg'
                                        : ''
                                }
                                onClick={() => setLang('fa')}
                            >
                                {t('common.persian')}
                            </button>
                            <span>/</span>
                            <button
                                type="button"
                                className={
                                    lang === 'en'
                                        ? 'font-semibold text-public-fg'
                                        : ''
                                }
                                onClick={() => setLang('en')}
                            >
                                {t('common.english')}
                            </button>
                        </div>

                        <Dropdown>
                            <Dropdown.Trigger>
                                <button
                                    type="button"
                                    className="hidden rounded-lg border border-public-border px-3 py-1.5 text-sm text-public-muted transition hover:bg-public-overlay sm:inline-flex"
                                >
                                    {userName}
                                </button>
                            </Dropdown.Trigger>
                            <Dropdown.Content>
                                <Dropdown.Link href={route('profile.edit')}>
                                    {t('common.profile')}
                                </Dropdown.Link>
                                <Dropdown.Link
                                    href={route('logout')}
                                    method="post"
                                    as="button"
                                >
                                    {t('common.logout')}
                                </Dropdown.Link>
                            </Dropdown.Content>
                        </Dropdown>
                    </div>
                </div>
            </header>

            {header && (
                <div className="border-b border-public-border bg-public-elevated">
                    <div className="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                        {header}
                    </div>
                </div>
            )}

            <main className="mx-auto max-w-7xl px-4 py-6 pb-24 sm:px-6 md:pb-8 lg:px-8">
                {children}
            </main>

            <MobileBottomNav items={navItems} />
        </div>
    );
}
