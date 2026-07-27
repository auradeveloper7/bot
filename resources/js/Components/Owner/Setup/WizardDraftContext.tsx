import type { WizardAppearance } from '@/Components/Owner/Setup/wizardAppearance';
import { DEFAULT_APPEARANCE } from '@/Components/Owner/Setup/wizardAppearance';
import type { WizardTemplateId } from '@/Components/Owner/Setup/wizardTemplates';
import {
    createContext,
    useCallback,
    useContext,
    useMemo,
    useState,
    type ReactNode,
} from 'react';

export type WizardDraft = {
    name: string;
    description: string;
    slogan: string;
    category: string;
    country: string;
    currency: string;
    cardNumber: string;
    cardHolder: string;
    paymentInstructions: string;
    selectedTemplate: WizardTemplateId;
    appearance: WizardAppearance;
    logoPreviewUrl: string | null;
};

type WizardDraftContextValue = {
    draft: WizardDraft;
    setDraft: (patch: Partial<WizardDraft>) => void;
    setAppearance: (patch: Partial<WizardAppearance>) => void;
};

const DEFAULT_DRAFT: WizardDraft = {
    name: 'AURA',
    description: 'فروشگاه محصولات با کیفیت و اورجینال',
    slogan: 'زیبایی در جزئیات',
    category: 'پوشاک و مد',
    country: 'ایران',
    currency: 'تومان (IRR)',
    cardNumber: '',
    cardHolder: '',
    paymentInstructions: '',
    selectedTemplate: 'luxury',
    appearance: DEFAULT_APPEARANCE,
    logoPreviewUrl: null,
};

const WizardDraftContext = createContext<WizardDraftContextValue | null>(null);

export function WizardDraftProvider({
    children,
    initial,
}: {
    children: ReactNode;
    initial?: Partial<WizardDraft>;
}) {
    const [draft, setDraftState] = useState<WizardDraft>({
        ...DEFAULT_DRAFT,
        ...initial,
        name: initial?.name?.trim() ? initial.name : DEFAULT_DRAFT.name,
        description: initial?.description?.trim()
            ? initial.description
            : DEFAULT_DRAFT.description,
        slogan: initial?.slogan?.trim()
            ? initial.slogan
            : initial?.description?.trim()
              ? initial.description
              : DEFAULT_DRAFT.slogan,
        appearance: {
            ...DEFAULT_APPEARANCE,
            ...(initial?.appearance ?? {}),
        },
        logoPreviewUrl: initial?.logoPreviewUrl ?? DEFAULT_DRAFT.logoPreviewUrl,
    });

    const setDraft = useCallback((patch: Partial<WizardDraft>) => {
        setDraftState((prev) => ({
            ...prev,
            ...patch,
            appearance: patch.appearance
                ? { ...prev.appearance, ...patch.appearance }
                : prev.appearance,
        }));
    }, []);

    const setAppearance = useCallback((patch: Partial<WizardAppearance>) => {
        setDraftState((prev) => ({
            ...prev,
            appearance: { ...prev.appearance, ...patch },
        }));
    }, []);

    const value = useMemo<WizardDraftContextValue>(
        () => ({ draft, setDraft, setAppearance }),
        [draft, setDraft, setAppearance],
    );

    return (
        <WizardDraftContext.Provider value={value}>{children}</WizardDraftContext.Provider>
    );
}

export function useWizardDraft(): WizardDraftContextValue {
    const ctx = useContext(WizardDraftContext);
    if (!ctx) {
        return {
            draft: DEFAULT_DRAFT,
            setDraft: () => undefined,
            setAppearance: () => undefined,
        };
    }
    return ctx;
}
