import { ReactNode } from 'react';

export default function SectionCard({
    title,
    description,
    action,
    children,
    className = '',
}: {
    title?: string;
    description?: string;
    action?: ReactNode;
    children: ReactNode;
    className?: string;
}) {
    return (
        <section
            className={`rounded-public border border-public-border bg-public-elevated shadow-public-sm ${className}`}
        >
            {(title || action) && (
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-public-border px-4 py-3 sm:px-5">
                    <div>
                        {title && (
                            <h2 className="text-base font-semibold text-public-fg">
                                {title}
                            </h2>
                        )}
                        {description && (
                            <p className="mt-0.5 text-sm text-public-muted">
                                {description}
                            </p>
                        )}
                    </div>
                    {action}
                </div>
            )}
            <div className="p-4 sm:p-5">{children}</div>
        </section>
    );
}
