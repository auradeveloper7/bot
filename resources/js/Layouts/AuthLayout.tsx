import PublicHero from '@/Components/Public/PublicHero';
import ThemeSwitcher from '@/Components/Public/ThemeSwitcher';
import { I18nProvider, useI18n } from '@/i18n';
import { ThemeProvider } from '@/theme/ThemeProvider';
import { PropsWithChildren, ReactNode } from 'react';

type AuthLayoutProps = PropsWithChildren<{
    heroTitleKey?: string;
    heroSubtitleKey?: string;
    formTitleKey?: string;
    formSubtitleKey?: string;
    footer?: ReactNode;
}>;

export default function AuthLayout(props: AuthLayoutProps) {
    return (
        <ThemeProvider>
            <I18nProvider>
                <AuthShell {...props} />
            </I18nProvider>
        </ThemeProvider>
    );
}

function AuthShell({
    heroTitleKey = 'public.auth.welcomeTitle',
    heroSubtitleKey = 'public.auth.defaultSubtitle',
    formTitleKey,
    formSubtitleKey,
    footer,
    children,
}: AuthLayoutProps) {
    const { dir, isFa, lang, setLang, t } = useI18n();

    const highlights = [
        t('public.auth.highlights.one'),
        t('public.auth.highlights.two'),
        t('public.auth.highlights.three'),
    ];

    return (
        <div
            dir={dir}
            className={`min-h-screen bg-public-bg text-public-fg ${isFa ? 'text-right' : 'text-left'}`}
        >
            <div className="grid min-h-screen lg:grid-cols-2">
                <aside className="order-1 bg-public-hero px-6 py-8 sm:px-10 lg:order-none lg:px-12 lg:py-12">
                    <div className="mx-auto flex h-full max-w-lg flex-col">
                        <div className="mb-8 flex items-center justify-between gap-3">
                            <ThemeSwitcher />
                            <div className="flex items-center gap-2 text-xs text-public-hero-muted">
                                <button
                                    type="button"
                                    className={
                                        lang === 'fa'
                                            ? 'font-semibold text-public-hero-fg'
                                            : ''
                                    }
                                    onClick={() => setLang('fa')}
                                >
                                    {t('common.persian')}
                                </button>
                                <span>/</span>
                                <button
                                    type="button"
                                    className={
                                        lang === 'en'
                                            ? 'font-semibold text-public-hero-fg'
                                            : ''
                                    }
                                    onClick={() => setLang('en')}
                                >
                                    {t('common.english')}
                                </button>
                            </div>
                        </div>

                        <PublicHero
                            title={t(heroTitleKey)}
                            subtitle={t(heroSubtitleKey)}
                            highlights={highlights}
                        />
                    </div>
                </aside>

                <section className="order-2 flex items-center justify-center px-4 py-10 sm:px-8 lg:order-none lg:px-12">
                    <div className="w-full max-w-md">
                        {(formTitleKey || formSubtitleKey) && (
                            <div className="mb-8 space-y-2">
                                {formTitleKey && (
                                    <h2 className="text-2xl font-bold tracking-tight text-public-fg">
                                        {t(formTitleKey)}
                                    </h2>
                                )}
                                {formSubtitleKey && (
                                    <p className="text-sm leading-6 text-public-muted">
                                        {t(formSubtitleKey)}
                                    </p>
                                )}
                            </div>
                        )}

                        <div className="rounded-public border border-public-border bg-public-elevated p-6 shadow-public sm:p-8">
                            {children}
                        </div>

                        {footer && <div className="mt-6">{footer}</div>}
                    </div>
                </section>
            </div>
        </div>
    );
}
