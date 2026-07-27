export type AccountPreviewData = {
    name: string;
    email: string;
    mobile?: string;
    createdLabel: string;
};

function initials(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return 'A';
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }
    return `${parts[0][0] ?? ''}${parts[1][0] ?? ''}`.toUpperCase();
}

function StatusRow({
    label,
    value,
    ok = true,
}: {
    label: string;
    value: string;
    ok?: boolean;
}) {
    return (
        <div className="flex items-center justify-between gap-2 rounded-xl border border-white/[0.07] bg-white/[0.03] px-2.5 py-2 motion-safe:transition hover:border-violet-400/25 hover:bg-violet-500/[0.05]">
            <div className="min-w-0">
                <p className="text-[8px] text-white/40">{label}</p>
                <p className="truncate text-[10px] font-semibold text-white">{value}</p>
            </div>
            <span
                className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-full ${
                    ok ? 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-400/30' : 'bg-violet-500/15 text-violet-300 ring-1 ring-violet-400/30'
                }`}
                aria-hidden
            >
                {ok ? (
                    <svg className="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                        <path strokeLinecap="round" strokeLinejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                ) : (
                    <span className="aura-wizard-live-dot h-1.5 w-1.5 rounded-full bg-violet-400" />
                )}
            </span>
        </div>
    );
}

function DesktopAccountDashboard({ account }: { account: AccountPreviewData }) {
    const initial = initials(account.name);

    return (
        <div className="aura-wizard-preview-card aura-wizard-account-preview">
            <div className="flex items-center gap-1.5 border-b border-white/[0.06] bg-[#14111c] px-3 py-2">
                <span className="h-2 w-2 rounded-full bg-rose-400/80" />
                <span className="h-2 w-2 rounded-full bg-amber-300/80" />
                <span className="h-2 w-2 rounded-full bg-emerald-400/80" />
                <span className="ms-2 h-5 flex-1 rounded-md bg-black/30 px-2 text-[9px] leading-5 text-white/35" dir="ltr">
                    dashboard.aura.shop/account
                </span>
            </div>

            <div className="flex items-center gap-2.5 border-b border-white/[0.06] px-3.5 py-3">
                <span className="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-violet-500 to-violet-700 text-[11px] font-black text-white shadow-lg shadow-violet-500/35 ring-2 ring-violet-400/25">
                    {initial}
                </span>
                <div className="min-w-0 flex-1">
                    <p className="truncate text-[12px] font-bold text-white">{account.name || 'کاربر Aura'}</p>
                    <p className="truncate text-[9px] text-white/45" dir="ltr">
                        {account.email}
                    </p>
                </div>
                <button
                    type="button"
                    className="inline-flex h-8 items-center gap-1 rounded-xl border border-white/10 bg-white/[0.04] px-2 text-[9px] font-semibold text-white/70 motion-safe:transition hover:border-violet-400/35 hover:text-white"
                >
                    منو
                    <svg className="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                        <path strokeLinecap="round" strokeLinejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
            </div>

            <div className="space-y-2.5 p-3.5">
                <div className="rounded-xl border border-violet-400/20 bg-gradient-to-l from-violet-500/10 to-transparent p-3 shadow-[0_16px_36px_-24px_rgba(124,58,237,0.65)]">
                    <div className="flex items-start justify-between gap-2">
                        <div>
                            <p className="text-[10px] font-semibold text-violet-200">وضعیت فروشگاه</p>
                            <p className="mt-1 text-[11px] font-bold text-white">آماده شروع راه‌اندازی</p>
                            <p className="mt-1 text-[9px] leading-4 text-white/45">
                                حساب شما فعال است؛ مرحله بعد ساخت فروشگاه است.
                            </p>
                        </div>
                        <span className="aura-wizard-live-dot flex h-2 w-2 shrink-0 rounded-full bg-violet-400 shadow-[0_0_10px_rgba(167,139,250,0.9)]" />
                    </div>
                </div>

                <div className="grid grid-cols-2 gap-2">
                    <StatusRow label="تأیید حساب" value="تأیید شده" />
                    <StatusRow label="تأیید ایمیل" value="تأیید شده" />
                    <StatusRow label="آمادگی فروشگاه" value="در انتظار ساخت" ok={false} />
                    <StatusRow label="امنیت حساب" value="محافظت فعال" />
                </div>

                <div className="grid grid-cols-2 gap-2">
                    <div className="rounded-xl border border-white/[0.07] bg-white/[0.025] px-2.5 py-2">
                        <p className="text-[8px] text-white/40">آخرین ورود</p>
                        <p className="mt-0.5 text-[10px] font-semibold text-white">همین الان</p>
                    </div>
                    <div className="rounded-xl border border-white/[0.07] bg-white/[0.025] px-2.5 py-2">
                        <p className="text-[8px] text-white/40">زمان ایجاد حساب</p>
                        <p className="mt-0.5 text-[10px] font-semibold text-white">{account.createdLabel}</p>
                    </div>
                </div>

                <div className="rounded-xl border border-white/[0.08] bg-black/20 p-3">
                    <div className="mb-2 flex items-center justify-between gap-2">
                        <p className="text-[10px] font-semibold text-white">پیشرفت راه‌اندازی</p>
                        <span className="text-[9px] font-bold text-violet-300">۱۰٪</span>
                    </div>
                    <div className="h-1.5 overflow-hidden rounded-full bg-white/10">
                        <div className="h-full w-[10%] rounded-full bg-gradient-to-l from-violet-400 to-fuchsia-400" />
                    </div>
                    <p className="mt-2 text-[9px] text-white/40">۱ از ۱۰ مرحله تکمیل شده</p>
                    <button
                        type="button"
                        className="aura-wizard-cta mt-2.5 !min-h-9 w-full !rounded-xl !text-[10px]"
                    >
                        ادامه ساخت فروشگاه
                    </button>
                </div>
            </div>
        </div>
    );
}

function PhoneAccountDashboard({ account }: { account: AccountPreviewData }) {
    const initial = initials(account.name);

    return (
        <div className="aura-wizard-phone-shell">
            <div className="aura-wizard-phone-bezel bg-[#1c1824]">
                <div className="aura-wizard-phone-screen bg-[#14101c]">
                    <div className="mx-auto mt-1.5 h-1 w-11 rounded-full bg-white/20" />
                    <div className="flex items-center gap-2 px-2.5 py-2.5">
                        <span className="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-violet-500 to-violet-700 text-[10px] font-black text-white ring-2 ring-violet-400/25">
                            {initial}
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-[10px] font-bold text-white">{account.name || 'کاربر Aura'}</p>
                            <p className="truncate text-[8px] text-white/45" dir="ltr">
                                {account.email}
                            </p>
                        </div>
                        <span className="rounded-lg border border-white/10 px-1.5 py-0.5 text-[7px] text-white/50">منو</span>
                    </div>

                    <div className="space-y-2 px-2 pb-2">
                        <div className="rounded-xl border border-violet-400/20 bg-violet-500/10 p-2">
                            <p className="text-[9px] font-bold text-violet-100">وضعیت فروشگاه</p>
                            <p className="mt-0.5 text-[8px] text-white/55">آماده شروع راه‌اندازی</p>
                        </div>

                        <div className="grid grid-cols-2 gap-1.5">
                            <StatusRow label="حساب" value="فعال" />
                            <StatusRow label="ایمیل" value="تأیید" />
                            <StatusRow label="امنیت" value="فعال" />
                            <StatusRow label="فروشگاه" value="در انتظار" ok={false} />
                        </div>

                        <div className="rounded-xl border border-white/[0.07] bg-white/[0.03] p-2">
                            <div className="mb-1.5 flex items-center justify-between">
                                <p className="text-[8px] font-semibold text-white">پیشرفت</p>
                                <span className="text-[8px] text-violet-300">۱۰٪</span>
                            </div>
                            <div className="h-1 overflow-hidden rounded-full bg-white/10">
                                <div className="h-full w-[10%] rounded-full bg-violet-400" />
                            </div>
                            <button type="button" className="mt-2 w-full rounded-lg bg-violet-500 px-2 py-1 text-[8px] font-bold text-white">
                                ادامه ساخت فروشگاه
                            </button>
                        </div>
                    </div>

                    <div className="grid grid-cols-4 border-t border-white/[0.06] bg-black/25 px-1 py-1.5">
                        {['خانه', 'حساب', 'فروشگاه', 'من'].map((item, i) => (
                            <span
                                key={item}
                                className={`text-center text-[7px] ${i === 1 ? 'font-semibold text-violet-300' : 'text-white/35'}`}
                            >
                                {item}
                            </span>
                        ))}
                    </div>
                </div>
            </div>
        </div>
    );
}

export function AccountPreviewBundle({
    mode,
    account,
}: {
    mode: 'desktop' | 'mobile';
    account: AccountPreviewData;
}) {
    return (
        <div className="aura-wizard-crossfade aura-wizard-preview-dual">
            {mode === 'desktop' ? (
                <>
                    <div className="min-w-0 flex-1">
                        <DesktopAccountDashboard account={account} />
                    </div>
                    <div className="hidden shrink-0 xl:block">
                        <PhoneAccountDashboard account={account} />
                    </div>
                </>
            ) : (
                <PhoneAccountDashboard account={account} />
            )}
        </div>
    );
}
