import { ReactNode } from 'react';

export default function MiniAppSection({
    title,
    action,
    children,
    className = '',
}: {
    title?: string;
    action?: ReactNode;
    children: ReactNode;
    className?: string;
}) {
    return (
        <section className={className}>
            {(title || action) && (
                <div className="mb-3 flex items-center justify-between gap-2">
                    {title && (
                        <h2 className="text-[15px] font-bold tracking-tight text-public-fg">
                            {title}
                        </h2>
                    )}
                    {action}
                </div>
            )}
            {children}
        </section>
    );
}
