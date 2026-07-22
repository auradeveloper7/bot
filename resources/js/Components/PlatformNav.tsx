/** Canonical Platform Admin destinations for the main top navigation only. */
export const PLATFORM_NAV_LINKS = [
    {
        href: 'platform.overview',
        key: 'platform.nav.overview',
        active: 'platform.overview',
    },
    {
        href: 'platform.stores.index',
        key: 'platform.nav.stores',
        active: 'platform.stores.*',
    },
    {
        href: 'platform.plans.index',
        key: 'platform.nav.plans',
        active: 'platform.plans.*',
    },
    {
        href: 'platform.subscriptions.index',
        key: 'platform.nav.subscriptions',
        active: 'platform.subscriptions.*',
    },
    {
        href: 'platform.trials.index',
        key: 'platform.nav.trials',
        active: 'platform.trials.*',
    },
    {
        href: 'platform.entitlements.index',
        key: 'platform.nav.entitlements',
        active: 'platform.entitlements.*',
    },
    {
        href: 'platform.templates.index',
        key: 'platform.nav.templates',
        active: 'platform.templates.*',
    },
    {
        href: 'platform.features.index',
        key: 'platform.nav.features',
        active: 'platform.features.*',
    },
    {
        href: 'platform.rules.index',
        key: 'platform.nav.rules',
        active: 'platform.rules.*',
    },
    {
        href: 'platform.payments.index',
        key: 'platform.nav.payments',
        active: 'platform.payments.*',
    },
] as const;

/**
 * In-page platform nav is retired — top nav in AuthenticatedLayout is the single source.
 * Kept as a no-op so remaining page imports do not render a duplicate strip.
 */
export default function PlatformNav() {
    return null;
}
