import { PropsWithChildren } from 'react';

export default function PublicCard({
    children,
    className = '',
    as: Tag = 'div',
}: PropsWithChildren<{
    className?: string;
    as?: 'div' | 'article' | 'section';
}>) {
    return (
        <Tag
            className={`rounded-public border border-public-border bg-public-elevated p-5 shadow-public-sm ${className}`}
        >
            {children}
        </Tag>
    );
}
