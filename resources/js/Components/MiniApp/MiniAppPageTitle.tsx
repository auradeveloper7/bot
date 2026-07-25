import { ReactNode } from 'react';

export default function MiniAppPageTitle({
    title,
    subtitle,
    action,
}: {
    title: string;
    subtitle?: string;
    action?: ReactNode;
}) {
    return (
        <header className="mb-4 flex items-start justify-between gap-3">
            <div className="min-w-0">
                <h1 className="text-[1.15rem] font-bold tracking-tight text-public-fg">
                    {title}
                </h1>
                {subtitle && (
                    <p className="mt-0.5 text-[13px] font-medium text-public-muted">
                        {subtitle}
                    </p>
                )}
            </div>
            {action}
        </header>
    );
}
