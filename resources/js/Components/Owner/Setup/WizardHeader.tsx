import ApplicationLogo from '@/Components/ApplicationLogo';
import type { WizardNavigation } from '@/Components/Owner/Setup/types';
import { useI18n } from '@/i18n';
import { Link } from '@inertiajs/react';

export default function WizardHeader({
    navigation,
}: {
    navigation: WizardNavigation;
}) {
    const { t } = useI18n();

    return (
        <header className="shrink-0 border-b border-white/[0.06] bg-[#0a090e]/80 backdrop-blur-xl">
            <div className="flex items-center justify-between gap-3 px-4 py-3.5 sm:px-6 lg:px-8">
                <Link
                    href={route('home')}
                    className="inline-flex items-center gap-2.5 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-400"
                    aria-label={t('owner.setup.wizard.brand')}
                >
                    <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-500/15 ring-1 ring-violet-400/30">
                        <ApplicationLogo className="h-5 w-5 fill-current text-violet-300" />
                    </span>
                    <span className="text-sm font-bold tracking-[0.18em] text-violet-300">
                        AURA
                    </span>
                </Link>

                <div className="min-w-0 flex-1 text-center">
                    <p className="text-sm font-bold text-white sm:text-base">
                        راه‌اندازی فروشگاه
                    </p>
                    <p className="mt-0.5 hidden text-[11px] text-white/40 sm:block">
                        در ۱۰ مرحله فروشگاه خود را حرفه‌ای راه‌اندازی کنید
                    </p>
                </div>

                <div className="flex items-center gap-1.5 sm:gap-2">
                    {navigation.dashboard_href ? (
                        <Link
                            href={navigation.dashboard_href}
                            className="aura-wizard-cta !min-h-9 !rounded-xl !px-3 !text-[11px] sm:!px-4"
                        >
                            ذخیره و خروج
                        </Link>
                    ) : (
                        <Link
                            href={navigation.exit_href}
                            method="post"
                            as="button"
                            className="aura-wizard-cta !min-h-9 !rounded-xl !px-3 !text-[11px] sm:!px-4"
                        >
                            ذخیره و خروج
                        </Link>
                    )}

                    <button
                        type="button"
                        className="inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/10 bg-white/[0.03] text-white/55 motion-safe:transition hover:bg-white/[0.07] hover:text-white"
                        aria-label="راهنما"
                    >
                        <span className="text-sm font-semibold">؟</span>
                    </button>

                    <Link
                        href={navigation.exit_href}
                        method="post"
                        as="button"
                        className="inline-flex h-9 items-center gap-1.5 rounded-xl border border-white/10 bg-white/[0.03] px-2.5 text-[11px] font-semibold text-white/70 motion-safe:transition hover:bg-white/[0.07] hover:text-white sm:px-3"
                    >
                        <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                        </svg>
                        خروج
                    </Link>
                </div>
            </div>
        </header>
    );
}
