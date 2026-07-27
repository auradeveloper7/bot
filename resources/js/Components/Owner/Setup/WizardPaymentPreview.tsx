import { useWizardDraft } from '@/Components/Owner/Setup/WizardDraftContext';
import { useI18n } from '@/i18n';
import { useEffect, useState, type ReactNode } from 'react';

export type PaymentDemoState =
    | 'awaiting_payment'
    | 'receipt_uploaded'
    | 'awaiting_review'
    | 'payment_approved'
    | 'payment_rejected';

const ORDER_ITEMS = [
    { name: 'هودی مینیمال مشکی', qty: 1, price: '۲٬۴۵۰٬۰۰۰' },
    { name: 'عینک آفتابی کلاسیک', qty: 1, price: '۱٬۲۸۰٬۰۰۰' },
    { name: 'ارسال سریع تهران', qty: 1, price: '۹۵٬۰۰۰' },
];

const DEMO_STATES: Array<{
    id: PaymentDemoState;
    label: string;
}> = [
    { id: 'awaiting_payment', label: 'در انتظار پرداخت' },
    { id: 'receipt_uploaded', label: 'فیش بارگذاری شد' },
    { id: 'awaiting_review', label: 'در انتظار بررسی' },
    { id: 'payment_approved', label: 'پرداخت تأیید شد' },
    { id: 'payment_rejected', label: 'فیش رد شد' },
];

function useLiveTick(...deps: Array<string | number>) {
    const [tick, setTick] = useState(0);
    useEffect(() => {
        setTick((n) => n + 1);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, deps);
    return tick;
}

function digitsOnly(value: string): string {
    return value.replace(/\D/g, '');
}

function formatCardNumber(value: string): string {
    const digits = digitsOnly(value).slice(0, 16);
    if (!digits) {
        return '6037 •••• •••• 4242';
    }
    const chunks = digits.match(/.{1,4}/g) ?? [digits];
    return chunks.join(' ');
}

function cardLast4(value: string): string {
    const digits = digitsOnly(value);
    if (digits.length < 4) {
        return '4242';
    }
    return digits.slice(-4);
}

function stateMeta(state: PaymentDemoState) {
    switch (state) {
        case 'awaiting_payment':
            return {
                chip: 'در انتظار پرداخت',
                chipClass: 'bg-white/[0.06] text-white/70 ring-white/10',
                statusTitle: 'در انتظار پرداخت',
                statusBody: 'مشتری هنوز رسید را ارسال نکرده است.',
                statusClass: 'border-white/10 bg-white/[0.03] text-white/70',
                receiptUploaded: false,
                showSuccess: false,
                rejectionReason: null,
            };
        case 'receipt_uploaded':
            return {
                chip: 'فیش بارگذاری شد',
                chipClass: 'bg-sky-400/15 text-sky-100 ring-sky-300/25',
                statusTitle: 'فیش بارگذاری شد',
                statusBody: 'تصویر رسید آماده ارسال و ثبت برای بررسی است.',
                statusClass: 'border-sky-400/20 bg-sky-500/10 text-sky-100',
                receiptUploaded: true,
                showSuccess: false,
                rejectionReason: null,
            };
        case 'awaiting_review':
            return {
                chip: 'در انتظار بررسی',
                chipClass: 'bg-amber-400/15 text-amber-200 ring-amber-300/25',
                statusTitle: 'رسید دریافت شد · در صف بررسی',
                statusBody: 'فروشنده باید پرداخت را تأیید کند.',
                statusClass: 'border-amber-400/20 bg-amber-500/10 text-amber-100',
                receiptUploaded: true,
                showSuccess: false,
                rejectionReason: null,
            };
        case 'payment_approved':
            return {
                chip: 'پرداخت تأیید شد',
                chipClass: 'bg-emerald-500/15 text-emerald-300 ring-emerald-400/25',
                statusTitle: 'پرداخت تأیید شد',
                statusBody: 'رسید تأیید شد و سفارش در حال آماده‌سازی است.',
                statusClass: 'border-emerald-400/25 bg-emerald-500/10 text-emerald-100',
                receiptUploaded: true,
                showSuccess: true,
                rejectionReason: null,
            };
        case 'payment_rejected':
            return {
                chip: 'فیش رد شد',
                chipClass: 'bg-rose-500/15 text-rose-200 ring-rose-400/25',
                statusTitle: 'فیش رد شد',
                statusBody: 'فروشنده اطلاعات پرداخت را ناهماهنگ تشخیص داده و آپلود مجدد لازم است.',
                statusClass: 'border-rose-400/25 bg-rose-500/10 text-rose-100',
                receiptUploaded: true,
                showSuccess: false,
                rejectionReason: 'مبلغ واریزی یا شماره مرجع با سفارش تطبیق ندارد.',
            };
    }
}

function CopyChip({ label }: { label: string }) {
    return (
        <span className="inline-flex items-center gap-1 rounded-lg border border-white/10 bg-white/[0.04] px-2 py-1 text-[9px] text-white/55">
            <svg className="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
            </svg>
            {label}
        </span>
    );
}

function PaymentRecipientLogo() {
    const { draft } = useWizardDraft();
    const initial = (draft.cardHolder.trim()[0] || draft.name.trim()[0] || 'A').toUpperCase();

    if (draft.logoPreviewUrl) {
        return (
            <img
                src={draft.logoPreviewUrl}
                alt=""
                className="h-full w-full object-cover"
            />
        );
    }

    return (
        <span className="flex h-full w-full items-center justify-center bg-gradient-to-br from-violet-500 to-violet-800 text-sm font-black text-white">
            {initial}
        </span>
    );
}

function LivePanel({ liveKey, children }: { liveKey: number; children: ReactNode }) {
    return (
        <div key={liveKey} className="aura-wizard-crossfade">
            {children}
        </div>
    );
}

function PaymentStateSwitcher({
    state,
    onChange,
}: {
    state: PaymentDemoState;
    onChange: (next: PaymentDemoState) => void;
}) {
    return (
        <div
            className="mb-3 flex flex-wrap items-center gap-1.5"
            role="group"
            aria-label="وضعیت پیش‌نمایش پرداخت"
        >
            <span className="me-1 text-[10px] font-medium text-white/35">نمایش وضعیت:</span>
            {DEMO_STATES.map((item) => {
                const active = item.id === state;
                return (
                    <button
                        key={item.id}
                        type="button"
                        onClick={() => onChange(item.id)}
                        className={`rounded-full px-2.5 py-1 text-[10px] font-semibold motion-safe:transition motion-safe:duration-200 ${
                            active
                                ? 'bg-violet-500 text-white shadow-[0_8px_18px_-12px_rgba(124,58,237,0.8)]'
                                : 'border border-white/10 bg-white/[0.03] text-white/45 hover:border-white/16 hover:text-white/75'
                        }`}
                        aria-pressed={active}
                    >
                        {item.label}
                    </button>
                );
            })}
        </div>
    );
}

export function DesktopPaymentPreview({ demoState }: { demoState: PaymentDemoState }) {
    const { draft } = useWizardDraft();
    const { formatCurrency } = useI18n();
    const liveKey = useLiveTick(
        draft.cardNumber,
        draft.cardHolder,
        draft.paymentInstructions,
        draft.name,
        demoState,
    );
    const meta = stateMeta(demoState);
    const cardDisplay = formatCardNumber(draft.cardNumber);
    const holder = draft.cardHolder.trim() || 'نام دارنده کارت';
    const instructions =
        draft.paymentInstructions.trim() ||
        'لطفاً مبلغ سفارش را کارت‌به‌کارت واریز کنید و تصویر رسید را بارگذاری نمایید.';
    const totalPrice = formatCurrency(3825000, 'IRR');

    return (
        <div className="aura-wizard-preview-card flex min-h-[28rem] flex-col">
            <div className="flex shrink-0 items-center gap-1.5 border-b border-white/[0.06] bg-[#14111c] px-3 py-2">
                <span className="h-2 w-2 rounded-full bg-rose-400/80" />
                <span className="h-2 w-2 rounded-full bg-amber-300/80" />
                <span className="h-2 w-2 rounded-full bg-emerald-400/80" />
                <span className="ms-2 h-5 flex-1 rounded-md bg-black/30 px-2 text-[9px] leading-5 text-white/30" dir="ltr">
                    checkout / card-to-card
                </span>
                <span className="rounded-full bg-violet-500/15 px-2 py-0.5 text-[8px] font-semibold text-violet-200 ring-1 ring-violet-400/25">
                    Checkout
                </span>
            </div>

            <LivePanel liveKey={liveKey}>
                <div className="flex flex-1 flex-col gap-2.5 p-3 sm:p-3.5">
                    <div className="rounded-2xl border border-white/[0.07] bg-white/[0.025] p-3">
                        <div className="flex items-center justify-between gap-2 border-b border-white/[0.06] pb-2.5">
                            <div className="flex min-w-0 items-center gap-2.5">
                                <div className="h-10 w-10 overflow-hidden rounded-2xl border border-violet-400/20 shadow-[0_0_20px_-10px_rgba(124,58,237,0.65)]">
                                    <PaymentRecipientLogo />
                                </div>
                                <div className="min-w-0">
                                    <p className="truncate text-[12px] font-bold text-white">{draft.name || 'Aura Store'}</p>
                                    <p className="truncate text-[9px] text-white/40">Checkout · پرداخت کارت‌به‌کارت</p>
                                </div>
                            </div>
                            <span className="rounded-full border border-violet-400/20 bg-violet-500/10 px-2 py-0.5 text-[8px] font-semibold text-violet-200">
                                Checkout
                            </span>
                        </div>

                        <div className="mt-2.5 grid grid-cols-[1.15fr_0.85fr] gap-2.5">
                            <div className="space-y-2.5">
                                <div>
                                    <div className="mb-2 flex items-center justify-between">
                                        <p className="text-[12px] font-bold text-white">فهرست محصولات</p>
                                        <span className="text-[9px] text-white/35">۲ محصول + ارسال</span>
                                    </div>
                                    <ul className="space-y-1.5">
                                        {ORDER_ITEMS.map((item) => (
                                            <li
                                                key={item.name}
                                                className="flex items-center justify-between gap-2 rounded-xl bg-black/20 px-2.5 py-1.5"
                                            >
                                                <div className="min-w-0">
                                                    <p className="truncate text-[10px] font-semibold text-white/90">{item.name}</p>
                                                    <p className="text-[8px] text-white/35">تعداد: {item.qty}</p>
                                                </div>
                                                <p className="shrink-0 text-[10px] font-bold text-violet-300" dir="ltr">
                                                    {item.price}
                                                </p>
                                            </li>
                                        ))}
                                    </ul>
                                </div>

                                <div className="grid grid-cols-2 gap-2">
                                    <div className="rounded-xl border border-white/[0.06] bg-black/20 px-2.5 py-2">
                                        <p className="text-[8px] text-white/35">ارسال</p>
                                        <p className="mt-1 text-[10px] font-semibold text-white">سریع تهران</p>
                                    </div>
                                    <div className="rounded-xl border border-white/[0.06] bg-black/20 px-2.5 py-2">
                                        <p className="text-[8px] text-white/35">مبلغ نهایی</p>
                                        <p className="mt-1 text-[11px] font-bold text-white">{totalPrice}</p>
                                    </div>
                                </div>
                            </div>

                            <div className="space-y-2.5">
                                <div className="rounded-xl border border-white/[0.06] bg-black/20 px-2.5 py-2">
                                    <p className="text-[9px] text-white/40">خلاصه سفارش</p>
                                    <p className="mt-1 text-[11px] font-semibold text-white">ثبت سفارش پس از تأیید پرداخت</p>
                                </div>
                                <div className="rounded-xl border border-white/[0.06] bg-black/20 px-2.5 py-2">
                                    <p className="text-[9px] text-white/40">وضعیت فعلی</p>
                                    <p className="mt-1 text-[10px] font-semibold text-violet-200">{meta.chip}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="relative overflow-hidden rounded-2xl border border-violet-400/20 bg-gradient-to-br from-violet-600/20 via-[#161222] to-[#101018] p-3.5">
                        <div className="pointer-events-none absolute -end-8 -top-10 h-28 w-28 rounded-full bg-violet-400/15 blur-2xl" />
                        <div className="relative">
                            <div className="mb-2.5 flex items-center justify-between gap-2">
                                <p className="text-[11px] font-bold text-white">پرداخت کارت‌به‌کارت</p>
                                <span className={`rounded-full px-2 py-0.5 text-[8px] font-semibold ring-1 ${meta.chipClass}`}>
                                    {meta.chip}
                                </span>
                            </div>
                            <p
                                className="aura-wizard-live-chip font-mono text-[16px] font-bold tracking-[0.16em] text-white"
                                dir="ltr"
                            >
                                {cardDisplay}
                            </p>
                            <div className="mt-2 flex items-center justify-between gap-2">
                                <p className="aura-wizard-live-chip text-[11px] font-semibold text-violet-100">
                                    {holder}
                                </p>
                                <CopyChip label="کپی" />
                            </div>
                            <p className="mt-2.5 rounded-xl border border-amber-400/20 bg-amber-500/10 px-2.5 py-1.5 text-[9px] font-semibold text-amber-100">
                                مبلغ دقیق سفارش را واریز کنید
                            </p>
                            <p className="aura-wizard-live-chip mt-2 rounded-xl border border-white/10 bg-black/25 px-2.5 py-2 text-[9px] leading-4 text-white/55">
                                {instructions}
                            </p>
                        </div>
                    </div>

                    <div className="rounded-2xl border border-dashed border-white/15 bg-white/[0.02] px-3 py-3">
                        <div className="grid grid-cols-[0.95fr_1.05fr] gap-3">
                            <div className="rounded-xl border border-white/[0.06] bg-black/20 p-3 text-center">
                                <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-500/15 text-violet-300 ring-1 ring-violet-400/25">
                                    <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                                    </svg>
                                </div>
                                <p className="mt-2 text-[11px] font-semibold text-white">بارگذاری رسید</p>
                                <p className="mt-1 text-[9px] text-white/35">Drag & Drop</p>
                                <p className="mt-1 text-[8px] text-white/25">یا</p>
                                <button type="button" className="aura-wizard-ghost mt-2 !min-h-9 w-full !rounded-xl !px-3 !text-[10px]">
                                    انتخاب فایل
                                </button>
                            </div>

                            <div className="space-y-2">
                                <div className="flex items-center justify-between gap-3 rounded-xl border border-white/[0.06] bg-black/20 px-2.5 py-2">
                                    <div className="min-w-0">
                                        <p className="text-[10px] font-semibold text-white">Receipt Area</p>
                                        <p className="mt-0.5 text-[8px] text-white/35">JPG / PNG · حداکثر ۵ مگابایت</p>
                                    </div>
                                    {meta.receiptUploaded ? (
                                        <span className="inline-flex items-center gap-1 rounded-lg bg-emerald-500/10 px-2 py-1 text-[9px] font-medium text-emerald-300 ring-1 ring-emerald-400/20">
                                            <svg className="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
                                            </svg>
                                            receipt.jpg
                                        </span>
                                    ) : (
                                        <span className="rounded-lg border border-white/10 px-2 py-1 text-[9px] text-white/40">
                                            هنوز آپلود نشده
                                        </span>
                                    )}
                                </div>

                                <div className={`rounded-xl border px-3 py-2.5 ${meta.statusClass}`}>
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="text-[9px] opacity-70">وضعیت پرداخت</p>
                                            <p className="mt-0.5 text-[12px] font-bold">{meta.statusTitle}</p>
                                            <p className="mt-0.5 text-[9px] leading-4 opacity-70">{meta.statusBody}</p>
                                        </div>
                                        <span className="shrink-0 text-[9px] opacity-50" dir="ltr">
                                            ****{cardLast4(draft.cardNumber)}
                                        </span>
                                    </div>
                                    {meta.rejectionReason ? (
                                        <div className="mt-2 rounded-lg border border-rose-400/20 bg-black/15 px-2.5 py-2">
                                            <p className="text-[8px] text-rose-100/70">دلیل رد</p>
                                            <p className="mt-0.5 text-[9px] text-rose-100">{meta.rejectionReason}</p>
                                            <button type="button" className="aura-wizard-ghost mt-2 !min-h-8 !rounded-xl !px-3 !text-[9px]">
                                                آپلود فیش جدید
                                            </button>
                                        </div>
                                    ) : null}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="grid grid-cols-4 gap-2">
                        {[
                            { title: 'نمایش مبلغ', body: 'نمایش حساب و مبلغ' },
                            { title: 'واریز و آپلود', body: 'ارسال فیش پرداخت' },
                            { title: 'بررسی فروشنده', body: 'تأیید یا رد فیش' },
                            { title: 'فعال‌شدن سفارش', body: 'ثبت نهایی سفارش' },
                        ].map((item, index) => (
                            <div
                                key={item.title}
                                className="rounded-xl border border-white/[0.06] bg-white/[0.025] px-2.5 py-2 text-center shadow-[0_10px_24px_-18px_rgba(124,58,237,0.5)]"
                            >
                                <p className="text-[10px] font-semibold text-white">{index + 1}. {item.title}</p>
                                <p className="mt-1 text-[8px] leading-4 text-white/40">{item.body}</p>
                            </div>
                        ))}
                    </div>

                    <div className="rounded-2xl border border-emerald-400/20 bg-emerald-500/10 px-3.5 py-3">
                        <div className="flex items-center gap-2">
                            <span className="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-500 text-white">
                                <svg className="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.5} d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <div>
                                <p className="text-[11px] font-bold text-emerald-300">پس از تأیید پرداخت، سفارش مشتری فعال خواهد شد.</p>
                                <p className="mt-0.5 text-[9px] text-emerald-100/70">وضعیت سفارش بلافاصله در پنل فروشگاه و Mini App به‌روزرسانی می‌شود.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </LivePanel>
        </div>
    );
}

export function PhonePaymentPreview({ demoState }: { demoState: PaymentDemoState }) {
    const { draft } = useWizardDraft();
    const { formatCurrency } = useI18n();
    const liveKey = useLiveTick(
        draft.cardNumber,
        draft.cardHolder,
        draft.paymentInstructions,
        draft.name,
        demoState,
    );
    const meta = stateMeta(demoState);
    const cardDisplay = formatCardNumber(draft.cardNumber);
    const holder = draft.cardHolder.trim() || 'نام دارنده کارت';
    const instructions =
        draft.paymentInstructions.trim() ||
        'مبلغ را واریز کنید و رسید را ارسال کنید.';
    const totalPrice = formatCurrency(3825000, 'IRR');

    return (
        <div className="aura-wizard-phone-shell">
            <div className="aura-wizard-phone-bezel bg-[#1c1824]">
                <div className="aura-wizard-phone-screen bg-[#14101c]">
                    <div className="mx-auto mt-2 h-1.5 w-14 rounded-full bg-white/20" />

                    <div className="border-b border-white/[0.06] px-3 py-2.5">
                        <div className="flex items-center gap-2">
                            <div className="h-8 w-8 overflow-hidden rounded-xl border border-violet-400/20">
                                <PaymentRecipientLogo />
                            </div>
                            <div className="min-w-0">
                                <p className="text-[11px] font-bold text-white">پرداخت سفارش</p>
                                <p className="mt-0.5 text-[9px] text-white/40">{draft.name || 'Aura Store'} · Mini App</p>
                            </div>
                        </div>
                    </div>

                    <LivePanel liveKey={liveKey}>
                        <div className="space-y-2 px-2.5 py-2.5">
                            <div className="rounded-xl border border-white/[0.06] bg-white/[0.03] px-2.5 py-2">
                                <div className="mb-1.5 flex items-center justify-between">
                                    <span className="text-[9px] text-white/45">Order Summary</span>
                                    <span className="text-[11px] font-bold text-white" dir="ltr">
                                        {totalPrice}
                                    </span>
                                </div>
                                {ORDER_ITEMS.map((item) => (
                                    <div key={item.name} className="mt-1 flex items-center justify-between gap-2 text-[8px] text-white/55">
                                        <span className="truncate">{item.name}</span>
                                        <span dir="ltr">{item.price}</span>
                                    </div>
                                ))}
                            </div>

                            <div className="rounded-xl border border-violet-400/25 bg-violet-500/10 p-2.5">
                                <div className="mb-1.5 flex items-center justify-between gap-1">
                                    <p className="text-[9px] font-semibold text-violet-200">کارت‌به‌کارت</p>
                                    <span className={`rounded-full px-1.5 py-0.5 text-[7px] font-semibold ring-1 ${meta.chipClass}`}>
                                        {meta.chip}
                                    </span>
                                </div>
                                <p
                                    className="aura-wizard-live-chip font-mono text-[11px] font-bold tracking-wider text-white"
                                    dir="ltr"
                                >
                                    {cardDisplay}
                                </p>
                                <p className="aura-wizard-live-chip mt-1 text-[9px] text-violet-100/85">
                                    {holder}
                                </p>
                                <p className="aura-wizard-live-chip mt-1.5 line-clamp-2 text-[8px] leading-3.5 text-white/50">
                                    {instructions}
                                </p>
                                <p className="mt-1.5 rounded-lg border border-amber-400/20 bg-amber-500/10 px-2 py-1 text-[7px] font-semibold text-amber-100">
                                    مبلغ دقیق سفارش را واریز کنید
                                </p>
                                <div className="mt-2 flex items-center justify-between">
                                    <span className="text-[8px] text-white/35">Copy</span>
                                    <CopyChip label="کپی" />
                                </div>
                            </div>

                            <div className="rounded-xl border border-dashed border-white/15 bg-black/20 px-2.5 py-2 text-center">
                                <p className="text-[9px] font-semibold text-white/85">Upload Receipt Area</p>
                                <p className="mt-1 text-[8px] text-white/35">Drag & Drop</p>
                                <p className="mt-1 text-[7px] text-white/25">یا</p>
                                <button type="button" className="mt-2 w-full rounded-lg border border-white/10 bg-white/[0.04] px-2 py-1 text-[8px] font-semibold text-white/70">
                                    انتخاب فایل
                                </button>
                                <p className="mt-1 text-[8px] text-white/40">
                                    {meta.receiptUploaded ? <span className="text-emerald-300">رسید دریافت شد</span> : 'در انتظار آپلود رسید'}
                                </p>
                            </div>

                            <div className={`rounded-xl border px-2.5 py-2 ${meta.statusClass}`}>
                                <p className="text-[9px] font-semibold">{meta.statusTitle}</p>
                                <p className="mt-0.5 text-[8px] leading-3.5 opacity-70">{meta.statusBody}</p>
                                {meta.rejectionReason ? (
                                    <div className="mt-1.5 rounded-lg border border-rose-400/20 bg-black/15 px-2 py-1.5">
                                        <p className="text-[7px] text-rose-100/70">دلیل رد</p>
                                        <p className="mt-0.5 text-[8px] text-rose-100">{meta.rejectionReason}</p>
                                    </div>
                                ) : null}
                            </div>

                            <div className="grid grid-cols-4 gap-1">
                                {['مبلغ', 'واریز', 'بررسی', 'فعال'].map((item, index) => (
                                    <div key={item} className="rounded-lg border border-white/[0.06] bg-white/[0.03] px-1.5 py-1.5 text-center">
                                        <p className="text-[7px] font-semibold text-white">{index + 1}. {item}</p>
                                    </div>
                                ))}
                            </div>

                            <div className="rounded-xl border border-emerald-400/25 bg-emerald-500/10 px-2.5 py-2">
                                <p className="text-[9px] font-bold text-emerald-300">سفارش پس از تأیید فعال می‌شود</p>
                                <p className="mt-0.5 text-[8px] text-emerald-100/65">وضعیت سفارش برای مشتری به‌روزرسانی خواهد شد.</p>
                            </div>
                        </div>
                    </LivePanel>

                    <div className="grid grid-cols-4 border-t border-white/[0.06] bg-black/25 px-1 py-2">
                        {['خانه', 'سبد', 'پرداخت', 'سفارش'].map((item, i) => (
                            <span
                                key={item}
                                className={`text-center text-[8px] ${i === 2 ? 'font-semibold text-violet-300' : 'text-white/35'}`}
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

export function PaymentPreviewBundle({ mode }: { mode: 'desktop' | 'mobile' }) {
    const [demoState, setDemoState] = useState<PaymentDemoState>('awaiting_review');

    return (
        <div className="relative flex h-full min-h-0 w-full flex-col">
            <PaymentStateSwitcher state={demoState} onChange={setDemoState} />
            {mode === 'desktop' ? (
                <div className="aura-wizard-preview-dual flex-1">
                    <div className="min-w-0 flex-1">
                        <DesktopPaymentPreview demoState={demoState} />
                    </div>
                    <div className="hidden shrink-0 xl:block">
                        <PhonePaymentPreview demoState={demoState} />
                    </div>
                </div>
            ) : (
                <div className="aura-wizard-preview-viewport">
                    <PhonePaymentPreview demoState={demoState} />
                </div>
            )}
        </div>
    );
}
