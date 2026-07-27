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
    sneaker: '/images/login/sneaker.jpg',
};

const PRODUCTS = [
    { name: 'کیف چرمی لوکس', price: '۳٬۱۵۰٬۰۰۰', image: IMG.bag },
    { name: 'ساعت استیل', price: '۴٬۹۰۰٬۰۰۰', image: IMG.watch },
    { name: 'عینک کلاسیک', price: '۱٬۲۸۰٬۰۰۰', image: IMG.glasses },
    { name: 'کفش اسپرت', price: '۲٬۷۵۰٬۰۰۰', image: IMG.sneaker },
];

const FEATURES = ['ارسال سریع', 'ضمانت اصالت', 'پشتیبانی ۲۴/۷', 'پرداخت امن'];

function useLiveTick(...deps: Array<string | number>) {
    const [tick, setTick] = useState(0);
    useEffect(() => {
        setTick((n) => n + 1);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, deps);
    return tick;
}

function DesktopAppearanceFrame() {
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
    const storeName = draft.name || 'Aura Store';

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
                boxShadow: shadow,
                fontFamily: a.font === 'Inter' ? 'Inter, sans-serif' : 'inherit',
            }}
        >
            <div
                className="flex items-center gap-1.5 border-b px-3 py-2"
                style={{ borderColor: border, background: dark ? '#14111c' : '#eef0f6' }}
            >
                <span className="h-2 w-2 rounded-full bg-rose-400/80" />
                <span className="h-2 w-2 rounded-full bg-amber-300/80" />
                <span className="h-2 w-2 rounded-full bg-emerald-400/80" />
                <span
                    className="ms-2 h-5 flex-1 px-2 text-[9px] leading-5 opacity-45"
                    style={{ background: dark ? 'rgba(0,0,0,0.28)' : 'rgba(15,23,42,0.06)', borderRadius: radius }}
                    dir="ltr"
                >
                    appearance.aura.shop
                </span>
            </div>

            <div className="flex items-center gap-2 border-b px-3 py-2.5" style={{ borderColor: border }}>
                <span
                    className="flex h-7 w-7 items-center justify-center text-[10px] font-bold text-white"
                    style={{ background: a.primaryColor, borderRadius: radius }}
                >
                    A
                </span>
                <p className="text-[11px] font-bold" style={{ color: a.primaryColor }}>
                    {storeName}
                </p>
                <div className="ms-auto flex items-center gap-2 text-[9px]" style={{ color: muted }}>
                    <span>خانه</span>
                    <span>فروشگاه</span>
                    <span>درباره</span>
                </div>
                <span
                    className="relative flex h-7 w-7 items-center justify-center border"
                    style={{ borderColor: border, borderRadius: radius }}
                >
                    <svg className="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272" />
                    </svg>
                    <span
                        className="absolute -end-1 -top-1 flex h-3.5 min-w-3.5 items-center justify-center rounded-full px-0.5 text-[8px] font-bold text-white"
                        style={{ background: a.secondaryColor }}
                    >
                        ۱
                    </span>
                </span>
            </div>

            <div className="space-y-3 p-3">
                <div
                    className="relative grid min-h-[10.75rem] overflow-hidden border aura-wizard-preview-hero"
                    style={{ borderColor: border, borderRadius: radius, background: elevated }}
                >
                    <div className="absolute inset-0">
                        <img src={IMG.hero} alt="" className="h-full w-full object-cover opacity-55" />
                        <div
                            className="absolute inset-0"
                            style={{
                                background: `linear-gradient(90deg, ${dark ? 'rgba(8,7,12,0.92)' : 'rgba(255,255,255,0.88)'} 35%, transparent 80%)`,
                            }}
                        />
                    </div>
                    <div className="relative z-10 flex max-w-[58%] flex-col justify-center gap-2 p-4">
                        <h3 className="text-[16px] font-bold leading-7 tracking-tight">زیبایی در جزئیات</h3>
                        <p className="text-[10px] leading-4" style={{ color: muted }}>
                            ظاهر فروشگاه با رنگ برند شما هماهنگ شده است
                        </p>
                        <button type="button" className="mt-1 inline-flex w-fit px-3 py-1.5 text-[10px] font-bold" style={ctaStyle}>
                            مشاهده محصولات
                        </button>
                    </div>
                </div>

                <div className="grid grid-cols-4 gap-1.5">
                    {FEATURES.map((f) => (
                        <div
                            key={f}
                            className="border px-2 py-1.5 text-center text-[8px]"
                            style={{ borderColor: border, background: elevated, borderRadius: radius, color: muted }}
                        >
                            {f}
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
                                style={{ borderColor: border, background: elevated, borderRadius: radius, boxShadow: shadow }}
                            >
                                <div className="relative aspect-square overflow-hidden">
                                    <img src={p.image} alt="" className="h-full w-full object-cover" />
                                    <span
                                        className="absolute end-1.5 top-1.5 flex h-5 w-5 items-center justify-center text-[9px]"
                                        style={{
                                            background: dark ? 'rgba(0,0,0,0.45)' : 'rgba(255,255,255,0.85)',
                                            borderRadius: radius,
                                            color: a.secondaryColor,
                                        }}
                                    >
                                        ♥
                                    </span>
                                </div>
                                <div className="p-1.5">
                                    <p className="truncate text-[9px] font-semibold">{p.name}</p>
                                    <p className="mt-0.5 text-[9px] font-bold" style={{ color: a.primaryColor }} dir="ltr">
                                        {p.price}
                                    </p>
                                </div>
                            </article>
                        ))}
                    </div>
                </div>
            </div>
        </div>
    );
}

function PhoneAppearanceFrame() {
    const { draft } = useWizardDraft();
    const a = draft.appearance;
    const dark = a.mode === 'dark';
    const radius = radiusClass(a.radius);
    const btnRadius = buttonRadius(a.buttonStyle, a.radius);
    const surface = dark ? '#0c0b12' : '#f7f7fb';
    const elevated = dark ? '#15131c' : '#ffffff';
    const text = dark ? '#f8fafc' : '#0f172a';
    const muted = dark ? 'rgba(248,250,252,0.5)' : 'rgba(15,23,42,0.5)';
    const border = dark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.08)';
    const storeName = draft.name || 'Aura Store';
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
                style={{ borderColor: dark ? 'rgba(255,255,255,0.14)' : 'rgba(15,23,42,0.12)', background: dark ? '#1c1824' : '#dbe0e8' }}
            >
                <div className="aura-wizard-phone-screen" style={{ background: surface, color: text }}>
                    <div
                        className="mx-auto mt-1.5 h-1 w-12 rounded-full"
                        style={{ background: dark ? 'rgba(255,255,255,0.2)' : 'rgba(15,23,42,0.2)' }}
                    />
                    <div className="flex items-center gap-1.5 border-b px-2.5 py-2" style={{ borderColor: border }}>
                        <span
                            className="flex h-6 w-6 items-center justify-center text-[9px] font-bold text-white"
                            style={{ background: a.primaryColor, borderRadius: radius }}
                        >
                            A
                        </span>
                        <div className="min-w-0">
                            <p className="truncate text-[10px] font-bold">{storeName}</p>
                            <p className="truncate text-[8px]" style={{ color: muted }}>
                                {a.mode === 'dark' ? 'حالت تیره' : 'حالت روشن'}
                            </p>
                        </div>
                    </div>

                    <div className="space-y-1.5 px-2 py-2">
                        <div className="relative overflow-hidden aura-wizard-preview-card-inner" style={{ borderRadius: radius }}>
                            <img src={IMG.hero} alt="" className="aspect-[16/10] w-full object-cover" />
                            <div className="absolute inset-0 bg-gradient-to-t from-black/75 via-transparent to-transparent" />
                            <div className="absolute inset-x-0 bottom-0 p-1.5">
                                <p className="text-[9px] font-bold text-white">زیبایی در جزئیات</p>
                                <button type="button" className="mt-1 px-2 py-0.5 text-[7px] font-bold" style={ctaStyle}>
                                    مشاهده
                                </button>
                            </div>
                        </div>
                        <div className="grid grid-cols-2 gap-1.5">
                            {PRODUCTS.slice(0, 2).map((p) => (
                                <div
                                    key={p.name}
                                    className="overflow-hidden border"
                                    style={{ borderColor: border, background: elevated, borderRadius: radius }}
                                >
                                    <img src={p.image} alt="" className="h-12 w-full object-cover" />
                                    <p className="truncate px-1 py-0.5 text-[7px]">{p.name}</p>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div
                        className="grid grid-cols-4 border-t px-1 py-1.5"
                        style={{ borderColor: border, background: dark ? 'rgba(0,0,0,0.2)' : 'rgba(15,23,42,0.03)' }}
                    >
                        {['خانه', 'فروشگاه', 'سبد', 'من'].map((item, i) => (
                            <span
                                key={item}
                                className="text-center text-[7px]"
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

export function AppearancePreviewBundle({ mode }: { mode: 'desktop' | 'mobile' }) {
    const { draft } = useWizardDraft();
    const a = draft.appearance;
    const liveKey = useLiveTick(
        a.primaryColor,
        a.secondaryColor,
        a.mode,
        a.font,
        a.radius,
        a.shadow,
        a.buttonStyle,
        draft.name,
    );

    return (
        <div key={liveKey} className="aura-wizard-crossfade aura-wizard-preview-dual">
            {mode === 'desktop' ? (
                <>
                    <div className="min-w-0 flex-1">
                        <DesktopAppearanceFrame />
                    </div>
                    <div className="hidden shrink-0 xl:block">
                        <PhoneAppearanceFrame />
                    </div>
                </>
            ) : (
                <PhoneAppearanceFrame />
            )}
        </div>
    );
}
