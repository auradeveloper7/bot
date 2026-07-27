import InputError from '@/Components/InputError';
import { useWizardDraft } from '@/Components/Owner/Setup/WizardDraftContext';
import type { WizardStep } from '@/Components/Owner/Setup/types';
import {
    WIZARD_TEMPLATES,
    type WizardTemplateId,
} from '@/Components/Owner/Setup/wizardTemplates';
import { useI18n } from '@/i18n';
import { Link, useForm } from '@inertiajs/react';
import {
    FormEventHandler,
    ReactNode,
    useEffect,
    useRef,
    useState,
    type DragEvent,
} from 'react';

/** Matches OwnerSettingsUpdateRequest / StoreLogoStorage (2 MB). */
const LOGO_MAX_BYTES = 2 * 1024 * 1024;
const LOGO_ALLOWED = new Set(['image/jpeg', 'image/png', 'image/webp']);
const BRAND_NAME_MAX = 40;

const fieldClass = 'aura-wizard-input';
const selectClass = 'aura-wizard-select';

const CATEGORIES = ['پوشاک و مد', 'الکترونیک', 'زیبایی و سلامت', 'خانه و زندگی', 'ورزش'];
const COUNTRIES = ['ایران', 'امارات', 'ترکیه'];
const CURRENCIES = ['تومان (IRR)', 'ریال (IRR)', 'دلار (USD)'];

function accountInitials(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return 'A';
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }
    return `${parts[0][0] ?? ''}${parts[1][0] ?? ''}`.toUpperCase();
}

function formatAccountCreatedLabel(): string {
    try {
        return new Intl.DateTimeFormat('fa-IR', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(new Date());
    } catch {
        return 'امروز';
    }
}

function RegisterAccountPanel({
    summary,
    actionHref,
    step,
}: {
    summary: Record<string, unknown>;
    actionHref?: string | null;
    step: string;
}) {
    const { t } = useI18n();
    const name = String(summary.name ?? 'کاربر Aura');
    const email = String(summary.email ?? '—');
    const mobile = summary.mobile ? String(summary.mobile) : null;
    const initial = accountInitials(name);
    const createdLabel = formatAccountCreatedLabel();

    return (
        <div className="aura-wizard-account-card aura-wizard-form-stack">
            <div className="relative overflow-hidden rounded-[1.35rem] border border-violet-400/20 bg-gradient-to-b from-violet-500/[0.08] to-white/[0.02] p-4 shadow-[0_22px_48px_-28px_rgba(0,0,0,0.95),0_0_36px_-16px_rgba(124,58,237,0.45)]">
                <div className="pointer-events-none absolute -end-8 -top-8 h-28 w-28 rounded-full bg-violet-500/20 blur-2xl" />
                <div className="relative flex flex-col items-center text-center">
                    <span className="flex h-[5.5rem] w-[5.5rem] items-center justify-center rounded-[1.35rem] bg-gradient-to-br from-violet-500 via-violet-600 to-violet-800 text-2xl font-black text-white shadow-[0_18px_40px_-16px_rgba(124,58,237,0.85)] ring-2 ring-violet-300/30">
                        {initial}
                    </span>
                    <h3 className="mt-3 text-[15px] font-bold text-white">{name}</h3>
                    <p className="mt-1 text-[11px] text-white/50" dir="ltr">
                        {email}
                    </p>
                    {mobile ? (
                        <p className="mt-1 text-[10px] text-white/40" dir="ltr">
                            {mobile}
                        </p>
                    ) : null}
                    <div className="mt-3 flex flex-wrap items-center justify-center gap-1.5">
                        <span className="inline-flex items-center gap-1 rounded-full border border-emerald-400/30 bg-emerald-500/10 px-2.5 py-1 text-[10px] font-semibold text-emerald-200">
                            <span className="aura-wizard-live-dot h-1.5 w-1.5 rounded-full bg-emerald-400" />
                            حساب فعال
                        </span>
                        <span className="inline-flex items-center rounded-full border border-violet-400/30 bg-violet-500/15 px-2.5 py-1 text-[10px] font-semibold text-violet-200">
                            Store Owner
                        </span>
                    </div>
                </div>
            </div>

            <div className="rounded-2xl border border-white/[0.08] bg-white/[0.025] p-3.5">
                <div className="flex items-center justify-between gap-2 border-b border-white/[0.06] pb-2.5">
                    <p className="text-[11px] font-semibold text-white/80">جزئیات حساب</p>
                    <span className="text-[9px] text-white/35">۱۰۰٪ تکمیل</span>
                </div>
                <dl className="mt-2.5 space-y-2 text-[11px]">
                    <div className="flex items-center justify-between gap-2">
                        <dt className="text-white/40">نام کامل</dt>
                        <dd className="truncate font-medium text-white">{name}</dd>
                    </div>
                    <div className="flex items-center justify-between gap-2">
                        <dt className="text-white/40">ایمیل</dt>
                        <dd className="truncate font-medium text-white" dir="ltr">
                            {email}
                        </dd>
                    </div>
                    <div className="flex items-center justify-between gap-2">
                        <dt className="text-white/40">زمان ایجاد</dt>
                        <dd className="font-medium text-white">{createdLabel}</dd>
                    </div>
                </dl>
            </div>

            {actionHref ? (
                <Link href={actionHref} className="aura-wizard-cta w-full">
                    مشاهده پروفایل
                    <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0" />
                    </svg>
                </Link>
            ) : (
                <span className="aura-wizard-cta pointer-events-none w-full opacity-50">مشاهده پروفایل</span>
            )}

            <p className="text-center text-[10px] leading-5 text-white/35">
                {t(`owner.setup.wizard.steps.${step}.description`)}
            </p>
        </div>
    );
}

function Field({
    label,
    hint,
    error,
    children,
}: {
    label: string;
    hint?: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="aura-wizard-form-field">
            <label className="mb-1 block text-[11px] font-semibold leading-4 text-white/75">{label}</label>
            {children}
            {hint ? <p className="mt-1 text-[10px] leading-4 text-white/28">{hint}</p> : null}
            <InputError message={error} className="mt-1" />
        </div>
    );
}

function ExternalAction({
    href,
    label,
    hint,
}: {
    href: string;
    label: string;
    hint: string;
}) {
    return (
        <div className="rounded-2xl border border-dashed border-violet-400/25 bg-violet-500/10 p-4">
            <p className="text-sm leading-6 text-white/55">{hint}</p>
            <Link href={href} className="aura-wizard-cta mt-3">
                {label}
            </Link>
        </div>
    );
}

export default function WizardStepForm({
    step,
    stepMeta,
    hasStore,
    formId,
}: {
    step: string;
    stepMeta: WizardStep;
    hasStore: boolean;
    formId?: string;
}) {
    const { t, errorMessage } = useI18n();
    const summary = stepMeta.summary;

    if (step === 'register') {
        return (
            <RegisterAccountPanel
                step={step}
                summary={summary}
                actionHref={stepMeta.action_href}
            />
        );
    }

    if (step === 'store') {
        return (
            <StoreCreateForm
                formId={formId}
                complete={stepMeta.complete}
                initialName={typeof summary.name === 'string' ? summary.name : ''}
                initialDescription=""
            />
        );
    }

    if (step === 'template') {
        return <TemplateSelectForm />;
    }

    if (step === 'customize' && hasStore) {
        return (
            <CustomizeForm
                formId={formId}
                phone={typeof summary.support_phone === 'string' ? summary.support_phone : ''}
                email={typeof summary.support_email === 'string' ? summary.support_email : ''}
                initialName={typeof summary.name === 'string' ? summary.name : ''}
            />
        );
    }

    if (step === 'payment' && hasStore) {
        return <PaymentForm formId={formId} />;
    }

    if (step === 'telegram' && hasStore) {
        return <TelegramForm formId={formId} />;
    }

    if (step === 'category' && hasStore) {
        return <CategoryForm formId={formId} />;
    }

    if (step === 'finish' && hasStore) {
        return (
            <FinishForm
                formId={formId}
                storeStatus={typeof summary.store_status === 'string' ? summary.store_status : null}
            />
        );
    }

    if (stepMeta.action_href) {
        return (
            <ExternalAction
                href={stepMeta.action_href}
                label={t('owner.setup.wizard.completeStep')}
                hint={t('owner.setup.wizard.form.externalHint', {
                    action: t(`owner.setup.wizard.steps.${step}.cta`),
                })}
            />
        );
    }

    return (
        <p className="text-sm text-white/45">{t('owner.setup.wizard.form.unavailable')}</p>
    );
}

function TemplateSelectForm() {
    const { draft, setDraft } = useWizardDraft();
    const selected = draft.selectedTemplate;

    const thumbFor = (id: WizardTemplateId) => {
        switch (id) {
            case 'luxury':
                return '/images/login/bag.jpg';
            case 'minimal':
                return '/images/login/glasses.jpg';
            case 'market':
                return '/images/login/sneaker.jpg';
            case 'restaurant':
                return '/images/login/hoodie.jpg';
        }
    };

    return (
        <div className="aura-wizard-form-stack">
            <div
                className="space-y-2.5"
                role="radiogroup"
                aria-label="انتخاب قالب فروشگاه"
            >
                {WIZARD_TEMPLATES.map((template) => {
                    const active = selected === template.id;
                    return (
                        <button
                            key={template.id}
                            type="button"
                            role="radio"
                            aria-checked={active}
                            onClick={() => setDraft({ selectedTemplate: template.id })}
                            onKeyDown={(e) => {
                                if (e.key === 'Enter' || e.key === ' ') {
                                    e.preventDefault();
                                    setDraft({ selectedTemplate: template.id });
                                }
                            }}
                            className={`group flex w-full items-stretch gap-3 rounded-2xl border p-2.5 text-start motion-safe:transition motion-safe:duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-400 focus-visible:ring-offset-2 focus-visible:ring-offset-[#100e16] ${
                                active
                                    ? 'border-violet-500 bg-violet-500/[0.08] shadow-[0_0_0_1px_rgba(124,58,237,0.35),0_0_28px_-8px_rgba(124,58,237,0.65)]'
                                    : 'border-white/[0.08] bg-white/[0.02] hover:border-white/16 hover:bg-white/[0.035]'
                            }`}
                        >
                            <span className="relative h-[4.25rem] w-[4.75rem] shrink-0 overflow-hidden rounded-xl border border-white/10">
                                <img
                                    src={thumbFor(template.id)}
                                    alt=""
                                    className="h-full w-full object-cover motion-safe:transition motion-safe:duration-300 group-hover:scale-[1.04]"
                                />
                                <span
                                    className="absolute inset-0 opacity-40"
                                    style={{ background: `linear-gradient(135deg, ${template.accentSoft}, transparent)` }}
                                />
                            </span>

                            <span className="min-w-0 flex-1 py-0.5">
                                <span className="flex items-start justify-between gap-2">
                                    <span>
                                        <span className="block text-[13px] font-bold text-white">
                                            {template.name}
                                        </span>
                                        <span className="mt-1 block text-[10px] leading-4 text-white/40">
                                            {template.description}
                                        </span>
                                    </span>
                                    <span
                                        className={`mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border motion-safe:transition ${
                                            active
                                                ? 'border-violet-400 bg-violet-500'
                                                : 'border-white/25 bg-transparent'
                                        }`}
                                        aria-hidden
                                    >
                                        {active ? (
                                            <span className="h-1.5 w-1.5 rounded-full bg-white" />
                                        ) : null}
                                    </span>
                                </span>
                                <span className="mt-2 flex flex-wrap gap-1">
                                    {template.chips.map((chip) => (
                                        <span
                                            key={chip}
                                            className="rounded-full border border-white/10 bg-black/20 px-1.5 py-0.5 text-[8px] font-medium text-white/45"
                                        >
                                            {chip}
                                        </span>
                                    ))}
                                </span>
                            </span>
                        </button>
                    );
                })}
            </div>

            <div className="rounded-2xl border border-white/[0.06] bg-white/[0.02] px-3 py-2.5">
                <p className="text-[11px] font-semibold text-white/80">همه قالب‌ها شامل:</p>
                <ul className="mt-2 grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                    {[
                        'ریسپانسیو',
                        'دسکتاپ + موبایل',
                        'آماده تلگرام',
                        'سریع',
                        'قابل سفارشی‌سازی',
                    ].map((item) => (
                        <li key={item} className="flex items-center gap-1.5 text-[10px] text-white/55">
                            <span className="flex h-4 w-4 items-center justify-center rounded-full bg-violet-500/15 text-violet-300 ring-1 ring-violet-400/25">
                                <svg className="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.5} d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            {item}
                        </li>
                    ))}
                </ul>
            </div>
        </div>
    );
}

function StoreCreateForm({
    formId,
    complete,
    initialName,
    initialDescription,
}: {
    formId?: string;
    complete: boolean;
    initialName: string;
    initialDescription: string;
}) {
    const { errorMessage } = useI18n();
    const { draft, setDraft } = useWizardDraft();
    const { data, setData, post, processing, errors } = useForm({
        name: initialName || draft.name,
        slug: '',
        description: initialDescription || draft.description,
        support_phone: '',
    });

    useEffect(() => {
        setDraft({
            name: data.name,
            description: data.description,
        });
    }, [data.name, data.description, setDraft]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (complete || processing) {
            return;
        }
        post(route('owner.onboarding.store'));
    };

    return (
        <form id={formId} onSubmit={submit} className="aura-wizard-form-stack" noValidate>
            <Field
                label="نام فروشگاه"
                hint="این نام در هدر فروشگاه و مینی‌اپ نمایش داده می‌شود."
                error={errorMessage(errors.name)}
            >
                <input
                    className={fieldClass}
                    value={data.name}
                    required
                    disabled={processing || complete}
                    placeholder="Aura Store"
                    onChange={(e) => setData('name', e.target.value)}
                />
            </Field>

            <Field
                label="توضیحات کوتاه"
                hint="یک جمله کوتاه درباره فروشگاه بنویسید."
                error={errorMessage(errors.description)}
            >
                <textarea
                    className={`${fieldClass} min-h-[4.5rem] resize-none`}
                    rows={2}
                    value={data.description}
                    disabled={processing || complete}
                    placeholder="فروشگاه محصولات با کیفیت و اورجینال"
                    onChange={(e) => setData('description', e.target.value)}
                />
            </Field>

            <Field label="دسته‌بندی اصلی" hint="دسته‌بندی اصلی به پیش‌نمایش فروشگاه کمک می‌کند.">
                <select
                    className={selectClass}
                    value={draft.category}
                    disabled={processing || complete}
                    onChange={(e) => setDraft({ category: e.target.value })}
                >
                    {CATEGORIES.map((item) => (
                        <option key={item} value={item}>
                            {item}
                        </option>
                    ))}
                </select>
            </Field>

            <div className="grid gap-3 sm:grid-cols-2">
                <Field label="کشور">
                    <select
                        className={selectClass}
                        value={draft.country}
                        disabled={processing || complete}
                        onChange={(e) => setDraft({ country: e.target.value })}
                    >
                        {COUNTRIES.map((item) => (
                            <option key={item} value={item}>
                                {item}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label="واحد پول">
                    <select
                        className={selectClass}
                        value={draft.currency}
                        disabled={processing || complete}
                        onChange={(e) => setDraft({ currency: e.target.value })}
                    >
                        {CURRENCIES.map((item) => (
                            <option key={item} value={item}>
                                {item}
                            </option>
                        ))}
                    </select>
                </Field>
            </div>

            {complete ? (
                <p className="rounded-2xl border border-emerald-400/20 bg-emerald-500/10 px-3 py-2.5 text-[12px] text-emerald-300">
                    اطلاعات فروشگاه ذخیره شده است. می‌توانید به مرحله بعد بروید.
                </p>
            ) : null}
        </form>
    );
}

function AuraBrandPlaceholder({
    sizeClass,
    textClass = 'text-lg',
}: {
    sizeClass: string;
    textClass?: string;
}) {
    return (
        <span
            className={`relative flex ${sizeClass} flex-col items-center justify-center overflow-hidden bg-[radial-gradient(circle_at_30%_20%,rgba(167,139,250,0.45),transparent_55%),linear-gradient(145deg,#4c1d95,#7c3aed_45%,#312e81)] text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.18)]`}
            aria-hidden
        >
            <span className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_70%_80%,rgba(255,255,255,0.12),transparent_40%)]" />
            <span className={`relative font-black leading-none tracking-tight ${textClass}`}>A</span>
            <span className="relative mt-0.5 text-[7px] font-bold tracking-[0.22em] text-violet-100/90">
                AURA
            </span>
        </span>
    );
}

function CustomizeForm({
    phone,
    email,
    formId,
    initialName,
}: {
    phone: string;
    email: string;
    formId?: string;
    initialName: string;
}) {
    const { t, errorMessage } = useI18n();
    const { draft, setDraft } = useWizardDraft();
    const logoInput = useRef<HTMLInputElement>(null);
    const [dragOver, setDragOver] = useState(false);
    const [mediaError, setMediaError] = useState<string | null>(null);
    const [uploadState, setUploadState] = useState<'idle' | 'ready' | 'success' | 'error'>('idle');
    const [toastSuccess, setToastSuccess] = useState<string | null>(null);

    const { data, setData, post, processing, progress, errors, recentlySuccessful } = useForm({
        name: initialName || draft.name,
        description: draft.slogan || draft.description,
        support_phone: phone,
        support_email: email,
        logo: null as File | null,
        remove_logo: false as boolean,
    });

    useEffect(() => {
        setDraft({
            name: data.name,
            slogan: data.description,
            description: data.description,
        });
    }, [data.name, data.description, setDraft]);

    useEffect(() => {
        if (recentlySuccessful) {
            setUploadState('success');
            setToastSuccess('لوگو با موفقیت آپلود شد');
        }
    }, [recentlySuccessful]);

    useEffect(() => {
        if (!toastSuccess) {
            return;
        }
        const timer = window.setTimeout(() => setToastSuccess(null), 3200);
        return () => window.clearTimeout(timer);
    }, [toastSuccess]);

    useEffect(() => {
        if (errors.logo) {
            setUploadState('error');
        }
    }, [errors.logo]);

    const acceptLogo = (file: File | null) => {
        if (!file) {
            return;
        }
        if (!LOGO_ALLOWED.has(file.type)) {
            setMediaError(t('common.imageTypeInvalid'));
            setUploadState('error');
            return;
        }
        if (file.size > LOGO_MAX_BYTES) {
            setMediaError(t('common.imageTooLarge'));
            setUploadState('error');
            return;
        }
        setMediaError(null);
        setUploadState('ready');
        if (draft.logoPreviewUrl?.startsWith('blob:')) {
            URL.revokeObjectURL(draft.logoPreviewUrl);
        }
        const url = URL.createObjectURL(file);
        setData('logo', file);
        setData('remove_logo', false);
        setDraft({ logoPreviewUrl: url });
    };

    const removeLogo = () => {
        if (draft.logoPreviewUrl?.startsWith('blob:')) {
            URL.revokeObjectURL(draft.logoPreviewUrl);
        }
        setData('logo', null);
        setData('remove_logo', true);
        setDraft({ logoPreviewUrl: null });
        setUploadState('idle');
        setMediaError(null);
        if (logoInput.current) {
            logoInput.current.value = '';
        }
    };

    const onDrop = (e: DragEvent) => {
        e.preventDefault();
        setDragOver(false);
        acceptLogo(e.dataTransfer.files?.[0] ?? null);
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (processing) {
            return;
        }
        post(route('owner.settings.update'), {
            forceFormData: true,
        });
    };

    const hasLogo = Boolean(draft.logoPreviewUrl) && !data.remove_logo;
    const brandLen = data.name.length;
    const logoError = mediaError || errorMessage(errors.logo) || null;
    const uploadPercent = progress?.percentage ?? (processing ? 12 : 0);
    const logoKey = draft.logoPreviewUrl ?? 'aura-empty';

    return (
        <form id={formId} onSubmit={submit} className="aura-wizard-form-stack" noValidate>
            {toastSuccess ? (
                <div role="status" aria-live="polite" className="aura-wizard-brand-toast">
                    <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-400/20 ring-1 ring-emerald-300/40">
                        <svg className="h-3.5 w-3.5 text-emerald-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.4} d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                    {toastSuccess}
                </div>
            ) : null}

            <div>
                <p className="mb-1.5 text-[11px] font-semibold text-white/75">لوگوی فروشگاه</p>
                <div className="flex items-stretch gap-3">
                    <div className="relative flex h-[9rem] w-[9rem] shrink-0 items-center justify-center overflow-hidden rounded-[1.35rem] border border-white/10 bg-white/[0.04] shadow-[0_18px_40px_-22px_rgba(0,0,0,0.95),0_0_28px_-12px_rgba(124,58,237,0.5)] backdrop-blur-sm">
                        {hasLogo ? (
                            <img
                                key={logoKey}
                                src={draft.logoPreviewUrl!}
                                alt={`لوگوی ${(data.name || 'فروشگاه').trim()}`}
                                className="aura-wizard-crossfade h-full w-full object-cover"
                            />
                        ) : (
                            <AuraBrandPlaceholder sizeClass="h-full w-full" textClass="text-3xl" />
                        )}
                        {hasLogo || data.logo ? (
                            <button
                                type="button"
                                onClick={removeLogo}
                                className="absolute end-1.5 top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-black/70 text-white ring-1 ring-white/25 motion-safe:transition hover:bg-rose-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-400 focus-visible:ring-offset-2 focus-visible:ring-offset-[#0c0b12]"
                                aria-label="حذف لوگو"
                            >
                                <svg className="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.5} d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        ) : null}
                    </div>

                    <div
                        role="button"
                        tabIndex={0}
                        aria-label="بارگذاری لوگو با کشیدن فایل یا انتخاب"
                        aria-busy={processing}
                        className={`aura-wizard-drop-zone flex min-w-0 flex-1 flex-col items-center justify-center rounded-[1.35rem] px-3 py-3 text-center outline-none focus-visible:ring-2 focus-visible:ring-violet-400/70 focus-visible:ring-offset-2 focus-visible:ring-offset-[#0c0b12] ${
                            dragOver
                                ? 'is-active'
                                : uploadState === 'error' || logoError
                                  ? 'border-rose-400/45 bg-rose-500/10'
                                  : uploadState === 'success' || uploadState === 'ready'
                                    ? 'border-emerald-400/40 bg-emerald-500/8'
                                    : 'border-white/12'
                        }`}
                        onDragOver={(e) => {
                            e.preventDefault();
                            setDragOver(true);
                        }}
                        onDragEnter={(e) => {
                            e.preventDefault();
                            setDragOver(true);
                        }}
                        onDragLeave={(e) => {
                            if (e.currentTarget.contains(e.relatedTarget as Node)) {
                                return;
                            }
                            setDragOver(false);
                        }}
                        onDrop={onDrop}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter' || e.key === ' ') {
                                e.preventDefault();
                                logoInput.current?.click();
                            }
                        }}
                        onClick={() => logoInput.current?.click()}
                    >
                        <svg
                            className={`h-6 w-6 motion-safe:transition ${dragOver ? 'scale-110 text-violet-200' : 'text-violet-300'}`}
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            aria-hidden
                        >
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M12 16.5V9.75m0 0l3 3m-3-3l-3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33 3 3 0 013.758 3.848A3.752 3.752 0 0118 19.5H6.75z" />
                        </svg>
                        <p className={`mt-1.5 text-[10px] leading-4 motion-safe:transition ${dragOver ? 'font-semibold text-violet-100' : 'text-white/55'}`}>
                            {dragOver ? 'فایل را اینجا رها کنید' : 'لوگو را اینجا بکشید و رها کنید یا'}
                        </p>
                        <button
                            type="button"
                            onClick={(e) => {
                                e.stopPropagation();
                                logoInput.current?.click();
                            }}
                            className="mt-1.5 inline-flex items-center rounded-xl bg-violet-500 px-3 py-1.5 text-[10px] font-bold text-white shadow-lg shadow-violet-500/30 motion-safe:transition hover:bg-violet-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-300 focus-visible:ring-offset-2 focus-visible:ring-offset-[#0c0b12]"
                        >
                            انتخاب فایل
                        </button>
                        <input
                            ref={logoInput}
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            className="hidden"
                            onChange={(e) => acceptLogo(e.target.files?.[0] ?? null)}
                        />
                        <p className="mt-1.5 text-[9px] text-white/30">
                            حداکثر ۲ مگابایت · PNG, JPG, WebP
                        </p>

                        {processing ? (
                            <div className="mt-2 w-full max-w-[11rem]" role="progressbar" aria-valuemin={0} aria-valuemax={100} aria-valuenow={Math.round(uploadPercent)} aria-label="پیشرفت بارگذاری لوگو">
                                <div className="mb-1 flex items-center justify-between text-[9px] font-medium text-violet-200">
                                    <span>در حال بارگذاری…</span>
                                    <span dir="ltr">{Math.round(uploadPercent)}%</span>
                                </div>
                                <div className="h-1.5 overflow-hidden rounded-full bg-white/10">
                                    <div
                                        className="h-full rounded-full bg-gradient-to-l from-violet-400 to-fuchsia-400 motion-safe:transition-[width] motion-safe:duration-200"
                                        style={{ width: `${Math.max(8, Math.min(100, uploadPercent))}%` }}
                                    />
                                </div>
                            </div>
                        ) : null}

                        {uploadState === 'success' && !processing ? (
                            <p className="mt-1.5 text-[9px] font-medium text-emerald-300">لوگو آماده است</p>
                        ) : null}

                        {logoError ? (
                            <p className="mt-2 max-w-[14rem] rounded-xl border border-rose-400/25 bg-rose-500/10 px-2.5 py-1.5 text-[10px] leading-4 text-rose-200" role="alert">
                                {logoError}
                            </p>
                        ) : null}
                    </div>
                </div>
                <div className="mt-2 flex items-start gap-2 rounded-xl border border-sky-400/15 bg-sky-500/5 px-2.5 py-2">
                    <svg className="mt-0.5 h-3.5 w-3.5 shrink-0 text-sky-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                    </svg>
                    <p className="text-[10px] leading-4 text-white/45">
                        لوگو مربع و با حداقل اندازه ۵۱۲×۵۱۲ پیکسل باشد.
                    </p>
                </div>
            </div>

            <Field label="نام برند" error={errorMessage(errors.name)}>
                <div className="relative">
                    <input
                        className={`${fieldClass} pe-14`}
                        value={data.name}
                        maxLength={BRAND_NAME_MAX}
                        required
                        disabled={processing}
                        placeholder="AURA"
                        aria-describedby="wizard-brand-name-count"
                        onChange={(e) => setData('name', e.target.value.slice(0, BRAND_NAME_MAX))}
                    />
                    <span id="wizard-brand-name-count" className="pointer-events-none absolute end-3 top-1/2 -translate-y-1/2 text-[10px] tabular-nums text-white/30" dir="ltr">
                        {brandLen}/{BRAND_NAME_MAX}
                    </span>
                </div>
            </Field>

            <Field
                label="شعار برند"
                hint="اختیاری — در بنر فروشگاه نمایش داده می‌شود"
                error={errorMessage(errors.description)}
            >
                <input
                    className={fieldClass}
                    value={data.description}
                    disabled={processing}
                    placeholder="زیبایی در جزئیات"
                    onChange={(e) => setData('description', e.target.value)}
                />
            </Field>

            <div>
                <p className="mb-1 text-[11px] font-semibold text-white/75">آیکون اپ / فاویکون</p>
                <p className="mb-2 text-[10px] leading-4 text-white/35">
                    این آیکون در تب مرورگر و صفحه اصلی نمایش داده می‌شود.
                </p>
                <div className="flex flex-wrap items-end gap-3 rounded-2xl border border-white/[0.06] bg-white/[0.03] p-3 shadow-[inset_0_1px_0_rgba(255,255,255,0.04)] backdrop-blur-sm">
                    <div className="text-center">
                        <div key={`app-${logoKey}`} className="aura-wizard-crossfade mx-auto overflow-hidden rounded-2xl border border-white/10 shadow-lg shadow-violet-500/15">
                            {hasLogo ? (
                                <img src={draft.logoPreviewUrl!} alt="" className="h-14 w-14 object-cover" />
                            ) : (
                                <AuraBrandPlaceholder sizeClass="h-14 w-14" textClass="text-lg" />
                            )}
                        </div>
                        <p className="mt-1 text-[8px] text-white/30">۵۱۲×۵۱۲</p>
                    </div>
                    <svg className="mb-5 h-3.5 w-3.5 text-white/25" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                    <div className="text-center">
                        <div key={`ico-${logoKey}`} className="aura-wizard-crossfade mx-auto overflow-hidden rounded-md border border-white/10 shadow-md shadow-black/40">
                            {hasLogo ? (
                                <img src={draft.logoPreviewUrl!} alt="" className="h-8 w-8 object-cover" />
                            ) : (
                                <AuraBrandPlaceholder sizeClass="h-8 w-8" textClass="text-[10px]" />
                            )}
                        </div>
                        <p className="mt-1 text-[8px] text-white/30">۳۲×۳۲</p>
                    </div>
                    <div className="min-w-0 flex-1">
                        <div key={`tab-${logoKey}`} className="aura-wizard-crossfade inline-flex max-w-full items-center gap-1.5 rounded-t-lg border border-b-0 border-white/10 bg-[#1a1822] px-2 py-1.5 shadow-[0_8px_20px_-14px_rgba(0,0,0,0.9)]">
                            {hasLogo ? (
                                <img src={draft.logoPreviewUrl!} alt="" className="h-3.5 w-3.5 rounded-sm object-cover" />
                            ) : (
                                <span className="flex h-3.5 w-3.5 items-center justify-center rounded-sm bg-violet-600 text-[7px] font-black text-white">
                                    A
                                </span>
                            )}
                            <span key={`tab-name-${data.name}`} className="aura-wizard-crossfade truncate text-[9px] text-white/55" dir="ltr">
                                {(data.name || 'AURA').slice(0, 12)} | yourstore.aura.shop
                            </span>
                        </div>
                        <p className="mt-1 text-[8px] text-white/28">پیش‌نمایش تب مرورگر</p>
                    </div>
                    <div className="text-center">
                        <div key={`mini-${logoKey}`} className="aura-wizard-crossfade mx-auto overflow-hidden rounded-[1.1rem] border border-white/10 p-0.5 shadow-lg shadow-violet-500/20">
                            {hasLogo ? (
                                <img src={draft.logoPreviewUrl!} alt="" className="h-11 w-11 rounded-[0.95rem] object-cover" />
                            ) : (
                                <AuraBrandPlaceholder sizeClass="h-11 w-11 rounded-[0.95rem]" textClass="text-sm" />
                            )}
                        </div>
                        <p className="mt-1 text-[8px] text-white/30">Mini App</p>
                    </div>
                </div>
            </div>

            <div className="hidden" aria-hidden>
                <input value={data.support_phone} readOnly tabIndex={-1} />
                <input value={data.support_email} readOnly tabIndex={-1} />
            </div>
            <InputError
                message={errorMessage(errors.support_phone) || errorMessage(errors.support_email)}
            />
        </form>
    );
}

function PaymentForm({ formId }: { formId?: string }) {
    const { t, errorMessage } = useI18n();
    const { setDraft } = useWizardDraft();
    const { data, setData, post, processing, errors } = useForm({
        payment_card_to_card: true as boolean,
        payment_online_gateway: false as boolean,
        card_to_card_number: '',
        card_to_card_holder_name: '',
        card_to_card_instructions: '',
    });

    useEffect(() => {
        setDraft({
            cardNumber: data.card_to_card_number,
            cardHolder: data.card_to_card_holder_name,
            paymentInstructions: data.card_to_card_instructions,
        });
    }, [
        data.card_to_card_number,
        data.card_to_card_holder_name,
        data.card_to_card_instructions,
        setDraft,
    ]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (!processing) {
            post(route('owner.settings.update'));
        }
    };

    return (
        <form id={formId} onSubmit={submit} className="aura-wizard-form-stack" noValidate>
            <div className="rounded-2xl border border-white/[0.06] bg-white/[0.025] p-3.5 shadow-[0_18px_40px_-28px_rgba(0,0,0,0.9)]">
                <div className="mb-3">
                    <p className="text-[11px] font-semibold text-white">تنظیمات درگاه پرداخت</p>
                    <p className="mt-1 text-[10px] leading-4 text-white/40">
                        روش‌های پرداخت واقعی فروشگاه را بر اساس قابلیت‌های فعلی مدیریت کنید.
                    </p>
                </div>

                <div className="space-y-3">
                    <div className="rounded-2xl border border-white/[0.08] bg-white/[0.02] p-3 opacity-75">
                        <div className="flex items-start gap-3">
                            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-violet-500/12 text-violet-200 ring-1 ring-violet-400/20">
                                <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M2.25 8.25h19.5M3.75 6h16.5A1.5 1.5 0 0121.75 7.5v9A1.5 1.5 0 0120.25 18h-16.5a1.5 1.5 0 01-1.5-1.5v-9A1.5 1.5 0 013.75 6z" />
                                </svg>
                            </span>
                            <div className="min-w-0 flex-1">
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <p className="text-[11px] font-semibold text-white">درگاه پرداخت آنلاین</p>
                                        <p className="mt-1 text-[10px] leading-4 text-white/40">
                                            مشتری مستقیماً وارد درگاه می‌شود و نتیجه پرداخت به‌صورت خودکار ثبت می‌شود.
                                        </p>
                                    </div>
                                    <span className="rounded-full border border-amber-400/25 bg-amber-500/10 px-2 py-0.5 text-[8px] font-semibold text-amber-200">
                                        غیرفعال
                                    </span>
                                </div>
                                <div className="mt-3 grid grid-cols-2 gap-2 text-[10px]">
                                    <div className="rounded-xl border border-white/[0.06] bg-black/20 px-2.5 py-2">
                                        <p className="text-white/35">وضعیت</p>
                                        <p className="mt-1 font-semibold text-white">نیازمند تنظیم</p>
                                    </div>
                                    <div className="rounded-xl border border-white/[0.06] bg-black/20 px-2.5 py-2">
                                        <p className="text-white/35">Provider</p>
                                        <p className="mt-1 font-semibold text-white">در این نسخه متصل نیست</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="rounded-2xl border border-violet-400/18 bg-violet-500/[0.05] p-3 shadow-[0_0_28px_-18px_rgba(124,58,237,0.55)]">
                        <div className="flex items-start gap-3">
                            <label className="mt-0.5 inline-flex h-5 w-5 shrink-0 cursor-pointer items-center justify-center">
                                <input
                                    type="checkbox"
                                    className="h-4 w-4 rounded border-white/15 bg-transparent text-violet-500 focus:ring-violet-400"
                                    checked={data.payment_card_to_card}
                                    onChange={(e) => setData('payment_card_to_card', e.target.checked)}
                                />
                            </label>
                            <div className="min-w-0 flex-1">
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <p className="text-[11px] font-semibold text-white">کارت‌به‌کارت و آپلود فیش</p>
                                        <p className="mt-1 text-[10px] leading-4 text-white/40">
                                            اطلاعات حساب و مبلغ سفارش به مشتری نمایش داده می‌شود و فیش برای بررسی ارسال می‌شود.
                                        </p>
                                    </div>
                                    <span className={`rounded-full border px-2 py-0.5 text-[8px] font-semibold ${data.payment_card_to_card ? 'border-emerald-400/25 bg-emerald-500/10 text-emerald-200' : 'border-white/10 bg-white/[0.05] text-white/55'}`}>
                                        {data.payment_card_to_card ? 'فعال' : 'غیرفعال'}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {data.payment_card_to_card ? (
                <>
                    <Field label={t('owner.settings.fields.cardNumber')} error={errorMessage(errors.card_to_card_number)}>
                        <input
                            className={fieldClass}
                            dir="ltr"
                            inputMode="numeric"
                            value={data.card_to_card_number}
                            disabled={processing}
                            placeholder="6037 9918 1234 4242"
                            onChange={(e) => setData('card_to_card_number', e.target.value)}
                        />
                    </Field>
                    <Field label={t('owner.settings.fields.cardHolder')} error={errorMessage(errors.card_to_card_holder_name)}>
                        <input
                            className={fieldClass}
                            value={data.card_to_card_holder_name}
                            disabled={processing}
                            placeholder="علی رضایی"
                            onChange={(e) => setData('card_to_card_holder_name', e.target.value)}
                        />
                    </Field>
                    <Field
                        label={t('owner.settings.fields.cardInstructions')}
                        error={errorMessage(errors.card_to_card_instructions)}
                    >
                        <textarea
                            className={`${fieldClass} min-h-[4.5rem] resize-none`}
                            rows={2}
                            value={data.card_to_card_instructions}
                            disabled={processing}
                            placeholder="لطفاً مبلغ را کارت‌به‌کارت واریز کنید و رسید را بارگذاری نمایید."
                            onChange={(e) => setData('card_to_card_instructions', e.target.value)}
                        />
                    </Field>
                </>
            ) : null}

            <div className="rounded-2xl border border-violet-400/15 bg-violet-500/[0.06] px-3.5 py-3">
                <div className="flex items-start gap-2.5">
                    <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-lg bg-violet-500/15 text-violet-300">
                        <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M13.5 16.5v-9m0 0L10.5 10.5m3-3l3 3M5.25 19.5h13.5" />
                        </svg>
                    </span>
                    <div>
                        <p className="text-[10px] font-semibold text-violet-100">راهنمای پرداخت</p>
                        <p className="mt-1 text-[10px] leading-5 text-white/45">
                            اطلاعات این قسمت هنگام پرداخت به مشتری نمایش داده می‌شود.
                        </p>
                    </div>
                </div>
            </div>
        </form>
    );
}

function TelegramForm({ formId }: { formId?: string }) {
    const { t, errorMessage } = useI18n();
    const { data, setData, post, processing, errors } = useForm({ bot_token: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (!processing) {
            post(route('owner.telegram-bot.connect'));
        }
    };

    return (
        <form id={formId} onSubmit={submit} className="space-y-4" noValidate>
            <Field label={t('owner.setup.wizard.form.botToken')} error={errorMessage(errors.bot_token)}>
                <input
                    className={fieldClass}
                    dir="ltr"
                    type="password"
                    autoComplete="off"
                    value={data.bot_token}
                    disabled={processing}
                    onChange={(e) => setData('bot_token', e.target.value)}
                />
            </Field>
            <Link
                href={route('owner.telegram-bot.show')}
                className="block text-xs font-medium text-violet-300 hover:text-violet-200"
            >
                {t('owner.setup.wizard.steps.telegram.cta')}
            </Link>
        </form>
    );
}

function CategoryForm({ formId }: { formId?: string }) {
    const { t, errorMessage } = useI18n();
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        slug: '',
        description: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (!processing) {
            post(route('owner.categories.store'), {
                onSuccess: () => reset('name', 'slug', 'description'),
            });
        }
    };

    return (
        <form id={formId} onSubmit={submit} className="space-y-4" noValidate>
            <Field label={t('owner.setup.wizard.form.categoryName')} error={errorMessage(errors.name)}>
                <input
                    className={fieldClass}
                    value={data.name}
                    required
                    disabled={processing}
                    onChange={(e) => setData('name', e.target.value)}
                />
            </Field>
            <Field label={t('owner.setup.wizard.form.categorySlug')} error={errorMessage(errors.slug)}>
                <input
                    className={fieldClass}
                    dir="ltr"
                    value={data.slug}
                    disabled={processing}
                    onChange={(e) => setData('slug', e.target.value)}
                />
            </Field>
        </form>
    );
}

function FinishForm({
    storeStatus,
    formId,
}: {
    storeStatus: string | null;
    formId?: string;
}) {
    const { t, errorMessage } = useI18n();
    const { data, setData, post, processing, errors } = useForm({
        store_open: true as boolean,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (!processing) {
            post(route('owner.settings.update'));
        }
    };

    return (
        <form id={formId} onSubmit={submit} className="space-y-4" noValidate>
            <p className="text-sm text-white/45">
                {t('owner.setup.wizard.summary.storeStatus', {
                    value: storeStatus ?? '—',
                })}
            </p>
            <label className="flex items-center gap-2 text-sm font-medium text-white/80">
                <input
                    type="checkbox"
                    className="h-4 w-4 rounded border-white/20 bg-black/40 text-violet-500 focus:ring-violet-500"
                    checked={data.store_open}
                    disabled={processing}
                    onChange={(e) => setData('store_open', e.target.checked)}
                />
                {t('owner.settings.fields.storeOpen')}
            </label>
            <InputError message={errorMessage(errors.store_open)} />
        </form>
    );
}
