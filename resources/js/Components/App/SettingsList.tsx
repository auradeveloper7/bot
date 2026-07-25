import { Link } from '@inertiajs/react';
import { ReactNode } from 'react';

export type SettingsListItem = {
    href?: string;
    method?: 'get' | 'post';
    as?: 'button';
    label: string;
    description?: string;
    trailing?: ReactNode;
    onClick?: () => void;
    destructive?: boolean;
};

function Chevron() {
    return (
        <svg
            className="h-4 w-4 shrink-0 text-public-muted rtl:rotate-180"
            viewBox="0 0 20 20"
            fill="currentColor"
            aria-hidden="true"
        >
            <path
                fillRule="evenodd"
                d="M7.21 14.77a.75.75 0 01.02-1.06L10.17 10 7.23 6.29a.75.75 0 111.04-1.08l3.5 3.25a.75.75 0 010 1.08l-3.5 3.25a.75.75 0 01-1.06-.02z"
                clipRule="evenodd"
            />
        </svg>
    );
}

export function SettingsGroup({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <section>
            <h2 className="mb-2 px-1 text-xs font-medium uppercase tracking-wide text-public-muted">
                {title}
            </h2>
            {children}
        </section>
    );
}

export default function SettingsList({ items }: { items: SettingsListItem[] }) {
    return (
        <div className="overflow-hidden rounded-public border border-public-border bg-public-elevated shadow-public-sm">
            {items.map((item, index) => {
                const trailing =
                    item.trailing ??
                    (item.href ? <Chevron /> : undefined);

                const content = (
                    <div className="flex min-h-11 items-center justify-between gap-3 px-4 py-2.5">
                        <div className="min-w-0 flex-1">
                            <p
                                className={`text-sm font-medium ${
                                    item.destructive
                                        ? 'text-public-danger'
                                        : 'text-public-fg'
                                }`}
                            >
                                {item.label}
                            </p>
                            {item.description && (
                                <p className="mt-0.5 text-xs text-public-muted">
                                    {item.description}
                                </p>
                            )}
                        </div>
                        {trailing}
                    </div>
                );

                const className =
                    'block w-full border-b border-public-border text-start transition last:border-b-0 hover:bg-public-overlay';

                if (item.href) {
                    return (
                        <Link
                            key={`${item.label}-${index}`}
                            href={item.href}
                            method={item.method}
                            as={item.as}
                            className={className}
                        >
                            {content}
                        </Link>
                    );
                }

                return (
                    <button
                        key={`${item.label}-${index}`}
                        type="button"
                        onClick={item.onClick}
                        className={className}
                    >
                        {content}
                    </button>
                );
            })}
        </div>
    );
}
