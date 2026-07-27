import { useI18n } from '@/i18n';

const FEATURES = [
    { key: 'telegram', icon: 'M12 3c4.97 0 9 3.582 9 8s-4.03 8-9 8c-.79 0-1.56-.09-2.29-.26L5 21l1.4-3.6C4.9 16.1 3 13.74 3 11c0-4.418 4.03-8 9-8z' },
    { key: 'bot', icon: 'M12 3v2m0 14v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M3 12h2m14 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41M9 12a3 3 0 106 0 3 3 0 00-6 0z' },
    { key: 'payment', icon: 'M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z' },
    { key: 'manage', icon: 'M21 7.5l-9-4.5-9 4.5m18 0l-9 4.5m9-4.5v9l-9 4.5m0-9L3 7.5m9 4.5v9M3 7.5v9l9 4.5' },
    { key: 'analytics', icon: 'M3 13.5l4.5-4.5 4 4L21 4.5M21 4.5H14.25M21 4.5v6.75' },
] as const;

export default function WizardHero({
    storeName,
    percent,
    completedCount,
    totalCount,
}: {
    storeName?: string | null;
    percent: number;
    completedCount: number;
    totalCount: number;
}) {
    const { t } = useI18n();
    const remaining = Math.max(0, totalCount - completedCount);
    const safePercent = Math.min(100, Math.max(0, percent));

    return (
        <section className="aura-wizard-fade relative overflow-hidden rounded-[2rem] border border-white/10 bg-gradient-to-bl from-[#1e1b4b] via-[#312e81] to-[#0f172a] p-5 text-white shadow-[0_30px_80px_-30px_rgba(49,46,129,0.85)] sm:p-7 lg:p-9">
            <div className="aura-wizard-noise pointer-events-none absolute inset-0 opacity-40" aria-hidden />
            <div className="pointer-events-none absolute -start-20 -top-24 h-72 w-72 rounded-full bg-violet-500/30 blur-3xl" aria-hidden />
            <div className="pointer-events-none absolute -bottom-28 -end-16 h-80 w-80 rounded-full bg-fuchsia-400/20 blur-3xl" aria-hidden />
            <div className="pointer-events-none absolute start-1/3 top-1/2 h-40 w-40 -translate-y-1/2 rounded-full bg-indigo-400/20 blur-2xl" aria-hidden />

            <div className="relative grid items-center gap-8 lg:grid-cols-2 lg:gap-10">
                <div className="order-2 min-w-0 lg:order-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="inline-flex rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-semibold text-indigo-100 backdrop-blur-sm">
                            {t('owner.setup.wizard.hero.smartEyebrow')}
                        </span>
                        <span className="inline-flex rounded-full border border-emerald-300/30 bg-emerald-400/15 px-3 py-1 text-[11px] font-semibold text-emerald-100">
                            {safePercent}% ·{' '}
                            {remaining === 0
                                ? t('owner.setup.wizard.progressReady')
                                : t('owner.setup.wizard.remainingOf', { count: remaining })}
                        </span>
                    </div>

                    <h1 className="mt-4 text-2xl font-bold leading-[1.25] tracking-tight sm:text-3xl lg:text-[2.15rem]">
                        {t('owner.setup.wizard.hero.premiumHeadline')}
                    </h1>
                    <p className="mt-3 max-w-xl text-sm leading-7 text-indigo-100/90 sm:text-[0.95rem]">
                        {t('owner.setup.wizard.hero.premiumSubtitle')}
                    </p>

                    <div className="aura-wizard-stagger mt-6 grid gap-2.5 sm:grid-cols-2">
                        {FEATURES.map((item) => (
                            <div
                                key={item.key}
                                className="flex items-center gap-2.5 rounded-2xl border border-white/15 bg-white/10 px-3 py-2.5 text-xs font-medium backdrop-blur-md sm:text-sm"
                            >
                                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-indigo-500/30 text-indigo-100 ring-1 ring-white/15">
                                    <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.75} d={item.icon} />
                                    </svg>
                                </span>
                                <span>{t(`owner.setup.wizard.hero.features.${item.key}`)}</span>
                            </div>
                        ))}
                    </div>
                </div>

                <div className="order-1 relative mx-auto w-full max-w-lg lg:order-2">
                    <div className="relative mx-auto h-[300px] w-full sm:h-[340px]">
                        {/* Browser / dashboard frame */}
                        <div className="absolute start-0 top-8 hidden w-[52%] -rotate-2 rounded-2xl border border-white/20 bg-slate-950/50 p-2 shadow-2xl backdrop-blur-md sm:block">
                            <div className="mb-2 flex items-center gap-1.5 px-1">
                                <span className="h-2 w-2 rounded-full bg-rose-400/80" />
                                <span className="h-2 w-2 rounded-full bg-amber-300/80" />
                                <span className="h-2 w-2 rounded-full bg-emerald-400/80" />
                                <span className="ms-2 h-2 flex-1 rounded-full bg-white/10" />
                            </div>
                            <div className="rounded-xl bg-gradient-to-b from-slate-900 to-indigo-950 p-3">
                                <p className="text-[10px] font-semibold text-indigo-100">
                                    {t('owner.setup.wizard.hero.mockDashboard')}
                                </p>
                                <div className="mt-2 grid grid-cols-2 gap-2">
                                    <div className="rounded-xl bg-emerald-400/20 p-2">
                                        <p className="text-[9px] text-emerald-100/80">{t('owner.setup.wizard.hero.floatSales')}</p>
                                        <p className="mt-1 text-sm font-bold text-white" dir="ltr">+24%</p>
                                    </div>
                                    <div className="rounded-xl bg-sky-400/20 p-2">
                                        <p className="text-[9px] text-sky-100/80">{t('owner.setup.wizard.hero.floatOrders')}</p>
                                        <p className="mt-1 text-sm font-bold text-white" dir="ltr">18</p>
                                    </div>
                                </div>
                                <div className="mt-2 h-14 rounded-xl bg-white/5 ring-1 ring-white/10" />
                            </div>
                        </div>

                        {/* Phone mockup */}
                        <div className="absolute start-1/2 top-0 z-10 w-[200px] -translate-x-1/2 rotate-1 rounded-[1.75rem] border border-white/30 bg-slate-950/60 p-2 shadow-[0_30px_60px_-20px_rgba(0,0,0,0.65)] backdrop-blur-md sm:w-[220px]">
                            <div className="overflow-hidden rounded-[1.35rem] bg-gradient-to-b from-slate-900 to-indigo-950">
                                <div className="mx-auto mt-1.5 h-1.5 w-16 rounded-full bg-white/15" />
                                <div className="flex items-center gap-2 border-b border-white/10 px-3 py-2.5">
                                    <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-400 to-violet-600 text-[10px] font-bold">
                                        A
                                    </span>
                                    <div className="min-w-0">
                                        <p className="truncate text-[11px] font-semibold">
                                            {storeName || t('owner.setup.wizard.hero.mockStore')}
                                        </p>
                                        <p className="text-[9px] text-indigo-200/80">
                                            {t('owner.setup.wizard.hero.mockHint')}
                                        </p>
                                    </div>
                                </div>
                                <div className="space-y-2 p-3">
                                    <div className="overflow-hidden rounded-xl bg-gradient-to-l from-violet-500/40 to-indigo-400/20 p-2.5 ring-1 ring-white/10">
                                        <p className="text-[10px] font-semibold text-white">
                                            {t('owner.setup.wizard.hero.demoProduct')}
                                        </p>
                                        <p className="mt-1 text-[10px] text-indigo-100/80" dir="ltr">
                                            450,000 IRR
                                        </p>
                                    </div>
                                    <div className="grid grid-cols-2 gap-2">
                                        <div className="rounded-xl bg-white/5 p-2 ring-1 ring-white/10">
                                            <p className="text-[9px] text-indigo-100/70">
                                                {t('owner.setup.wizard.hero.demoCategory')}
                                            </p>
                                            <p className="mt-1 text-[10px] font-semibold">
                                                {t('owner.setup.wizard.hero.demoCategoryName')}
                                            </p>
                                        </div>
                                        <div className="rounded-xl bg-white/5 p-2 ring-1 ring-white/10">
                                            <p className="text-[9px] text-indigo-100/70">
                                                {t('owner.setup.wizard.steps.product.short')}
                                            </p>
                                            <p className="mt-1 text-[10px] font-semibold" dir="ltr">12</p>
                                        </div>
                                    </div>
                                    <div className="flex h-9 items-center justify-center rounded-xl bg-gradient-to-l from-indigo-500 to-violet-500 text-[11px] font-bold shadow-lg shadow-indigo-500/30">
                                        {t('owner.setup.wizard.hero.demoBuy')}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {/* Floating cards */}
                        <div className="absolute bottom-3 end-0 z-20 hidden w-[44%] rounded-2xl border border-white/20 bg-white/10 p-3 shadow-xl backdrop-blur-md sm:block">
                            <p className="text-[10px] font-semibold text-indigo-100">
                                {t('owner.setup.wizard.hero.mockAnalytics')}
                            </p>
                            <div className="mt-2 flex h-12 items-end gap-1">
                                {[35, 55, 42, 78, 50, 92, 68].map((h) => (
                                    <div
                                        key={h}
                                        className="flex-1 rounded-t bg-gradient-to-t from-indigo-300/30 to-fuchsia-300/80"
                                        style={{ height: `${h}%` }}
                                    />
                                ))}
                            </div>
                        </div>

                        <div className="absolute -end-1 top-10 z-20 hidden rounded-2xl border border-emerald-300/30 bg-emerald-500/20 px-3 py-2 text-[10px] font-semibold text-emerald-50 shadow-lg backdrop-blur-md sm:block">
                            {t('owner.setup.wizard.hero.floatPaid')}
                        </div>
                        <div className="absolute bottom-16 start-0 z-20 hidden rounded-2xl border border-indigo-200/30 bg-indigo-500/25 px-3 py-2 text-[10px] font-semibold text-indigo-50 shadow-lg backdrop-blur-md sm:block">
                            {t('owner.setup.wizard.completedOf', {
                                done: completedCount,
                                total: totalCount,
                            })}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}
