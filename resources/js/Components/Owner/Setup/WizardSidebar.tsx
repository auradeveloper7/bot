import {
    resolveStepState,
    type WizardStep,
} from '@/Components/Owner/Setup/types';
import { useI18n } from '@/i18n';
import { Link } from '@inertiajs/react';

/** Display labels aligned to the approved Step-1 mockup (keys/order unchanged). */
const STEP_LABELS: Record<string, string> = {
    register: 'حساب کاربری',
    store: 'اطلاعات فروشگاه',
    template: 'انتخاب قالب',
    customize: 'لوگو و برند',
    payment: 'درگاه پرداخت',
    telegram: 'ربات تلگرام',
    category: 'دسته‌بندی‌ها',
    product: 'محصولات نمونه',
    billing: 'اشتراک و پلن',
    finish: 'تکمیل و بررسی',
};

export default function WizardSidebar({
    steps,
    viewedStep,
}: {
    steps: WizardStep[];
    viewedStep: string;
    percent?: number;
    completedCount?: number;
    totalCount?: number;
}) {
    const { t } = useI18n();

    return (
        <nav
            aria-label={t('owner.setup.wizard.stepperLabel')}
            className="shrink-0 border-b border-white/[0.05] px-3 py-3.5 sm:px-6 lg:px-8"
        >
            <ol className="mx-auto flex max-w-[1400px] items-start justify-between gap-0 overflow-x-auto pb-1 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                {steps.map((item, index) => {
                    const state = resolveStepState(item, viewedStep);
                    const label = STEP_LABELS[item.key] ?? t(`owner.setup.wizard.steps.${item.key}.short`);
                    const isCurrent = item.key === viewedStep;
                    const isDone = state === 'completed' && !isCurrent;
                    const lineActive = isDone || isCurrent;

                    const body = (
                        <>
                            <span
                                className={`aura-wizard-step-dot ${
                                    isCurrent ? 'is-current' : isDone ? 'is-done' : ''
                                }`}
                            >
                                {isDone ? (
                                    <svg className="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden>
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.75} d="M5 13l4 4L19 7" />
                                    </svg>
                                ) : (
                                    <span className="tabular-nums">{item.index}</span>
                                )}
                            </span>
                            <span
                                className={`mt-2.5 max-w-[5.75rem] text-center text-[10px] leading-4 motion-safe:transition-colors motion-safe:duration-300 sm:max-w-[6.25rem] sm:text-[11px] ${
                                    isCurrent
                                        ? 'font-bold text-white'
                                        : isDone
                                          ? 'font-semibold text-violet-200/70'
                                          : 'font-medium text-white/30'
                                }`}
                            >
                                {label}
                            </span>
                        </>
                    );

                    return (
                        <li key={item.key} className="relative flex min-w-[4.25rem] flex-1 flex-col items-center px-0.5">
                            {index < steps.length - 1 ? (
                                <span
                                    className={`aura-wizard-step-line pointer-events-none absolute start-[calc(50%+1rem)] w-[calc(100%-2rem)] ${
                                        lineActive ? 'is-active' : ''
                                    }`}
                                    aria-hidden
                                />
                            ) : null}

                            {item.locked ? (
                                <div className="relative z-10 flex flex-col items-center opacity-50">
                                    {body}
                                </div>
                            ) : (
                                <Link
                                    href={item.href}
                                    className="relative z-10 flex flex-col items-center rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-400"
                                    aria-current={isCurrent ? 'step' : undefined}
                                    aria-label={t('owner.setup.wizard.stepAria', {
                                        index: item.index,
                                        label,
                                        state: t(`owner.setup.wizard.stepStates.${state}`),
                                    })}
                                >
                                    {body}
                                </Link>
                            )}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
