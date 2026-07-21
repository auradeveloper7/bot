import { useI18n } from '@/i18n';
import { Link } from '@inertiajs/react';

const links = [
    { href: 'platform.overview', key: 'platform.nav.overview' },
    { href: 'platform.stores.index', key: 'platform.nav.stores' },
    { href: 'platform.plans.index', key: 'platform.nav.plans' },
    { href: 'platform.subscriptions.index', key: 'platform.nav.subscriptions' },
    { href: 'platform.payments.index', key: 'platform.nav.payments' },
    { href: 'platform.trials.index', key: 'platform.nav.trials' },
    { href: 'platform.entitlements.index', key: 'platform.nav.entitlements' },
    { href: 'platform.templates.index', key: 'platform.nav.templates' },
    { href: 'platform.features.index', key: 'platform.nav.features' },
    { href: 'platform.rules.index', key: 'platform.nav.rules' },
] as const;

export default function PlatformNav() {
    const { t } = useI18n();

    return (
        <nav className="mb-6 flex flex-wrap gap-3 text-sm">
            {links.map((link) => (
                <Link
                    key={link.href}
                    href={route(link.href)}
                    className="text-indigo-600 hover:underline"
                >
                    {t(link.key)}
                </Link>
            ))}
        </nav>
    );
}
