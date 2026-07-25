import { ButtonHTMLAttributes, ReactNode } from 'react';
import { Link } from '@inertiajs/react';

type Variant = 'primary' | 'secondary' | 'ghost';

const variants: Record<Variant, string> = {
    primary:
        'bg-public-primary text-public-primary-fg hover:bg-public-primary-hover shadow-public-sm',
    secondary:
        'border border-public-border bg-public-elevated text-public-fg hover:bg-public-overlay',
    ghost: 'text-public-muted hover:bg-public-overlay hover:text-public-fg',
};

type CommonProps = {
    variant?: Variant;
    className?: string;
    disabled?: boolean;
    children: ReactNode;
};

type ButtonProps = CommonProps &
    ButtonHTMLAttributes<HTMLButtonElement> & {
        href?: undefined;
    };

type LinkProps = CommonProps & {
    href: string;
    method?: 'get' | 'post';
    as?: 'button';
};

export default function PublicButton(props: ButtonProps | LinkProps) {
    const {
        variant = 'primary',
        className = '',
        disabled = false,
        children,
    } = props;

    const classes = `inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-public-ring disabled:cursor-not-allowed disabled:opacity-50 ${variants[variant]} ${className}`;

    if ('href' in props && props.href) {
        return (
            <Link
                href={props.href}
                method={props.method}
                as={props.as}
                className={classes}
                aria-disabled={disabled || undefined}
                tabIndex={disabled ? -1 : undefined}
            >
                {children}
            </Link>
        );
    }

    const { href: _href, ...buttonProps } = props as ButtonProps;

    return (
        <button {...buttonProps} className={classes} disabled={disabled}>
            {children}
        </button>
    );
}
