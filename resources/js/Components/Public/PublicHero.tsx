import ApplicationLogo from '@/Components/ApplicationLogo';
import { useI18n } from '@/i18n';
import { Link } from '@inertiajs/react';

export default function PublicHero({
    title,
    subtitle,
    highlights,
}: {
    title: string;
    subtitle: string;
    highlights: string[];
}) {
    const { t } = useI18n();

    return (
        <div className="flex h-full flex-col justify-between gap-10">
            <div>
                <Link
                    href={route('home')}
                    className="inline-flex items-center gap-2 font-semibold text-public-hero-fg"
                >
                    <ApplicationLogo className="h-8 w-8 fill-current text-public-primary" />
                    <span>{t('landing.brand')}</span>
                </Link>

                <h1 className="mt-10 text-3xl font-bold leading-tight tracking-tight text-public-hero-fg sm:text-4xl">
                    {title}
                </h1>
                <p className="mt-4 max-w-md text-base leading-7 text-public-hero-muted">
                    {subtitle}
                </p>

                <ul className="mt-8 space-y-3">
                    {highlights.map((item) => (
                        <li
                            key={item}
                            className="flex items-start gap-3 text-sm text-public-hero-muted"
                        >
                            <span className="mt-1 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-public-soft text-[11px] font-semibold text-public-soft-fg">
                                ✓
                            </span>
                            <span>{item}</span>
                        </li>
                    ))}
                </ul>
            </div>

            <div className="rounded-public border border-public-border bg-public-elevated p-4 shadow-public">
                <div className="mb-3 flex items-center justify-between">
                    <div className="flex items-center gap-2">
                        <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-public-primary text-xs font-bold text-public-primary-fg">
                            A
                        </div>
                        <div>
                            <p className="text-xs font-semibold text-public-fg">
                                {t('public.auth.mockStore')}
                            </p>
                            <p className="text-[10px] text-public-muted">
                                {t('public.auth.mockHint')}
                            </p>
                        </div>
                    </div>
                    <span className="rounded-full bg-public-soft px-2 py-0.5 text-[10px] font-medium text-public-soft-fg">
                        {t('landing.hero.mock.catalogBadge')}
                    </span>
                </div>
                <div className="grid grid-cols-3 gap-2">
                    {[0, 1, 2].map((index) => (
                        <div
                            key={index}
                            className="overflow-hidden rounded-xl border border-public-border bg-public-bg"
                        >
                            <div className="aspect-square bg-public-soft" />
                            <div className="space-y-1 p-2">
                                <div className="h-1.5 w-full rounded bg-public-border" />
                                <div className="h-1.5 w-1/2 rounded bg-public-border" />
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}
