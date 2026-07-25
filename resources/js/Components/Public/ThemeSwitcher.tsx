import { useI18n } from '@/i18n';
import { ThemeMode, useTheme } from '@/theme/ThemeProvider';

const options: ThemeMode[] = ['light', 'dark'];

export default function ThemeSwitcher({
    className = '',
}: {
    className?: string;
}) {
    const { theme, setTheme } = useTheme();
    const { t } = useI18n();

    return (
        <div
            className={`inline-flex items-center gap-1 rounded-full border border-public-border bg-public-elevated p-1 shadow-public-sm ${className}`}
            role="group"
            aria-label={t('theme.label')}
        >
            {options.map((option) => {
                const active = theme === option;
                return (
                    <button
                        key={option}
                        type="button"
                        onClick={() => setTheme(option)}
                        aria-pressed={active}
                        className={`rounded-full px-2.5 py-1 text-xs font-medium transition ${
                            active
                                ? 'bg-public-primary text-public-primary-fg'
                                : 'text-public-muted hover:text-public-fg'
                        }`}
                    >
                        {t(`theme.${option}`)}
                    </button>
                );
            })}
        </div>
    );
}
