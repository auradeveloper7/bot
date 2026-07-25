import { ReactNode } from 'react';

export default function StatCard({
    label,
    value,
    hint,
    compact = false,
}: {
    label: string;
    value: React.ReactNode;
    hint?: string;
    compact?: boolean;
}) {
    return (
        <div
            className={`rounded-public border border-public-border bg-public-elevated shadow-public-sm ${
                compact ? 'p-3' : 'p-4'
            }`}
        >
            <p
                className={`text-public-muted ${compact ? 'text-xs' : 'text-sm'}`}
            >
                {label}
            </p>
            <p
                className={`font-semibold text-public-fg ${
                    compact ? 'mt-1 text-lg' : 'mt-2 text-2xl'
                }`}
            >
                {value}
            </p>
            {hint && (
                <p className="mt-0.5 text-xs text-public-muted">{hint}</p>
            )}
        </div>
    );
}
