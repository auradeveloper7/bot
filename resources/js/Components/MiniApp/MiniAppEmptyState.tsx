import { ReactNode } from 'react';
import PublicButton from '@/Components/Public/PublicButton';

export default function MiniAppEmptyState({
    title,
    description,
    actionLabel,
    actionHref,
    compact = true,
}: {
    title: string;
    description?: string;
    actionLabel?: string;
    actionHref?: string;
    compact?: boolean;
}) {
    let action: ReactNode | undefined;
    if (actionLabel && actionHref) {
        action = (
            <PublicButton href={actionHref} className="min-h-11 w-full sm:w-auto">
                {actionLabel}
            </PublicButton>
        );
    }

    return (
        <div
            className={`rounded-2xl border border-dashed border-public-border bg-public-elevated text-center ${
                compact ? 'px-4 py-8' : 'px-6 py-12'
            }`}
        >
            <p className="text-sm font-semibold text-public-fg">{title}</p>
            {description && (
                <p className="mt-1.5 text-sm text-public-muted">{description}</p>
            )}
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}
