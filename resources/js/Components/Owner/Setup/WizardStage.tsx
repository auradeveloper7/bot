import { WizardStepIcon } from '@/Components/Owner/Setup/stepIcons';
import { useWizardDraft } from '@/Components/Owner/Setup/WizardDraftContext';
import WizardStepForm from '@/Components/Owner/Setup/WizardStepForm';
import type { WizardNavigation, WizardStep } from '@/Components/Owner/Setup/types';
import { useI18n } from '@/i18n';
import { Link } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

export default function WizardStage({
    step,
    stepMeta,
    totalCount,
    hasStore,
    navigation,
}: {
    step: string;
    stepMeta: WizardStep;
    totalCount: number;
    hasStore: boolean;
    navigation: WizardNavigation;
}) {
    const { t } = useI18n();
    const { draft } = useWizardDraft();
    const [autosavePulse, setAutosavePulse] = useState(false);
    const skipFirst = useRef(true);
    const isRegisterStep = step === 'register';
    const isStoreStep = step === 'store';
    const isTemplateStep = step === 'template';
    const isCustomizeStep = step === 'customize';
    const title = isRegisterStep
        ? 'حساب کاربری'
        : isStoreStep
        ? 'اطلاعات فروشگاه'
        : isTemplateStep
          ? 'انتخاب قالب فروشگاه'
          : isCustomizeStep
            ? 'لوگو و برند فروشگاه'
            : t(`owner.setup.wizard.steps.${step}.title`);
    const description = isRegisterStep
        ? 'حساب شما با موفقیت ایجاد شد. اکنون می‌توانید فروشگاه خود را بسازید.'
        : isStoreStep
        ? 'اطلاعات پایه فروشگاه را وارد کنید. نگران نباشید؛ بعداً هم می‌توانید تغییر دهید.'
        : isTemplateStep
          ? 'قالب ظاهر فروشگاه را انتخاب کنید. بعداً می‌توانید رنگ و جزئیات را تغییر دهید.'
          : isCustomizeStep
            ? 'لوگو، نام برند و اطلاعات هویتی فروشگاه خود را تنظیم کنید.'
            : t(`owner.setup.wizard.steps.${step}.description`);
    const canSubmitStep =
        !stepMeta.complete &&
        ['store', 'customize', 'payment', 'telegram', 'category', 'finish'].includes(step);
    const canNavigateNext = Boolean(navigation.continue_enabled && navigation.next_href);
    const canOpenTemplateCatalog =
        isTemplateStep && !stepMeta.complete && Boolean(stepMeta.action_href);

    useEffect(() => {
        if (skipFirst.current) {
            skipFirst.current = false;
            return;
        }
        setAutosavePulse(true);
        const timer = window.setTimeout(() => setAutosavePulse(false), 700);
        return () => window.clearTimeout(timer);
    }, [
        draft.name,
        draft.description,
        draft.slogan,
        draft.logoPreviewUrl,
        draft.category,
        draft.country,
        draft.currency,
        draft.cardNumber,
        draft.cardHolder,
        draft.paymentInstructions,
        draft.selectedTemplate,
        draft.appearance.primaryColor,
        draft.appearance.secondaryColor,
        draft.appearance.mode,
        draft.appearance.font,
        draft.appearance.radius,
        draft.appearance.shadow,
        draft.appearance.buttonStyle,
    ]);

    return (
        <section className="aura-wizard-fade aura-wizard-surface flex h-full min-h-0 flex-col overflow-hidden rounded-[1.75rem]">
            <div className="flex shrink-0 items-start gap-3 border-b border-white/[0.06] px-4 py-3.5 sm:px-5">
                <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-500 text-white shadow-[0_12px_28px_-12px_rgba(124,58,237,0.85)]">
                    <WizardStepIcon stepKey={step} className="h-5 w-5" />
                </div>
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <h2 className="aura-wizard-stage-title">
                            {title}
                        </h2>
                        <span
                            className="rounded-full bg-violet-500/10 px-2 py-0.5 text-[10px] font-medium text-violet-200 ring-1 ring-violet-400/25"
                        >
                            {t('owner.setup.wizard.stepOf', {
                                current: stepMeta.index,
                                total: totalCount,
                            })}
                        </span>
                    </div>
                    <p className="aura-wizard-stage-desc">{description}</p>
                </div>
            </div>

            <div className="min-h-0 flex-1 overflow-y-auto px-4 py-3.5 sm:px-5 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <WizardStepForm
                    step={step}
                    stepMeta={stepMeta}
                    hasStore={hasStore}
                    formId="wizard-step-form"
                />
            </div>

            {isTemplateStep ? (
                <div className="shrink-0 border-t border-white/[0.05] px-4 py-2.5 sm:px-5">
                    <div className="flex items-start gap-2 rounded-xl border border-white/[0.06] bg-white/[0.025] px-3 py-2">
                        <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-lg bg-violet-500/15 text-violet-300">
                            <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 10-7.517 0c.85.493 1.509 1.333 1.509 2.316V18" />
                            </svg>
                        </span>
                        <p className="text-[10px] leading-5 text-white/45">
                            در مرحله بعد می‌توانید لوگو و هویت برند فروشگاه را تنظیم کنید.
                        </p>
                    </div>
                </div>
            ) : null}

            <div className="shrink-0 border-t border-white/[0.06] px-4 py-3 sm:px-5">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div className="min-w-0">
                        <p className={`aura-wizard-autosave ${autosavePulse ? 'is-pulse' : ''}`}>
                            <span className="flex h-4 w-4 items-center justify-center rounded-full bg-violet-500/15 ring-1 ring-violet-400/30">
                                <svg className="h-2.5 w-2.5 text-violet-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.5} d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            همه تغییرات ذخیره شد
                        </p>
                        <p className="mt-1 inline-flex items-center gap-1.5 text-[10px] text-white/35">
                            <span className="aura-wizard-live-dot inline-block h-1.5 w-1.5 rounded-full bg-violet-400 shadow-[0_0_8px_rgba(167,139,250,0.8)]" />
                            آخرین ذخیره: همین الان
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {navigation.previous_href ? (
                            <Link href={navigation.previous_href} className="aura-wizard-ghost">
                                <svg className="h-3.5 w-3.5 rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                </svg>
                                مرحله قبل
                            </Link>
                        ) : (
                            <span className="aura-wizard-ghost pointer-events-none opacity-35">
                                <svg className="h-3.5 w-3.5 rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                </svg>
                                مرحله قبل
                            </span>
                        )}

                        {canSubmitStep ? (
                            <button type="submit" form="wizard-step-form" className="aura-wizard-cta">
                                ادامه مرحله بعد
                                <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                                </svg>
                            </button>
                        ) : canNavigateNext ? (
                            <Link href={navigation.next_href!} className="aura-wizard-cta">
                                ادامه مرحله بعد
                                <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                                </svg>
                            </Link>
                        ) : canOpenTemplateCatalog ? (
                            <Link href={stepMeta.action_href!} className="aura-wizard-cta">
                                ادامه مرحله بعد
                                <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                                </svg>
                            </Link>
                        ) : (
                            <button type="button" disabled className="aura-wizard-cta opacity-45">
                                ادامه مرحله بعد
                            </button>
                        )}
                    </div>
                </div>
            </div>
        </section>
    );
}
