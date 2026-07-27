import { useWizardDraft } from '@/Components/Owner/Setup/WizardDraftContext';
import {
    buttonRadius,
    radiusClass,
    shadowCss,
} from '@/Components/Owner/Setup/wizardAppearance';
import { useEffect, useState } from 'react';

const IMG = {
    hero: '/images/login/hoodie.jpg',
    bag: '/images/login/bag.jpg',
    watch: '/images/login/watch.jpg',
    glasses: '/images/login/glasses.jpg',
    perfume: '/images/login/sneaker.jpg',
};

const PRODUCTS = [
    { name: 'کیف چرمی لوکس', price: '۳٬۱۵۰٬۰۰۰', image: IMG.bag },
    { name: 'ساعت استیل', price: '۴٬۹۰۰٬۰۰۰', image: IMG.watch },
    { name: 'عینک کلاسیک', price: '۱٬۲۸۰٬۰۰۰', image: IMG.glasses },
    { name: 'عطر ویژه', price: '۲٬۷۵۰٬۰۰۰', image: IMG.perfume },
];

const FEATURES = [
    { label: 'ارسال سریع', d: 'M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5' },
    { label: 'ضمانت اصالت', d: 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z' },
    { label: 'پشتیبانی ۲۴/۷', d: 'M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z' },
    { label: 'پرداخت امن', d: 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z' },
];

const NAV = ['خانه', 'فروشگاه', 'دسته‌بندی', 'درباره ما'];

function useLiveTick(...deps: Array<string | number | null>) {
    const [tick, setTick] = useState(0);
    useEffect(() => {
        setTick((n) => n + 1);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, deps);
    return tick;
}

function BrandMark({
    size,
    className = '',
}: {
    size: number;
    className?: string;
}) {
    const { draft } = useWizardDraft();
    const a = draft.appearance;
    const initial = (draft.name.trim()[0] || 'A').toUpperCase();
    const radius = Math.max(4, size * 0.22);

    if (draft.logoPreviewUrl) {
        return (
            <img
                key={draft.logoPreviewUrl}
                src={draft.logoPreviewUrl}
                alt=""
                className={`aura-wizard-crossfade object-cover shadow-[0_6px_16px_-8px_rgba(0,0,0,0.75)] ${className}`}
                style={{ width: size, height: size, borderRadius: radius }}
            />
        );
    }

    return (
        <span
            className={`inline-flex items-center justify-center font-bold text-white shadow-[0_6px_16px_-8px_rgba(124,58,237,0.55)] ${className}`}
            style={{
                width: size,
                height: size,
                fontSize: Math.max(8, size * 0.38),
                background: `linear-gradient(135deg, ${a.primaryColor}, ${a.secondaryColor})`,
                borderRadius: radius,
            }}
        >
            {initial}
        </span>
    );
}

function DesktopBrandFrame() {
    const { draft } = useWizardDraft();
    const a = draft.appearance;
    const dark = a.mode === 'dark';
    const radius = radiusClass(a.radius);
    const shadow = shadowCss(a.shadow, dark);
    const btnRadius = buttonRadius(a.buttonStyle, a.radius);
    const surface = dark ? '#0c0b12' : '#f7f7fb';
    const elevated = dark ? '#15131c' : '#ffffff';
    const text = dark ? '#f8fafc' : '#0f172a';
    const muted = dark ? 'rgba(248,250,252,0.5)' : 'rgba(15,23,42,0.5)';
    const border = dark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.08)';
    const storeName = draft.name || 'AURA';
    const slogan = draft.slogan.trim();
    const liveKey = useLiveTick(draft.name, draft.slogan, draft.logoPreviewUrl, a.primaryColor);
    const frameShadow = shadow || (dark
        ? '0 28px 56px -24px rgba(0,0,0,0.92), 0 0 40px -20px rgba(124,58,237,0.28)'
        : '0 24px 48px -22px rgba(15,23,42,0.28)');

    const ctaStyle =
        a.buttonStyle === 'gradient'
            ? {
                  background: `linear-gradient(135deg, ${a.primaryColor}, ${a.secondaryColor})`,
                  color: '#fff',
                  borderRadius: btnRadius,
              }
            : {
                  background: a.primaryColor,
                  color: '#fff',
                  borderRadius: btnRadius,
              };

    return (
        <div
            className="overflow-hidden border"
            style={{
                background: surface,
                color: text,
                borderColor: border,
                borderRadius: radius,
                boxShadow: frameShadow,
                fontFamily: a.font === 'Inter' ? 'Inter, sans-serif' : 'inherit',
            }}
        >
            <div
                className="flex items-center gap-1.5 border-b px-3 py-2.5"
                style={{ borderColor: border, background: dark ? '#14111c' : '#eef0f6' }}
            >
                <span className="h-2 w-2 rounded-full bg-rose-400/80" />
                <span className="h-2 w-2 rounded-full bg-amber-300/80" />
                <span className="h-2 w-2 rounded-full bg-emerald-400/80" />
                <span
                    className="ms-2 flex h-6 flex-1 items-center gap-1.5 px-2 text-[9px] leading-6 opacity-70"
                    style={{ background: dark ? 'rgba(0,0,0,0.28)' : 'rgba(15,23,42,0.06)', borderRadius: radius }}
                    dir="ltr"
                >
                    <BrandMark size={14} />
                    <span className="truncate">
                        {storeName.toLowerCase().replace(/\s+/g, '')}.aura.shop
                    </span>
                </span>
            </div>

            <div
                className="flex items-center gap-2.5 border-b px-3.5 py-3.5"
                style={{
                    borderColor: border,
                    background: dark
                        ? 'linear-gradient(180deg, rgba(255,255,255,0.04), transparent)'
                        : 'linear-gradient(180deg, rgba(255,255,255,0.95), transparent)',
                    backdropFilter: 'blur(8px)',
                }}
            >
                <span key={`logo-${liveKey}`} className="aura-wizard-live-chip flex min-w-0 items-center gap-2.5">
                    <BrandMark size={36} />
                    <p className="truncate text-[12px] font-bold tracking-tight" style={{ color: a.primaryColor }}>
                        {storeName}
                    </p>
                </span>
                <div className="ms-auto hidden items-center gap-3 text-[9px] font-medium sm:flex" style={{ color: muted }}>
                    {NAV.map((item) => (
                        <span key={item}>{item}</span>
                    ))}
                </div>
                <span
                    className="relative flex h-8 w-8 items-center justify-center border"
                    style={{ borderColor: border, borderRadius: radius, background: elevated }}
                >
                    <svg className="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </span>
                <span
                    className="relative flex h-8 w-8 items-center justify-center border"
                    style={{ borderColor: border, borderRadius: radius, background: elevated }}
                >
                    <svg className="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0" />
                    </svg>
                </span>
                <span
                    className="relative flex h-8 w-8 items-center justify-center border"
                    style={{ borderColor: border, borderRadius: radius, background: elevated }}
                >
                    <svg className="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272" />
                    </svg>
                    <span
                        className="absolute -end-1 -top-1 flex h-3.5 min-w-3.5 items-center justify-center rounded-full px-0.5 text-[8px] font-bold text-white"
                        style={{ background: a.primaryColor }}
                    >
                        ۲
                    </span>
                </span>
            </div>

            <div className="space-y-3.5 p-4">
                <div
                    className="relative grid min-h-[10.75rem] overflow-hidden border aura-wizard-preview-hero"
                    style={{
                        borderColor: border,
                        borderRadius: radius,
                        background: elevated,
                        boxShadow: dark
                            ? '0 20px 40px -24px rgba(0,0,0,0.88), inset 0 1px 0 rgba(255,255,255,0.05)'
                            : '0 18px 36px -22px rgba(15,23,42,0.24)',
                    }}
                >
                    <div className="absolute inset-0">
                        <img src={IMG.hero} alt="" className="h-full w-full object-cover opacity-68" />
                        <div
                            className="absolute inset-0"
                            style={{
                                background: `linear-gradient(90deg, ${dark ? 'rgba(8,7,12,0.94)' : 'rgba(255,255,255,0.9)'} 40%, transparent 84%)`,
                            }}
                        />
                    </div>
                    <div className="relative z-10 flex max-w-[62%] flex-col justify-center gap-2.5 p-4.5">
                        <span key={`hero-logo-${liveKey}`} className="aura-wizard-live-chip mb-0.5">
                            <BrandMark size={30} />
                        </span>
                        {slogan ? (
                            <h3
                                key={`slogan-${liveKey}`}
                                className="aura-wizard-live-chip text-[16px] font-bold leading-7 tracking-tight"
                            >
                                {slogan}
                            </h3>
                        ) : null}
                        <button type="button" className="mt-1 inline-flex w-fit px-3.5 py-1.5 text-[10px] font-bold shadow-lg shadow-black/25" style={ctaStyle}>
                            مشاهده کالکشن
                        </button>
                    </div>
                </div>

                <div className="grid grid-cols-4 gap-1.5">
                    {FEATURES.map((f) => (
                        <div
                            key={f.label}
                            className="flex flex-col items-center gap-1 border px-1.5 py-2 text-center"
                            style={{ borderColor: border, background: elevated, borderRadius: radius, color: muted }}
                        >
                            <svg className="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.8">
                                <path strokeLinecap="round" strokeLinejoin="round" d={f.d} />
                            </svg>
                            <span className="text-[8px]">{f.label}</span>
                        </div>
                    ))}
                </div>

                <div>
                    <p className="mb-2 text-[11px] font-semibold">محصولات ویژه</p>
                    <div className="grid grid-cols-4 gap-2">
                        {PRODUCTS.map((p) => (
                            <article
                                key={p.name}
                                className="aura-wizard-product overflow-hidden border"
                                style={{ borderColor: border, background: elevated, borderRadius: radius }}
                            >
                                <div className="relative aspect-square overflow-hidden">
                                    <img src={p.image} alt="" className="h-full w-full object-cover" />
                                    <span className="absolute end-1 top-1 flex h-4 w-4 items-center justify-center rounded-full bg-black/35 text-white">
                                        <svg className="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                                        </svg>
                                    </span>
                                </div>
                                <div className="px-1.5 py-1.5">
                                    <p className="truncate text-[8px] font-semibold">{p.name}</p>
                                    <p className="mt-0.5 text-[8px] font-bold" style={{ color: a.primaryColor }} dir="ltr">
                                        {p.price}
                                    </p>
                                </div>
                            </article>
                        ))}
                    </div>
                </div>

                <div
                    className="flex items-center justify-between border-t px-1 pt-2.5"
                    style={{ borderColor: border }}
                >
                    <span key={`footer-${liveKey}`} className="aura-wizard-live-chip flex items-center gap-1.5 text-[8px]" style={{ color: muted }}>
                        <BrandMark size={16} />
                        {storeName}
                    </span>
                    <span className="text-[8px]" style={{ color: muted }}>
                        © Aura Store
                    </span>
                </div>
            </div>
        </div>
    );
}

function PhoneBrandFrame() {
    const { draft } = useWizardDraft();
    const a = draft.appearance;
    const dark = a.mode === 'dark';
    const radius = radiusClass(a.radius);
    const surface = dark ? '#0c0b12' : '#f7f7fb';
    const elevated = dark ? '#15131c' : '#ffffff';
    const text = dark ? '#f8fafc' : '#0f172a';
    const muted = dark ? 'rgba(248,250,252,0.5)' : 'rgba(15,23,42,0.5)';
    const border = dark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.08)';
    const storeName = draft.name || 'AURA';
    const slogan = draft.slogan.trim();
    const liveKey = useLiveTick(draft.name, draft.slogan, draft.logoPreviewUrl, a.primaryColor);
    const btnRadius = buttonRadius(a.buttonStyle, a.radius);
    const ctaStyle =
        a.buttonStyle === 'gradient'
            ? {
                  background: `linear-gradient(135deg, ${a.primaryColor}, ${a.secondaryColor})`,
                  color: '#fff',
                  borderRadius: btnRadius,
              }
            : {
                  background: a.primaryColor,
                  color: '#fff',
                  borderRadius: btnRadius,
              };

    return (
        <div className="aura-wizard-phone-shell">
            <div
                className="aura-wizard-phone-bezel"
                style={{
                    background: surface,
                    color: text,
                    borderColor: 'rgba(255,255,255,0.16)',
                }}
            >
                <div className="aura-wizard-phone-screen" style={{ background: surface, color: text }}>
                <div className="mx-auto mt-1.5 h-1 w-11 rounded-full bg-white/15" />
                <div className="flex items-center justify-between px-2.5 py-2.5">
                    <svg className="h-3.5 w-3.5" style={{ color: muted }} fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.8">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <span key={`mlogo-${liveKey}`} className="aura-wizard-live-chip flex items-center gap-1.5">
                        <BrandMark size={22} />
                        <span className="max-w-[4.5rem] truncate text-[9px] font-bold" style={{ color: a.primaryColor }}>
                            {storeName}
                        </span>
                    </span>
                    <span
                        className="relative flex h-5 w-5 items-center justify-center"
                        style={{ color: muted }}
                    >
                        <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.8">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272" />
                        </svg>
                        <span
                            className="absolute -end-0.5 -top-0.5 flex h-2.5 min-w-2.5 items-center justify-center rounded-full text-[6px] font-bold text-white"
                            style={{ background: a.primaryColor }}
                        >
                            ۲
                        </span>
                    </span>
                </div>

                <div className="space-y-2 px-2 pb-2">
                    <div
                        className="relative overflow-hidden border"
                        style={{ borderColor: border, borderRadius: radius, minHeight: '6.5rem' }}
                    >
                        <img src={IMG.hero} alt="" className="absolute inset-0 h-full w-full object-cover opacity-58" />
                        <div className="absolute inset-0 bg-gradient-to-t from-black/85 via-black/35 to-transparent" />
                        <div className="relative z-10 flex h-full min-h-[6.5rem] flex-col justify-end gap-1 p-2">
                            <span key={`mhero-logo-${liveKey}`} className="aura-wizard-live-chip">
                                <BrandMark size={18} />
                            </span>
                            {slogan ? (
                                <p key={`mslogan-${liveKey}`} className="aura-wizard-live-chip text-[10px] font-bold text-white">
                                    {slogan}
                                </p>
                            ) : null}
                            <button type="button" className="mt-0.5 w-fit px-2 py-0.5 text-[7px] font-bold shadow-md shadow-black/30" style={ctaStyle}>
                                مشاهده کالکشن
                            </button>
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-1.5">
                        {PRODUCTS.slice(0, 2).map((p) => (
                            <div
                                key={p.name}
                                className="aura-wizard-preview-card-inner overflow-hidden border"
                                style={{ borderColor: border, background: elevated, borderRadius: radius }}
                            >
                                <img src={p.image} alt="" className="aspect-square w-full object-cover" />
                                <p className="truncate px-1 py-0.5 text-[7px]">{p.name}</p>
                            </div>
                        ))}
                    </div>
                </div>

                <div
                    className="grid grid-cols-5 border-t px-1 py-1.5"
                    style={{ borderColor: border, background: dark ? 'rgba(0,0,0,0.25)' : 'rgba(15,23,42,0.03)' }}
                >
                    {['خانه', 'فروشگاه', 'سبد', 'سفارش', 'من'].map((item, i) => (
                        <span
                            key={item}
                            className="text-center text-[6px]"
                            style={{ color: i === 0 ? a.primaryColor : muted }}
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

export function BrandPreviewBundle({ mode }: { mode: 'desktop' | 'mobile' }) {
    const { draft } = useWizardDraft();
    const liveKey = useLiveTick(
        draft.name,
        draft.slogan,
        draft.logoPreviewUrl,
        draft.appearance.primaryColor,
        draft.appearance.secondaryColor,
        draft.appearance.mode,
        draft.selectedTemplate,
    );

    return (
        <div key={liveKey} className="aura-wizard-crossfade aura-wizard-preview-dual">
            {mode === 'desktop' ? (
                <>
                    <div className="min-w-0 flex-1">
                        <DesktopBrandFrame />
                    </div>
                    <div className="hidden shrink-0 xl:block">
                        <PhoneBrandFrame />
                    </div>
                </>
            ) : (
                <PhoneBrandFrame />
            )}
        </div>
    );
}
