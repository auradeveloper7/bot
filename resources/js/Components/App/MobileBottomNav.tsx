import {
    AppNavItem,
    isNavActive,
} from '@/Components/App/navConfig';
import { useI18n } from '@/i18n';
import { Link } from '@inertiajs/react';

export default function MobileBottomNav({ items }: { items: AppNavItem[] }) {
    const { t } = useI18n();

    return (
        <nav
            className="fixed inset-x-0 bottom-0 z-40 border-t border-public-border bg-public-elevated/95 backdrop-blur md:hidden"
            aria-label={t('app.shell.nav')}
        >
            <div className="mx-auto flex max-w-full items-stretch gap-0.5 overflow-x-auto px-1 pb-[env(safe-area-inset-bottom)] [scrollbar-width:none]">
                {items.map((item) => {
                    const active = isNavActive(item.active);
                    return (
                        <Link
                            key={item.href}
                            href={route(item.href)}
                            className={`flex min-w-[4.25rem] shrink-0 flex-col items-center justify-center gap-0.5 px-1.5 py-2.5 text-[10px] font-medium transition sm:min-w-[4.75rem] sm:text-[11px] ${
                                active
                                    ? 'text-public-primary'
                                    : 'text-public-muted'
                            }`}
                            aria-current={active ? 'page' : undefined}
                        >
                            <span
                                className={`h-1 w-1 rounded-full ${
                                    active ? 'bg-public-primary' : 'bg-transparent'
                                }`}
                                aria-hidden
                            />
                            <span className="max-w-[4.5rem] truncate text-center">
                                {t(item.labelKey)}
                            </span>
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}
