type Tone = 'neutral' | 'success' | 'warning' | 'danger' | 'info';

const tones: Record<Tone, string> = {
    neutral: 'bg-public-overlay text-public-muted',
    success: 'bg-public-success-soft text-public-success',
    warning: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
    danger: 'bg-public-danger-soft text-public-danger',
    info: 'bg-public-soft text-public-soft-fg',
};

export default function StatusBadge({
    children,
    tone = 'neutral',
}: {
    children: React.ReactNode;
    tone?: Tone;
}) {
    return (
        <span
            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${tones[tone]}`}
        >
            {children}
        </span>
    );
}
