import { HTMLAttributes, PropsWithChildren } from 'react';

export default function PublicContainer({
    children,
    className = '',
    as: Tag = 'div',
    ...rest
}: PropsWithChildren<
    {
        className?: string;
        as?: 'div' | 'section' | 'main' | 'header' | 'footer';
    } & HTMLAttributes<HTMLElement>
>) {
    return (
        <Tag
            className={`mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8 ${className}`}
            {...rest}
        >
            {children}
        </Tag>
    );
}
