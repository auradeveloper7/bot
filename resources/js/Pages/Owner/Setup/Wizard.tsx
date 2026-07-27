import { WizardDraftProvider } from '@/Components/Owner/Setup/WizardDraftContext';
import WizardHeader from '@/Components/Owner/Setup/WizardHeader';
import WizardPreview from '@/Components/Owner/Setup/WizardPreview';
import WizardSidebar from '@/Components/Owner/Setup/WizardSidebar';
import WizardStage from '@/Components/Owner/Setup/WizardStage';
import type {
    WizardNavigation as WizardNavigationProps,
    WizardPayload,
    WizardStep,
} from '@/Components/Owner/Setup/types';
import { I18nProvider, useI18n } from '@/i18n';
import { ThemeProvider } from '@/theme/ThemeProvider';
import { Head } from '@inertiajs/react';

type Props = {
    wizard: WizardPayload;
    step: string;
    step_meta: WizardStep;
    navigation: WizardNavigationProps;
};

function WizardContent({ wizard, step, step_meta, navigation }: Props) {
    const { t } = useI18n();
    const stepTitle =
        step === 'store'
            ? 'اطلاعات فروشگاه'
            : step === 'customize'
              ? 'لوگو و برند فروشگاه'
              : t(`owner.setup.wizard.steps.${step}.title`);

    return (
        <WizardDraftProvider
            initial={{
                name: wizard.store?.name || (typeof step_meta.summary.name === 'string' ? step_meta.summary.name : ''),
                slogan:
                    typeof step_meta.summary.description === 'string'
                        ? step_meta.summary.description
                        : '',
                description:
                    typeof step_meta.summary.description === 'string'
                        ? step_meta.summary.description
                        : '',
            }}
        >
            <div
                dir="rtl"
                className="aura-wizard flex h-[100dvh] flex-col overflow-hidden"
            >
                <Head title={stepTitle} />
                <WizardHeader navigation={navigation} />
                <WizardSidebar
                    steps={wizard.steps}
                    viewedStep={step}
                    percent={wizard.percent}
                    completedCount={wizard.completed_count}
                    totalCount={wizard.total_count}
                />

                <main
                    dir="ltr"
                    className="mx-auto grid min-h-0 w-full max-w-[1440px] flex-1 gap-4 overflow-hidden px-4 py-4 sm:gap-5 sm:px-6 sm:py-5 lg:grid-cols-[minmax(18rem,30%)_minmax(0,1fr)] lg:px-8"
                >
                    <div dir="rtl" className="min-h-0 lg:h-full">
                        <WizardStage
                            step={step}
                            stepMeta={step_meta}
                            totalCount={wizard.total_count}
                            hasStore={wizard.store !== null}
                            navigation={navigation}
                        />
                    </div>
                    <div dir="rtl" className="hidden min-h-0 lg:block lg:h-full">
                        <WizardPreview
                            step={step}
                            storeName={wizard.store?.name}
                            summary={step_meta.summary}
                        />
                    </div>
                </main>
            </div>
        </WizardDraftProvider>
    );
}

export default function Wizard(props: Props) {
    return (
        <ThemeProvider>
            <I18nProvider>
                <WizardContent {...props} />
            </I18nProvider>
        </ThemeProvider>
    );
}
