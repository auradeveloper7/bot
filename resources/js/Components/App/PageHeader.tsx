import { ReactNode } from 'react';

export default function PageHeader({
    title,
    subtitle,
    actions,
}: {
    title: ReactNode;
    subtitle?: ReactNode;
    actions?: ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-start justify-between gap-4">
            <div className="min-w-0">
                <h1 className="text-xl font-semibold tracking-tight text-public-fg sm:text-2xl">
                    {title}
                </h1>
                {subtitle && (
                    <p className="mt-1 text-sm text-public-muted">{subtitle}</p>
                )}
            </div>
            {actions && <div className="shrink-0">{actions}</div>}
        </div>
    );
}
