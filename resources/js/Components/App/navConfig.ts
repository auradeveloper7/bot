export type AppNavItem = {
    href: string;
    labelKey: string;
    active: string | string[];
};

export const STORE_OWNER_NAV: AppNavItem[] = [
    {
        href: 'dashboard',
        labelKey: 'app.nav.home',
        active: 'dashboard',
    },
    {
        href: 'store.products.index',
        labelKey: 'app.nav.products',
        active: 'store.products.*',
    },
    {
        href: 'store.orders.index',
        labelKey: 'app.nav.orders',
        active: ['store.orders.*', 'orders.pay', 'payments.show'],
    },
    {
        href: 'store.settings.edit',
        labelKey: 'app.nav.myStore',
        active: [
            'store.settings.*',
            'store.templates.*',
            'store.features.*',
            'store.entitlements.*',
            'store.billing.*',
            'store.shipping.*',
            'store.referrals.*',
        ],
    },
    {
        href: 'profile.edit',
        labelKey: 'app.nav.profile',
        active: ['profile.*', 'notifications.*'],
    },
];

/** Single source of truth for Platform Admin top + mobile navigation. */
export const PLATFORM_OWNER_NAV: AppNavItem[] = [
    {
        href: 'platform.overview',
        labelKey: 'platform.nav.overview',
        active: 'platform.overview',
    },
    {
        href: 'platform.stores.index',
        labelKey: 'platform.nav.stores',
        active: 'platform.stores.*',
    },
    {
        href: 'platform.plans.index',
        labelKey: 'platform.nav.plans',
        active: 'platform.plans.*',
    },
    {
        href: 'platform.subscriptions.index',
        labelKey: 'platform.nav.subscriptions',
        active: 'platform.subscriptions.*',
    },
    {
        href: 'platform.payments.index',
        labelKey: 'platform.nav.payments',
        active: ['platform.payments.*', 'platform.card-to-card.*'],
    },
    {
        href: 'platform.card-to-card.edit',
        labelKey: 'platform.nav.cardToCard',
        active: 'platform.card-to-card.*',
    },
    {
        href: 'platform.trials.index',
        labelKey: 'platform.nav.trials',
        active: 'platform.trials.*',
    },
    {
        href: 'platform.entitlements.index',
        labelKey: 'platform.nav.entitlements',
        active: 'platform.entitlements.*',
    },
    {
        href: 'platform.features.index',
        labelKey: 'platform.nav.features',
        active: 'platform.features.*',
    },
    {
        href: 'platform.templates.index',
        labelKey: 'platform.nav.templates',
        active: 'platform.templates.*',
    },
    {
        href: 'platform.rules.index',
        labelKey: 'platform.nav.rules',
        active: 'platform.rules.*',
    },
];

export function isNavActive(active: string | string[]): boolean {
    if (Array.isArray(active)) {
        return active.some((pattern) => route().current(pattern));
    }

    return Boolean(route().current(active));
}
