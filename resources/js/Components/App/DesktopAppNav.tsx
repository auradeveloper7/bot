import {
    AppNavItem,
    isNavActive,
} from '@/Components/App/navConfig';
import { useI18n } from '@/i18n';
import { Link } from '@inertiajs/react';

export default function DesktopAppNav({ items }: { items: AppNavItem[] }) {
    const { t } = useI18n();

    return (
        <nav
            className="hidden min-w-0 flex-1 items-center md:flex"
            aria-label={t('app.shell.nav')}
        >
            <div className="flex max-w-full items-center gap-1 overflow-x-auto pb-0.5 [scrollbar-width:thin]">
                {items.map((item) => {
                    const active = isNavActive(item.active);
                    return (
                        <Link
                            key={item.href}
                            href={route(item.href)}
                            className={`shrink-0 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium transition ${
                                active
                                    ? 'bg-public-soft text-public-soft-fg'
                                    : 'text-public-muted hover:bg-public-overlay hover:text-public-fg'
                            }`}
                            aria-current={active ? 'page' : undefined}
                        >
                            {t(item.labelKey)}
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}
