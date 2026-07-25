import { ReactNode } from 'react';

export default function EmptyState({
    title,
    description,
    action,
    compact = false,
}: {
    title: string;
    description?: string;
    action?: ReactNode;
    compact?: boolean;
}) {
    return (
        <div
            className={`rounded-public border border-dashed border-public-border bg-public-elevated text-center ${
                compact ? 'px-4 py-6' : 'px-6 py-12'
            }`}
        >
            <p className="text-sm font-medium text-public-fg">{title}</p>
            {description && (
                <p className="mt-1.5 text-sm text-public-muted">{description}</p>
            )}
            {action && <div className="mt-3">{action}</div>}
        </div>
    );
}
