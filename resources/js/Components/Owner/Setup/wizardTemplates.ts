export type WizardTemplateId = 'luxury' | 'minimal' | 'market' | 'restaurant';

export type WizardTemplateTheme = {
    id: WizardTemplateId;
    name: string;
    nameFa: string;
    description: string;
    chips: string[];
    accent: string;
    accentSoft: string;
    surface: string;
    surfaceElevated: string;
    text: string;
    muted: string;
    heroTitle: string;
    heroSubtitle: string;
    ctaLabel: string;
    priceTone: string;
};

export const WIZARD_TEMPLATES: WizardTemplateTheme[] = [
    {
        id: 'luxury',
        name: 'Luxury',
        nameFa: 'لوکس',
        description: 'قالب شیک و لوکس، مناسب برندهای پوشاک و جواهرات.',
        chips: ['مدرن', 'مینیمال', 'تیره'],
        accent: '#c9a227',
        accentSoft: 'rgba(201, 162, 39, 0.18)',
        surface: '#0c0b10',
        surfaceElevated: '#16141c',
        text: '#f8f5ec',
        muted: 'rgba(248, 245, 236, 0.45)',
        heroTitle: 'کالکشن طلایی ۲۰۲۵',
        heroSubtitle: 'طراحی لوکس برای برندهای خاص',
        ctaLabel: 'مشاهده کالکشن',
        priceTone: '#e8c96a',
    },
    {
        id: 'minimal',
        name: 'Minimal',
        nameFa: 'مینیمال',
        description: 'ظاهر روشن و خلوت برای فروشگاه‌های مدرن و ساده.',
        chips: ['روشن', 'ساده', 'تمیز'],
        accent: '#111827',
        accentSoft: 'rgba(17, 24, 39, 0.08)',
        surface: '#f7f7f8',
        surfaceElevated: '#ffffff',
        text: '#111827',
        muted: 'rgba(17, 24, 39, 0.45)',
        heroTitle: 'ساده. دقیق. زیبا.',
        heroSubtitle: 'تجربه خرید بدون شلوغی',
        ctaLabel: 'خرید محصولات',
        priceTone: '#111827',
    },
    {
        id: 'market',
        name: 'Market',
        nameFa: 'مارکت',
        description: 'قالب پرجنب‌وجوش برای فروشگاه‌های چندمحصولی و تخفیف‌محور.',
        chips: ['پویا', 'رنگی', 'فروش'],
        accent: '#ea580c',
        accentSoft: 'rgba(234, 88, 12, 0.16)',
        surface: '#0f172a',
        surfaceElevated: '#1e293b',
        text: '#f8fafc',
        muted: 'rgba(248, 250, 252, 0.5)',
        heroTitle: 'پیشنهادهای ویژه امروز',
        heroSubtitle: 'تخفیف‌های داغ برای خرید هوشمند',
        ctaLabel: 'مشاهده پیشنهادها',
        priceTone: '#fb923c',
    },
    {
        id: 'restaurant',
        name: 'Restaurant',
        nameFa: 'رستوران',
        description: 'فضای گرم و اشتهابرانگیز برای کافه و رستوران.',
        chips: ['گرم', 'منو', 'غذا'],
        accent: '#b45309',
        accentSoft: 'rgba(180, 83, 9, 0.18)',
        surface: '#1a100c',
        surfaceElevated: '#2a1a14',
        text: '#fff7ed',
        muted: 'rgba(255, 247, 237, 0.5)',
        heroTitle: 'منوی ویژه آخر هفته',
        heroSubtitle: 'طعم‌هایی که به یاد می‌مانند',
        ctaLabel: 'مشاهده منو',
        priceTone: '#fbbf24',
    },
];

export function getWizardTemplate(id: WizardTemplateId): WizardTemplateTheme {
    return WIZARD_TEMPLATES.find((item) => item.id === id) ?? WIZARD_TEMPLATES[0];
}
