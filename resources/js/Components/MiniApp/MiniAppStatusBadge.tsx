type Variant = 'primary' | 'success' | 'warning' | 'danger' | 'neutral';

const styles: Record<Variant, string> = {
    primary: 'bg-public-soft text-public-soft-fg',
    success: 'bg-public-success-soft text-public-success',
    warning: 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300',
    danger: 'bg-public-danger-soft text-public-danger',
    neutral: 'bg-public-overlay text-public-muted',
};

export default function MiniAppStatusBadge({
    children,
    variant = 'neutral',
}: {
    children: React.ReactNode;
    variant?: Variant;
}) {
    return (
        <span
            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ${styles[variant]}`}
        >
            {children}
        </span>
    );
}
