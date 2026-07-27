import { AccountPreviewBundle } from '@/Components/Owner/Setup/WizardAccountPreview';
import { BrandPreviewBundle } from '@/Components/Owner/Setup/WizardBrandPreview';
import { useWizardDraft } from '@/Components/Owner/Setup/WizardDraftContext';
import { PaymentPreviewBundle } from '@/Components/Owner/Setup/WizardPaymentPreview';
import { TemplatePreviewBundle } from '@/Components/Owner/Setup/WizardTemplatePreview';
import { useEffect, useState } from 'react';

const IMG = {
    sneaker: '/images/login/sneaker.jpg',
    hoodie: '/images/login/hoodie.jpg',
    watch: '/images/login/watch.jpg',
    glasses: '/images/login/glasses.jpg',
    bag: '/images/login/bag.jpg',
};

const PRODUCTS = [
    { id: 1, name: 'عینک آفتابی کلاسیک', price: '۱٬۲۸۰٬۰۰۰', image: IMG.glasses, badge: 'جدید' },
    { id: 2, name: 'هودی مینیمال مشکی', price: '۲٬۴۵۰٬۰۰۰', image: IMG.hoodie, badge: null },
    { id: 3, name: 'ساعت استیل نقره‌ای', price: '۴٬۹۰۰٬۰۰۰', image: IMG.watch, badge: 'جدید' },
    { id: 4, name: 'کیف چرمی لوکس', price: '۳٬۱۵۰٬۰۰۰', image: IMG.bag, badge: null },
];

const FEATURES = [
    { label: 'ارسال سریع', d: 'M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5' },
    { label: 'ضمانت اصالت', d: 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z' },
    { label: 'پشتیبانی ۲۴/۷', d: 'M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z' },
    { label: 'پرداخت امن', d: 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z' },
];

const NAV = ['خانه', 'فروشگاه', 'دسته‌بندی', 'درباره ما', 'تماس'];

function useLiveTick(...deps: Array<string | number>) {
    const [tick, setTick] = useState(0);
    useEffect(() => {
        setTick((n) => n + 1);
        // Intentionally re-pulse when any live draft field changes.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, deps);
    return tick;
}

function ProductCard({
    product,
}: {
    product: (typeof PRODUCTS)[number];
}) {
    return (
        <article className="aura-wizard-product group">
            <div className="aspect-square overflow-hidden">
                <img
                    src={product.image}
                    alt={product.name}
                    className="h-full w-full object-cover motion-safe:transition motion-safe:duration-500 group-hover:scale-[1.04]"
                />
                <div className="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/35 via-transparent to-transparent" />
                {product.badge ? (
                    <span className="absolute start-1.5 top-1.5 rounded-full bg-violet-500 px-1.5 py-0.5 text-[8px] font-semibold text-white shadow-lg shadow-violet-500/40">
                        {product.badge}
                    </span>
                ) : null}
            </div>
            <div className="p-2">
                <p className="truncate text-[10px] font-semibold text-white">{product.name}</p>
                <p className="mt-1 text-[10px] font-bold text-violet-300" dir="ltr">
                    {product.price} <span className="text-[8px] font-medium text-white/35">تومان</span>
                </p>
            </div>
        </article>
    );
}

function DesktopStorefront() {
    const { draft } = useWizardDraft();
    const liveKey = useLiveTick(draft.name, draft.description, draft.category);

    return (
        <div className="aura-wizard-preview-card">
            <div className="flex items-center gap-1.5 border-b border-white/[0.06] bg-[#14111c] px-3 py-2">
                <span className="h-2 w-2 rounded-full bg-rose-400/80" />
                <span className="h-2 w-2 rounded-full bg-amber-300/80" />
                <span className="h-2 w-2 rounded-full bg-emerald-400/80" />
                <span
                    key={`url-${liveKey}`}
                    className="aura-wizard-live-chip ms-2 h-5 flex-1 rounded-md bg-black/30 px-2 text-[9px] leading-5 text-white/30"
                    dir="ltr"
                >
                    aura.shop/{draft.name.replace(/\s+/g, '-').toLowerCase() || 'store'}
                </span>
            </div>

            <div className="border-b border-white/[0.05] px-3 py-2.5">
                <div className="flex items-center gap-2">
                    <div className="flex min-w-0 items-center gap-2">
                        <span
                            key={`avatar-${liveKey}`}
                            className="aura-wizard-live-chip flex h-8 w-8 items-center justify-center rounded-full bg-violet-500/25 text-[11px] font-bold text-violet-100 ring-1 ring-violet-400/35"
                        >
                            {(draft.name.trim()[0] || 'A').toUpperCase()}
                        </span>
                        <div className="min-w-0">
                            <p key={`name-${liveKey}`} className="aura-wizard-live-chip truncate text-[12px] font-bold text-white">
                                {draft.name || 'Aura Store'}
                            </p>
                            <p key={`cat-${liveKey}`} className="aura-wizard-live-chip truncate text-[9px] text-white/40">
                                {draft.category}
                            </p>
                        </div>
                    </div>
                    <div className="mx-2 hidden min-w-0 flex-1 items-center gap-1.5 rounded-full border border-white/[0.06] bg-black/25 px-2.5 py-1.5 md:flex">
                        <svg className="h-3 w-3 shrink-0 text-white/30" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden>
                            <path strokeLinecap="round" strokeLinejoin="round" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z" />
                        </svg>
                        <span className="truncate text-[9px] text-white/30">جستجو در فروشگاه...</span>
                    </div>
                    <span className="relative ms-auto flex h-8 w-8 items-center justify-center rounded-full border border-white/10 text-white/60">
                        <svg className="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden>
                            <path strokeLinecap="round" strokeLinejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272" />
                        </svg>
                        <span className="absolute -end-1 -top-1 flex h-3.5 min-w-3.5 items-center justify-center rounded-full bg-violet-500 px-0.5 text-[8px] font-bold text-white">
                            ۱
                        </span>
                    </span>
                </div>
                <div className="mt-2 flex flex-wrap gap-x-3 gap-y-1">
                    {NAV.map((item, i) => (
                        <span
                            key={item}
                            className={`text-[9px] ${i === 0 ? 'font-semibold text-violet-300' : 'text-white/40'}`}
                        >
                            {item}
                        </span>
                    ))}
                </div>
            </div>

            <div className="space-y-3.5 p-3.5">
                <div className="relative overflow-hidden rounded-xl aura-wizard-preview-hero border border-white/[0.07] bg-[#101018] shadow-[0_20px_48px_-24px_rgba(0,0,0,0.9)]">
                    <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_75%_40%,rgba(124,58,237,0.22),transparent_58%)]" />
                    <div className="relative grid h-full min-h-[10.75rem] grid-cols-[0.9fr_1.1fr]">
                        <div className="relative z-10 flex flex-col justify-center gap-2.5 p-3.5 sm:p-5">
                            <span className="inline-flex w-fit rounded-full bg-violet-500 px-2.5 py-0.5 text-[8px] font-bold text-white shadow-lg shadow-violet-500/40">
                                ۳۰٪ OFF
                            </span>
                            <h3 className="text-[14px] font-bold leading-6 tracking-tight text-white sm:text-[16px]">
                                کالکشن جدید تابستانه ۲۰۲۵
                            </h3>
                            <p
                                key={`desc-${liveKey}`}
                                className="aura-wizard-live-chip line-clamp-2 text-[10px] leading-4 text-white/45"
                            >
                                {draft.description || 'فروشگاه محصولات با کیفیت و اورجینال'}
                            </p>
                            <button type="button" className="aura-wizard-cta !min-h-8 w-fit !rounded-xl !px-3 !text-[10px]">
                                مشاهده محصولات
                            </button>
                        </div>
                        <div className="relative flex items-center justify-center overflow-hidden">
                            <div className="absolute inset-[4%] rounded-full bg-[radial-gradient(circle,rgba(124,58,237,0.42),transparent_68%)] blur-[2px]" />
                            <img
                                src={IMG.sneaker}
                                alt=""
                                className="relative z-10 h-[96%] w-auto max-w-[98%] object-contain drop-shadow-[0_22px_40px_rgba(0,0,0,0.65)] motion-safe:transition motion-safe:duration-500 hover:scale-[1.03]"
                            />
                        </div>
                    </div>
                </div>

                <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    {FEATURES.map((f) => (
                        <div
                            key={f.label}
                            className="flex items-center gap-1.5 rounded-xl border border-white/[0.06] bg-white/[0.025] px-2 py-2 motion-safe:transition hover:border-white/12 hover:bg-white/[0.04]"
                        >
                            <svg className="h-3.5 w-3.5 shrink-0 text-violet-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d={f.d} />
                            </svg>
                            <span className="truncate text-[8px] text-white/55">{f.label}</span>
                        </div>
                    ))}
                </div>

                <div>
                    <div className="mb-2.5 flex items-end justify-between">
                        <p className="text-[12px] font-semibold text-white">محصولات ویژه</p>
                        <span className="text-[9px] text-white/30">{draft.currency}</span>
                    </div>
                    <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        {PRODUCTS.map((product) => (
                            <ProductCard key={product.id} product={product} />
                        ))}
                    </div>
                </div>
            </div>
        </div>
    );
}

function PhoneStorefront() {
    const { draft } = useWizardDraft();
    const liveKey = useLiveTick(draft.name, draft.description, draft.category, draft.country);

    return (
        <div className="aura-wizard-phone-shell">
            <div className="aura-wizard-phone-bezel bg-[#1c1824]">
                <div className="aura-wizard-phone-screen bg-[#14101c]">
                    <div className="mx-auto mt-1.5 h-1 w-11 rounded-full bg-white/20" />
                    <div className="flex items-center gap-1.5 px-2.5 pb-1.5 pt-2.5">
                        <span
                            key={`p-av-${liveKey}`}
                            className="aura-wizard-live-chip flex h-6 w-6 items-center justify-center rounded-full bg-violet-500/30 text-[9px] font-bold text-violet-100"
                        >
                            {(draft.name.trim()[0] || 'A').toUpperCase()}
                        </span>
                        <div className="min-w-0 flex-1">
                            <p key={`p-name-${liveKey}`} className="aura-wizard-live-chip truncate text-[10px] font-bold text-white">
                                {draft.name || 'Aura Store'}
                            </p>
                            <p className="truncate text-[8px] text-white/35">{draft.country}</p>
                        </div>
                    </div>

                    <div className="space-y-1.5 px-2 pb-2">
                        <div className="relative overflow-hidden rounded-xl aura-wizard-preview-card-inner">
                            <img src={IMG.sneaker} alt="" className="aspect-[16/10] w-full object-cover" />
                            <div className="absolute inset-0 bg-gradient-to-t from-black/75 via-black/10 to-transparent" />
                            <div className="absolute inset-x-0 bottom-0 p-1.5">
                                <p className="truncate text-[9px] font-bold text-white">کالکشن تابستانه</p>
                                <p key={`p-desc-${liveKey}`} className="aura-wizard-live-chip mt-0.5 line-clamp-1 text-[7px] text-white/55">
                                    {draft.description}
                                </p>
                            </div>
                        </div>
                        <p className="px-0.5 text-[8px] font-medium text-violet-300/80">{draft.category}</p>
                        <div className="grid grid-cols-2 gap-1.5">
                            {PRODUCTS.slice(0, 2).map((p) => (
                                <div
                                    key={p.id}
                                    className="aura-wizard-preview-card-inner overflow-hidden"
                                >
                                    <img src={p.image} alt="" className="aspect-square w-full object-cover" />
                                    <p className="truncate px-1 py-0.5 text-[7px] text-white/70">{p.name}</p>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="grid grid-cols-4 border-t border-white/[0.06] bg-black/25 px-1 py-1.5">
                        {['خانه', 'فروشگاه', 'سبد', 'من'].map((item, i) => (
                            <span
                                key={item}
                                className={`text-center text-[7px] ${i === 0 ? 'font-semibold text-violet-300' : 'text-white/35'}`}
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

function buildAccountPreview(summary?: Record<string, unknown>) {
    const name = typeof summary?.name === 'string' ? summary.name : 'کاربر Aura';
    const email = typeof summary?.email === 'string' ? summary.email : 'user@aura.shop';
    const mobile = typeof summary?.mobile === 'string' ? summary.mobile : undefined;
    let createdLabel = 'امروز';
    try {
        createdLabel = new Intl.DateTimeFormat('fa-IR', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(new Date());
    } catch {
        // keep fallback
    }
    return { name, email, mobile, createdLabel };
}

export default function WizardPreview({
    step,
    summary,
}: {
    step: string;
    storeName?: string | null;
    summary?: Record<string, unknown>;
}) {
    const [mode, setMode] = useState<'desktop' | 'mobile'>('desktop');
    const isRegisterStep = step === 'register';
    const isStoreStep = step === 'store';
    const isPaymentStep = step === 'payment';
    const isTemplateStep = step === 'template';
    const isCustomizeStep = step === 'customize';
    const showDualPreview =
        isRegisterStep || isStoreStep || isPaymentStep || isTemplateStep || isCustomizeStep;
    const accountPreview = buildAccountPreview(summary);

    const title = isRegisterStep
        ? 'پیش‌نمایش داشبورد حساب'
        : isPaymentStep
          ? 'پیش‌نمایش تجربه پرداخت مشتری'
          : isTemplateStep
            ? 'پیش‌نمایش زنده قالب'
            : 'پیش‌نمایش زنده فروشگاه';
    const subtitle = isRegisterStep
        ? 'حساب شما فعال است و آماده ساخت فروشگاه هستید'
        : isPaymentStep
          ? 'شماره کارت، نام دارنده و توضیحات پرداخت همین حالا در چک‌اوت دیده می‌شوند'
          : isTemplateStep
            ? 'با انتخاب هر قالب، دسکتاپ و موبایل فوراً به‌روز می‌شوند'
            : isCustomizeStep
              ? 'تغییرات شما به‌صورت لحظه‌ای اعمال می‌شود.'
              : 'نام، توضیح و دسته‌بندی همین حالا به‌روز می‌شوند';

    return (
        <aside className="aura-wizard-fade aura-wizard-surface flex h-full min-h-0 flex-col overflow-hidden rounded-[1.75rem]">
            <div className="flex shrink-0 items-start justify-between gap-3 border-b border-white/[0.06] px-5 py-3.5 sm:px-6">
                <div className="min-w-0">
                    <div className="flex items-center gap-2">
                        <h3 className="aura-wizard-stage-title">{title}</h3>
                        <span className="aura-wizard-live-pill">
                            <span className="aura-wizard-live-dot h-1.5 w-1.5 rounded-full bg-violet-400" />
                            زنده
                        </span>
                    </div>
                    <p className="aura-wizard-stage-desc">{subtitle}</p>
                </div>
                <div
                    className="inline-flex items-center rounded-xl border border-white/10 bg-black/25 p-0.5"
                    role="group"
                    aria-label="حالت پیش‌نمایش"
                >
                    <button
                        type="button"
                        onClick={() => setMode('desktop')}
                        className={`inline-flex items-center justify-center rounded-lg motion-safe:transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-400 ${
                            isCustomizeStep ? 'h-8 gap-1.5 px-2.5 text-[10px] font-semibold' : 'h-8 w-8'
                        } ${
                            mode === 'desktop'
                                ? 'bg-violet-500 text-white shadow-lg shadow-violet-500/30'
                                : 'text-white/40 hover:text-white/70'
                        }`}
                        aria-pressed={mode === 'desktop'}
                        aria-label="نمایش دسکتاپ"
                    >
                        <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M9 17.25v1.007a1 1 0 01-.97 1.006c-.346.027-.68.043-1.005.043H4.975c-.325 0-.66-.016-1.005-.043a1 1 0 01-.97-1.006V17.25m12-1.5V5.25A2.25 2.25 0 0015.75 3H4.5A2.25 2.25 0 002.25 5.25v10.5A2.25 2.25 0 004.5 18h11.25a2.25 2.25 0 002.25-2.25zM21 14.25v-2.625a2.25 2.25 0 00-1.07-1.916l-2.18-1.261" />
                        </svg>
                        {isCustomizeStep ? <span>نمایش دسکتاپ</span> : null}
                    </button>
                    <button
                        type="button"
                        onClick={() => setMode('mobile')}
                        className={`inline-flex items-center justify-center rounded-lg motion-safe:transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-400 ${
                            isCustomizeStep ? 'h-8 gap-1.5 px-2.5 text-[10px] font-semibold' : 'h-8 w-8'
                        } ${
                            mode === 'mobile'
                                ? 'bg-violet-500 text-white shadow-lg shadow-violet-500/30'
                                : 'text-white/40 hover:text-white/70'
                        }`}
                        aria-pressed={mode === 'mobile'}
                        aria-label="نمایش موبایل"
                    >
                        <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                        </svg>
                        {isCustomizeStep ? <span>نمایش موبایل</span> : null}
                    </button>
                </div>
            </div>

            <div className="relative min-h-0 flex-1 overflow-hidden p-4 sm:p-5">
                <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_70%_20%,rgba(124,58,237,0.14),transparent_55%)]" />
                {showDualPreview ? (
                    isRegisterStep ? (
                        <div className="aura-wizard-preview-viewport">
                            <AccountPreviewBundle mode={mode} account={accountPreview} />
                        </div>
                    ) : isPaymentStep ? (
                        <div className="aura-wizard-preview-viewport">
                            <PaymentPreviewBundle mode={mode} />
                        </div>
                    ) : isTemplateStep ? (
                        <div className="aura-wizard-preview-viewport">
                            <TemplatePreviewBundle mode={mode} />
                        </div>
                    ) : isCustomizeStep ? (
                        <div className="aura-wizard-preview-viewport">
                            <BrandPreviewBundle mode={mode} />
                        </div>
                    ) : mode === 'desktop' ? (
                        <div className="aura-wizard-preview-dual">
                            <div className="min-w-0 flex-1">
                                <DesktopStorefront />
                            </div>
                            <div className="hidden shrink-0 xl:block">
                                <PhoneStorefront />
                            </div>
                        </div>
                    ) : (
                        <div className="aura-wizard-preview-viewport">
                            <PhoneStorefront />
                        </div>
                    )
                ) : (
                    <div className="aura-wizard-preview-viewport">
                        <div className="max-w-sm rounded-2xl border border-white/[0.06] bg-white/[0.03] p-5 text-center">
                            <p className="text-sm font-semibold text-white">پیش‌نمایش این مرحله</p>
                            <p className="mt-2 text-xs leading-6 text-white/40">
                                پیش‌نمایش زنده برای این مرحله به‌زودی تکمیل می‌شود.
                            </p>
                        </div>
                    </div>
                )}
            </div>

            {isRegisterStep ? (
                <div className="shrink-0 border-t border-white/[0.05] px-5 py-2.5 sm:px-6">
                    <div className="aura-wizard-success-banner flex items-start gap-2.5 rounded-2xl border border-emerald-400/25 bg-emerald-500/10 px-3.5 py-3">
                        <span className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-500/20 text-emerald-200 ring-1 ring-emerald-400/35">
                            <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.4} d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                        <div>
                            <p className="text-[11px] font-bold text-emerald-100">حساب شما با موفقیت ایجاد شد</p>
                            <p className="mt-1 text-[10px] leading-5 text-emerald-100/75">
                                شما آماده ساخت فروشگاه خود هستید.
                            </p>
                        </div>
                    </div>
                </div>
            ) : isCustomizeStep ? (
                <div className="shrink-0 border-t border-white/[0.05] px-5 py-2.5 sm:px-6">
                    <div className="flex items-start gap-2">
                        <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-lg bg-violet-500/15 text-violet-300">
                            <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 10-7.517 0c.85.493 1.509 1.333 1.509 2.316V18" />
                            </svg>
                        </span>
                        <p className="text-[10px] leading-5 text-white/45">
                            نکته: لوگوی حرفه‌ای و برند قوی، اعتماد مشتری را افزایش می‌دهد و فروش شما را بیشتر می‌کند.
                        </p>
                    </div>
                </div>
            ) : null}
        </aside>
    );
}
