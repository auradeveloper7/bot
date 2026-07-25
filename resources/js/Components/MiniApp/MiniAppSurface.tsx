import { ReactNode } from 'react';

export default function MiniAppSurface({
    children,
    className = '',
    padding = true,
}: {
    children: ReactNode;
    className?: string;
    padding?: boolean;
}) {
    return (
        <div
            className={`rounded-2xl border border-public-border bg-public-elevated shadow-public-sm ${
                padding ? 'p-4' : ''
            } ${className}`}
        >
            {children}
        </div>
    );
}
