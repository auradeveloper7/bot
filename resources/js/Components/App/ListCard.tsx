import { Link } from '@inertiajs/react';
import { ReactNode } from 'react';

export default function ListCard({
    href,
    title,
    meta,
    trailing,
}: {
    href?: string;
    title: ReactNode;
    meta?: ReactNode;
    trailing?: ReactNode;
}) {
    const body = (
        <div className="flex items-center justify-between gap-3 px-4 py-3">
            <div className="min-w-0">
                <div className="font-medium text-public-fg">{title}</div>
                {meta && (
                    <div className="mt-0.5 text-sm text-public-muted">
                        {meta}
                    </div>
                )}
            </div>
            {trailing}
        </div>
    );

    if (href) {
        return (
            <Link
                href={href}
                className="block border-b border-public-border last:border-b-0 transition hover:bg-public-overlay"
            >
                {body}
            </Link>
        );
    }

    return (
        <div className="border-b border-public-border last:border-b-0">
            {body}
        </div>
    );
}
