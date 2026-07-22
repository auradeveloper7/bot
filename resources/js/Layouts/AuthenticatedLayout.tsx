import ApplicationLogo from '@/Components/ApplicationLogo';
import Dropdown from '@/Components/Dropdown';
import NavLink from '@/Components/NavLink';
import { PLATFORM_NAV_LINKS } from '@/Components/PlatformNav';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink';
import { I18nProvider, useI18n } from '@/i18n';
import { Link, usePage } from '@inertiajs/react';
import { PropsWithChildren, ReactNode, useState } from 'react';

export default function Authenticated({
    header,
    children,
}: PropsWithChildren<{ header?: ReactNode }>) {
    return (
        <I18nProvider>
            <AuthenticatedShell header={header}>{children}</AuthenticatedShell>
        </I18nProvider>
    );
}

function AuthenticatedShell({
    header,
    children,
}: PropsWithChildren<{ header?: ReactNode }>) {
    const page = usePage().props;
    const user = page.auth.user;
    const isPlatformAdmin = user.role === 'platform_admin';
    const unreadCount = page.notifications?.unread_count ?? 0;
    const { dir, isFa, lang, setLang, t } = useI18n();

    const [showingNavigationDropdown, setShowingNavigationDropdown] =
        useState(false);

    return (
        <div
            dir={dir}
            className={`min-h-screen bg-gray-100 ${isFa ? 'text-right' : 'text-left'}`}
        >
            <nav className="border-b border-gray-100 bg-white">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex h-16 justify-between">
                        <div className="flex min-w-0 flex-1">
                            <div className="flex shrink-0 items-center">
                                <Link href="/">
                                    <ApplicationLogo className="block h-9 w-auto fill-current text-gray-800" />
                                </Link>
                            </div>

                            <div className="hidden gap-4 sm:-my-px sm:ms-10 sm:flex sm:flex-wrap sm:items-center">
                                {isPlatformAdmin ? (
                                    PLATFORM_NAV_LINKS.map((link) => (
                                        <NavLink
                                            key={link.href}
                                            href={route(link.href)}
                                            active={route().current(link.active)}
                                        >
                                            {t(link.key)}
                                        </NavLink>
                                    ))
                                ) : (
                                    <>
                                        <NavLink
                                            href={route('dashboard')}
                                            active={route().current('dashboard')}
                                        >
                                            {t('common.dashboard')}
                                        </NavLink>
                                        <NavLink
                                            href={route('store.settings.edit')}
                                            active={route().current(
                                                'store.settings.*',
                                            )}
                                        >
                                            {t('common.storeSettings')}
                                        </NavLink>
                                        <NavLink
                                            href={route(
                                                'store.templates.catalog',
                                            )}
                                            active={route().current(
                                                'store.templates.*',
                                            )}
                                        >
                                            {t('common.templates')}
                                        </NavLink>
                                        <NavLink
                                            href={route(
                                                'store.features.catalog',
                                            )}
                                            active={route().current(
                                                'store.features.*',
                                            )}
                                        >
                                            {t('common.features')}
                                        </NavLink>
                                        <NavLink
                                            href={route(
                                                'store.entitlements.index',
                                            )}
                                            active={route().current(
                                                'store.entitlements.*',
                                            )}
                                        >
                                            {t('common.entitlements')}
                                        </NavLink>
                                        <NavLink
                                            href={route('store.billing.plans')}
                                            active={route().current(
                                                'store.billing.*',
                                            )}
                                        >
                                            {t('common.billing')}
                                        </NavLink>
                                        <NavLink
                                            href={route('store.products.index')}
                                            active={route().current(
                                                'store.products.*',
                                            )}
                                        >
                                            {t('common.products')}
                                        </NavLink>
                                        <NavLink
                                            href={route('store.shipping.show')}
                                            active={route().current(
                                                'store.shipping.*',
                                            )}
                                        >
                                            {t('common.shipping')}
                                        </NavLink>
                                        <NavLink
                                            href={route(
                                                'store.referrals.settings',
                                            )}
                                            active={route().current(
                                                'store.referrals.*',
                                            )}
                                        >
                                            {t('common.referrals')}
                                        </NavLink>
                                        <NavLink
                                            href={route('store.orders.index')}
                                            active={route().current(
                                                'store.orders.*',
                                            )}
                                        >
                                            {t('common.orders')}
                                        </NavLink>
                                    </>
                                )}
                                <NavLink
                                    href={route('notifications.index')}
                                    active={route().current('notifications.*')}
                                >
                                    {t('common.notifications')}
                                    {unreadCount > 0 && (
                                        <span className="ms-2 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1.5 text-xs font-semibold text-white">
                                            {unreadCount > 99
                                                ? '99+'
                                                : unreadCount}
                                        </span>
                                    )}
                                </NavLink>
                            </div>
                        </div>

                        <div className="hidden sm:ms-6 sm:flex sm:items-center">
                            <div className="me-3 flex items-center gap-2 text-sm text-gray-600">
                                <button
                                    type="button"
                                    className={lang === 'fa' ? 'font-semibold text-gray-900' : ''}
                                    onClick={() => setLang('fa')}
                                >
                                    {t('common.persian')}
                                </button>
                                <span>/</span>
                                <button
                                    type="button"
                                    className={lang === 'en' ? 'font-semibold text-gray-900' : ''}
                                    onClick={() => setLang('en')}
                                >
                                    {t('common.english')}
                                </button>
                            </div>
                            <div className="relative ms-3">
                                <Dropdown>
                                    <Dropdown.Trigger>
                                        <span className="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                className="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition duration-150 ease-in-out hover:text-gray-700 focus:outline-none"
                                            >
                                                {user.name}

                                                <svg
                                                    className="-me-0.5 ms-2 h-4 w-4"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fillRule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clipRule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </Dropdown.Trigger>

                                    <Dropdown.Content>
                                        <Dropdown.Link
                                            href={route('profile.edit')}
                                        >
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

                        <div className="-me-2 flex items-center sm:hidden">
                            <button
                                onClick={() =>
                                    setShowingNavigationDropdown(
                                        (previousState) => !previousState,
                                    )
                                }
                                className="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:bg-gray-100 focus:text-gray-500 focus:outline-none"
                            >
                                <svg
                                    className="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        className={
                                            !showingNavigationDropdown
                                                ? 'inline-flex'
                                                : 'hidden'
                                        }
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        className={
                                            showingNavigationDropdown
                                                ? 'inline-flex'
                                                : 'hidden'
                                        }
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    className={
                        (showingNavigationDropdown ? 'block' : 'hidden') +
                        ' sm:hidden'
                    }
                >
                    <div className="space-y-1 pb-3 pt-2">
                        {isPlatformAdmin ? (
                            PLATFORM_NAV_LINKS.map((link) => (
                                <ResponsiveNavLink
                                    key={link.href}
                                    href={route(link.href)}
                                    active={route().current(link.active)}
                                >
                                    {t(link.key)}
                                </ResponsiveNavLink>
                            ))
                        ) : (
                            <>
                                <ResponsiveNavLink
                                    href={route('dashboard')}
                                    active={route().current('dashboard')}
                                >
                                    {t('common.dashboard')}
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('store.settings.edit')}
                                    active={route().current('store.settings.*')}
                                >
                                    {t('common.storeSettings')}
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('store.templates.catalog')}
                                    active={route().current(
                                        'store.templates.*',
                                    )}
                                >
                                    {t('common.templates')}
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('store.features.catalog')}
                                    active={route().current(
                                        'store.features.*',
                                    )}
                                >
                                    {t('common.features')}
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('store.entitlements.index')}
                                    active={route().current(
                                        'store.entitlements.*',
                                    )}
                                >
                                    {t('common.entitlements')}
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('store.billing.plans')}
                                    active={route().current('store.billing.*')}
                                >
                                    {t('common.billing')}
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('store.products.index')}
                                    active={route().current(
                                        'store.products.*',
                                    )}
                                >
                                    {t('common.products')}
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('store.shipping.show')}
                                    active={route().current(
                                        'store.shipping.*',
                                    )}
                                >
                                    {t('common.shipping')}
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('store.referrals.settings')}
                                    active={route().current(
                                        'store.referrals.*',
                                    )}
                                >
                                    {t('common.referrals')}
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('store.orders.index')}
                                    active={route().current('store.orders.*')}
                                >
                                    {t('common.orders')}
                                </ResponsiveNavLink>
                            </>
                        )}
                        <ResponsiveNavLink
                            href={route('notifications.index')}
                            active={route().current('notifications.*')}
                        >
                            {t('common.notifications')}
                            {unreadCount > 0 ? ` (${unreadCount})` : ''}
                        </ResponsiveNavLink>
                    </div>

                    <div className="border-t border-gray-200 pb-1 pt-4">
                        <div className="px-4 pb-3 text-sm text-gray-600">
                            <button
                                type="button"
                                className={lang === 'fa' ? 'font-semibold text-gray-900' : ''}
                                onClick={() => setLang('fa')}
                            >
                                {t('common.persian')}
                            </button>
                            <span className="mx-2">/</span>
                            <button
                                type="button"
                                className={lang === 'en' ? 'font-semibold text-gray-900' : ''}
                                onClick={() => setLang('en')}
                            >
                                {t('common.english')}
                            </button>
                        </div>
                        <div className="px-4">
                            <div className="text-base font-medium text-gray-800">
                                {user.name}
                            </div>
                            <div className="text-sm font-medium text-gray-500">
                                {user.email}
                            </div>
                        </div>

                        <div className="mt-3 space-y-1">
                            <ResponsiveNavLink href={route('profile.edit')}>
                                {t('common.profile')}
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                method="post"
                                href={route('logout')}
                                as="button"
                            >
                                {t('common.logout')}
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            {header && (
                <header className="bg-white shadow">
                    <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {header}
                    </div>
                </header>
            )}

            <main>{children}</main>
        </div>
    );
}
