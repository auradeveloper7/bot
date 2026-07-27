import { useWizardDraft } from '@/Components/Owner/Setup/WizardDraftContext';
import {
    getWizardTemplate,
    type WizardTemplateTheme,
} from '@/Components/Owner/Setup/wizardTemplates';
import { useEffect, useState } from 'react';

const IMG = {
    sneaker: '/images/login/sneaker.jpg',
    hoodie: '/images/login/hoodie.jpg',
    watch: '/images/login/watch.jpg',
    glasses: '/images/login/glasses.jpg',
    bag: '/images/login/bag.jpg',
};

const PRODUCTS = [
    { name: 'عینک کلاسیک', price: '۱٬۲۸۰٬۰۰۰', image: IMG.glasses },
    { name: 'هودی مینیمال', price: '۲٬۴۵۰٬۰۰۰', image: IMG.hoodie },
    { name: 'ساعت استیل', price: '۴٬۹۰۰٬۰۰۰', image: IMG.watch },
    { name: 'کیف چرمی', price: '۳٬۱۵۰٬۰۰۰', image: IMG.bag },
];

function useLiveTick(...deps: Array<string | number>) {
    const [tick, setTick] = useState(0);
    useEffect(() => {
        setTick((n) => n + 1);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, deps);
    return tick;
}

function DesktopTemplateFrame({ theme, storeName }: { theme: WizardTemplateTheme; storeName: string }) {
    const isLight = theme.id === 'minimal';

    return (
        <div
            className="aura-wizard-preview-card overflow-hidden rounded-2xl border"
            style={{
                borderColor: isLight ? 'rgba(15,23,42,0.08)' : 'rgba(255,255,255,0.08)',
                background: theme.surface,
                color: theme.text,
            }}
        >
            <div
                className="flex items-center gap-1.5 border-b px-3 py-2"
                style={{
                    borderColor: isLight ? 'rgba(15,23,42,0.08)' : 'rgba(255,255,255,0.06)',
                    background: isLight ? '#eef0f3' : '#14111c',
                }}
            >
                <span className="h-2 w-2 rounded-full bg-rose-400/80" />
                <span className="h-2 w-2 rounded-full bg-amber-300/80" />
                <span className="h-2 w-2 rounded-full bg-emerald-400/80" />
                <span
                    className="ms-2 h-5 flex-1 rounded-md px-2 text-[9px] leading-5 opacity-50"
                    style={{ background: isLight ? 'rgba(15,23,42,0.06)' : 'rgba(0,0,0,0.3)' }}
                    dir="ltr"
                >
                    {theme.id}.aura.shop
                </span>
            </div>

            <div
                className="flex items-center gap-2 border-b px-3 py-2.5"
                style={{ borderColor: isLight ? 'rgba(15,23,42,0.08)' : 'rgba(255,255,255,0.06)' }}
            >
                <span
                    className="flex h-7 w-7 items-center justify-center rounded-full text-[10px] font-bold"
                    style={{ background: theme.accentSoft, color: theme.accent }}
                >
                    {(storeName[0] || 'A').toUpperCase()}
                </span>
                <div className="min-w-0 flex-1">
                    <p className="truncate text-[11px] font-bold">{storeName}</p>
                    <p className="truncate text-[9px]" style={{ color: theme.muted }}>
                        {theme.nameFa} · {theme.name}
                    </p>
                </div>
                <span
                    className="rounded-full px-2 py-0.5 text-[8px] font-semibold"
                    style={{ background: theme.accentSoft, color: theme.accent }}
                >
                    قالب فعال
                </span>
            </div>

            <div className="space-y-3 p-3">
                <div
                    className="relative overflow-hidden rounded-xl aura-wizard-preview-hero"
                    style={{ background: theme.surfaceElevated }}
                >
                    <div className="grid h-full min-h-[10.75rem] grid-cols-[0.95fr_1.05fr]">
                        <div className="relative z-10 flex flex-col justify-center gap-2 p-4">
                            <span
                                className="inline-flex w-fit rounded-full px-2 py-0.5 text-[8px] font-bold"
                                style={{ background: theme.accent, color: isLight ? '#fff' : '#111' }}
                            >
                                NEW
                            </span>
                            <h3 className="text-[15px] font-bold leading-6 tracking-tight">{theme.heroTitle}</h3>
                            <p className="text-[10px] leading-4" style={{ color: theme.muted }}>
                                {theme.heroSubtitle}
                            </p>
                            <button
                                type="button"
                                className="mt-1 inline-flex w-fit items-center rounded-lg px-3 py-1.5 text-[10px] font-bold"
                                style={{
                                    background: theme.accent,
                                    color: theme.id === 'luxury' || theme.id === 'restaurant' ? '#1a1208' : '#fff',
                                }}
                            >
                                {theme.ctaLabel}
                            </button>
                        </div>
                        <div className="relative flex items-center justify-center overflow-hidden">
                            <div
                                className="absolute inset-[10%] rounded-full blur-md"
                                style={{ background: theme.accentSoft }}
                            />
                            <img
                                src={IMG.sneaker}
                                alt=""
                                className="relative z-10 h-[92%] w-auto max-w-[94%] object-contain drop-shadow-[0_18px_32px_rgba(0,0,0,0.45)]"
                            />
                        </div>
                    </div>
                </div>

                <div>
                    <p className="mb-2 text-[11px] font-semibold">محصولات ویژه</p>
                    <div className="grid grid-cols-4 gap-2">
                        {PRODUCTS.map((product) => (
                            <article
                                key={product.name}
                                className="aura-wizard-product overflow-hidden"
                                style={{
                                    borderColor: isLight ? 'rgba(15,23,42,0.08)' : 'rgba(255,255,255,0.07)',
                                    background: theme.surfaceElevated,
                                }}
                            >
                                <div className="aspect-square overflow-hidden">
                                    <img src={product.image} alt="" className="h-full w-full object-cover" />
                                </div>
                                <div className="p-1.5">
                                    <p className="truncate text-[9px] font-semibold">{product.name}</p>
                                    <p className="mt-0.5 text-[9px] font-bold" style={{ color: theme.priceTone }} dir="ltr">
                                        {product.price}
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

function PhoneTemplateFrame({ theme, storeName }: { theme: WizardTemplateTheme; storeName: string }) {
    const isLight = theme.id === 'minimal';

    return (
        <div className="aura-wizard-phone-shell">
            <div
                className="aura-wizard-phone-bezel"
                style={{
                    background: isLight ? '#dbe0e8' : '#1c1824',
                }}
            >
                <div
                    className="aura-wizard-phone-screen"
                    style={{ background: theme.surface, color: theme.text }}
                >
                    <div
                        className="mx-auto mt-1.5 h-1 w-12 rounded-full"
                        style={{ background: isLight ? 'rgba(15,23,42,0.2)' : 'rgba(255,255,255,0.2)' }}
                    />
                    <div
                        className="flex items-center gap-1.5 border-b px-2.5 py-2"
                        style={{ borderColor: isLight ? 'rgba(15,23,42,0.08)' : 'rgba(255,255,255,0.06)' }}
                    >
                        <span
                            className="flex h-6 w-6 items-center justify-center rounded-full text-[9px] font-bold"
                            style={{ background: theme.accentSoft, color: theme.accent }}
                        >
                            {(storeName[0] || 'A').toUpperCase()}
                        </span>
                        <div className="min-w-0">
                            <p className="truncate text-[10px] font-bold">{storeName}</p>
                            <p className="truncate text-[8px]" style={{ color: theme.muted }}>
                                {theme.name}
                            </p>
                        </div>
                    </div>

                    <div className="space-y-1.5 px-2 py-2">
                        <div className="relative overflow-hidden rounded-xl aura-wizard-preview-card-inner">
                            <img src={IMG.bag} alt="" className="aspect-[16/10] w-full object-cover" />
                            <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent" />
                            <div className="absolute inset-x-0 bottom-0 p-1.5">
                                <p className="text-[9px] font-bold text-white">{theme.heroTitle}</p>
                                <button
                                    type="button"
                                    className="mt-1 rounded-md px-2 py-0.5 text-[7px] font-bold"
                                    style={{ background: theme.accent, color: isLight ? '#fff' : '#1a1208' }}
                                >
                                    {theme.ctaLabel}
                                </button>
                            </div>
                        </div>
                        <div className="grid grid-cols-2 gap-1.5">
                            {PRODUCTS.slice(0, 2).map((p) => (
                                <div
                                    key={p.name}
                                    className="aura-wizard-preview-card-inner overflow-hidden"
                                    style={{
                                        background: theme.surfaceElevated,
                                    }}
                                >
                                    <img src={p.image} alt="" className="aspect-square w-full object-cover" />
                                    <p className="truncate px-1 py-0.5 text-[7px]">{p.name}</p>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div
                        className="grid grid-cols-4 border-t px-1 py-1.5"
                        style={{
                            borderColor: isLight ? 'rgba(15,23,42,0.08)' : 'rgba(255,255,255,0.06)',
                            background: isLight ? 'rgba(15,23,42,0.03)' : 'rgba(0,0,0,0.2)',
                        }}
                    >
                        {['خانه', 'فروشگاه', 'سبد', 'من'].map((item, i) => (
                            <span
                                key={item}
                                className="text-center text-[7px]"
                                style={{ color: i === 0 ? theme.accent : theme.muted }}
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

export function TemplatePreviewBundle({ mode }: { mode: 'desktop' | 'mobile' }) {
    const { draft } = useWizardDraft();
    const theme = getWizardTemplate(draft.selectedTemplate);
    const liveKey = useLiveTick(draft.selectedTemplate, draft.name);
    const storeName = draft.name || 'Aura Store';

    return (
        <div key={liveKey} className="aura-wizard-crossfade aura-wizard-preview-dual">
            {mode === 'desktop' ? (
                <>
                    <div className="min-w-0 flex-1">
                        <DesktopTemplateFrame theme={theme} storeName={storeName} />
                    </div>
                    <div className="hidden shrink-0 xl:block">
                        <PhoneTemplateFrame theme={theme} storeName={storeName} />
                    </div>
                </>
            ) : (
                <PhoneTemplateFrame theme={theme} storeName={storeName} />
            )}
        </div>
    );
}
