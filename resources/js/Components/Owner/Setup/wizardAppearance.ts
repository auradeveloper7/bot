export type AppearanceMode = 'dark' | 'light';
export type AppearanceRadius = 'none' | 'sm' | 'md' | 'lg';
export type AppearanceShadow = 'low' | 'md' | 'high';
export type AppearanceButton = 'classic' | 'modern' | 'round' | 'gradient';

export type WizardAppearance = {
    primaryColor: string;
    secondaryColor: string;
    mode: AppearanceMode;
    font: string;
    radius: AppearanceRadius;
    shadow: AppearanceShadow;
    buttonStyle: AppearanceButton;
};

export const DEFAULT_APPEARANCE: WizardAppearance = {
    primaryColor: '#8B5CF6',
    secondaryColor: '#EC4899',
    mode: 'dark',
    font: 'Iran Sans',
    radius: 'md',
    shadow: 'md',
    buttonStyle: 'modern',
};

export const PRIMARY_SWATCHES = ['#8B5CF6', '#6366F1', '#3B82F6', '#14B8A6', '#F59E0B', '#EF4444'];
export const SECONDARY_SWATCHES = ['#EC4899', '#F43F5E', '#A855F7', '#22C55E', '#EAB308', '#0EA5E9'];

export const FONT_OPTIONS = ['Iran Sans', 'Vazirmatn', 'Estedad', 'Inter'];

export function radiusClass(radius: AppearanceRadius): string {
    switch (radius) {
        case 'none':
            return '0px';
        case 'sm':
            return '8px';
        case 'md':
            return '14px';
        case 'lg':
            return '22px';
    }
}

export function shadowCss(shadow: AppearanceShadow, dark: boolean): string {
    switch (shadow) {
        case 'low':
            return dark
                ? '0 8px 18px -14px rgba(0,0,0,0.7)'
                : '0 6px 14px -10px rgba(15,23,42,0.18)';
        case 'md':
            return dark
                ? '0 16px 36px -18px rgba(0,0,0,0.85)'
                : '0 14px 28px -16px rgba(15,23,42,0.22)';
        case 'high':
            return dark
                ? '0 28px 56px -20px rgba(0,0,0,0.95)'
                : '0 24px 48px -18px rgba(15,23,42,0.28)';
    }
}

export function buttonRadius(style: AppearanceButton, base: AppearanceRadius): string {
    if (style === 'round') {
        return '999px';
    }
    return radiusClass(base);
}
