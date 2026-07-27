export type WizardStep = {
    key: string;
    index: number;
    complete: boolean;
    current: boolean;
    locked: boolean;
    href: string;
    action_href: string | null;
    summary: Record<string, unknown>;
};

export type WizardPayload = {
    eligible: boolean;
    ready: boolean;
    current_step: string;
    completed_count: number;
    total_count: number;
    percent: number;
    store: {
        id: number;
        name: string;
        slug: string;
        status: string | null;
    } | null;
    steps: WizardStep[];
};

export type WizardNavigation = {
    previous_href: string | null;
    next_href: string | null;
    continue_enabled: boolean;
    exit_href: string;
    exit_method: 'get' | 'post';
    dashboard_href: string | null;
};

export type WizardStepState = 'completed' | 'current' | 'locked' | 'available';

export function resolveStepState(
    step: WizardStep,
    viewedStep: string,
): WizardStepState {
    if (step.locked) {
        return 'locked';
    }

    if (step.key === viewedStep) {
        return 'current';
    }

    if (step.complete) {
        return 'completed';
    }

    return 'available';
}
