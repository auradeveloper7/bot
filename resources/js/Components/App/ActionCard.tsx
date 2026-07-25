import { Link } from '@inertiajs/react';
import { ReactNode } from 'react';

export default function ActionCard({
    href,
    title,
    description,
    icon,
}: {
    href: string;
    title: string;
    description?: string;
    icon?: ReactNode;
}) {
    return (
        <Link
            href={href}
            className="flex items-start gap-3 rounded-public border border-public-border bg-public-elevated p-4 shadow-public-sm transition hover:border-public-primary/40"
        >
            {icon && (
                <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-public-soft text-public-soft-fg">
                    {icon}
                </div>
            )}
            <div className="min-w-0">
                <p className="font-medium text-public-fg">{title}</p>
                {description && (
                    <p className="mt-1 text-sm text-public-muted">
                        {description}
                    </p>
                )}
            </div>
        </Link>
    );
}
