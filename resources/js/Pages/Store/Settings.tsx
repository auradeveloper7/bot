import PageHeader from '@/Components/App/PageHeader';
import SettingsList, { SettingsGroup } from '@/Components/App/SettingsList';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { useI18n } from '@/i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import {
    FormEventHandler,
    ReactNode,
    useEffect,
    useMemo,
    useRef,
    useState,
} from 'react';

type StoreSettings = {
    id: number;
    name: string;
    slug: string;
    store_path: string;
    description: string | null;
    logo_url: string | null;
    has_logo: boolean;
    primary_color: string | null;
    default_language: string | null;
    price_display_unit: 'rial' | 'toman';
    support_phone: string | null;
    contact_telegram: string | null;
    contact_instagram: string | null;
    status: string;
};

function contrastText(hex: string): string {
    const raw = hex.replace('#', '');
    const full =
        raw.length === 3
            ? raw
                  .split('')
                  .map((c) => c + c)
                  .join('')
            : raw;
    if (full.length !== 6) {
        return '#ffffff';
    }
    const r = parseInt(full.slice(0, 2), 16);
    const g = parseInt(full.slice(2, 4), 16);
    const b = parseInt(full.slice(4, 6), 16);
    const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;

    return luminance > 0.6 ? '#111827' : '#ffffff';
}

function FieldBlock({ children }: { children: ReactNode }) {
    return <div className="px-4 py-3">{children}</div>;
}

export default function Settings({
    store,
    canEditSensitive,
    status,
}: PageProps<{
    store: StoreSettings;
    canEditSensitive: boolean;
    status?: string;
}>) {
    const { errorMessage, t } = useI18n();
    const logoInput = useRef<HTMLInputElement>(null);
    const [editingLink, setEditingLink] = useState(false);
    const [copied, setCopied] = useState(false);
    const [logoPreview, setLogoPreview] = useState<string | null>(null);
    const [dragOver, setDragOver] = useState(false);

    const { data, setData, post, errors, processing, recentlySuccessful } =
        useForm({
            name: store.name,
            slug: store.slug,
            description: store.description ?? '',
            primary_color: store.primary_color || '#0F766E',
            default_language: store.default_language || 'fa',
            price_display_unit: store.price_display_unit || 'toman',
            support_phone: store.support_phone ?? '',
            contact_telegram: store.contact_telegram ?? '',
            contact_instagram: store.contact_instagram ?? '',
            logo: null as File | null,
            remove_logo: false as boolean,
        });

    useEffect(() => {
        return () => {
            if (logoPreview) {
                URL.revokeObjectURL(logoPreview);
            }
        };
    }, [logoPreview]);

    const storeUrl = useMemo(() => {
        if (typeof window === 'undefined') {
            return store.store_path;
        }
        const origin = window.location.origin;
        const path = `/m/${data.slug || store.slug}`;

        return `${origin}${path}`;
    }, [data.slug, store.slug, store.store_path]);

    const previewLogo =
        data.remove_logo ? null : logoPreview || store.logo_url;

    const buttonText = contrastText(data.primary_color || '#0F766E');

    const setLogoFile = (file: File | null) => {
        if (logoPreview) {
            URL.revokeObjectURL(logoPreview);
        }
        if (file) {
            setLogoPreview(URL.createObjectURL(file));
            setData((current) => ({
                ...current,
                logo: file,
                remove_logo: false,
            }));
        } else {
            setLogoPreview(null);
            setData('logo', null);
        }
    };

    const copyLink = async () => {
        try {
            await navigator.clipboard.writeText(storeUrl);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2000);
        } catch {
            setCopied(false);
        }
    };

    const beginChangeLink = () => {
        const ok = window.confirm(t('store.linkChangeWarning'));
        if (ok) {
            setEditingLink(true);
        }
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('store.settings.update'), {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <PageHeader
                    title={t('store.myStoreTitle')}
                    subtitle={t('store.myStoreIntro')}
                />
            }
        >
            <Head title={t('store.myStoreTitle')} />

            <div className="space-y-5">
                {status && (
                    <p className="text-sm font-medium text-public-success">
                        {status}
                    </p>
                )}

                <form
                    onSubmit={submit}
                    className="space-y-5"
                    encType="multipart/form-data"
                >
                    <SettingsGroup title={t('app.storeHub.groupIdentity')}>
                        <div className="divide-y divide-public-border overflow-hidden rounded-public border border-public-border bg-public-elevated">
                            {canEditSensitive && (
                                <FieldBlock>
                                    <InputLabel
                                        htmlFor="name"
                                        value={t('store.storeName')}
                                    />
                                    <TextInput
                                        id="name"
                                        className="mt-1.5 block w-full"
                                        value={data.name}
                                        onChange={(e) =>
                                            setData('name', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError
                                        className="mt-1.5"
                                        message={errorMessage(errors.name)}
                                    />
                                </FieldBlock>
                            )}

                            <FieldBlock>
                                <InputLabel value={t('store.storeLogo')} />
                                <p className="mt-0.5 text-xs text-public-muted">
                                    {t('store.logoHelp')}
                                </p>
                                {previewLogo && (
                                    <img
                                        src={previewLogo}
                                        alt={t('store.storeLogo')}
                                        className="mt-2 h-14 w-14 rounded-lg object-cover ring-1 ring-public-border"
                                    />
                                )}
                                <div
                                    className={`mt-2 rounded-public border-2 border-dashed p-4 text-center text-sm ${
                                        dragOver
                                            ? 'border-public-primary bg-public-soft'
                                            : 'border-public-border bg-public-overlay'
                                    }`}
                                    onDragOver={(e) => {
                                        e.preventDefault();
                                        setDragOver(true);
                                    }}
                                    onDragLeave={() => setDragOver(false)}
                                    onDrop={(e) => {
                                        e.preventDefault();
                                        setDragOver(false);
                                        const file =
                                            e.dataTransfer.files?.[0] ?? null;
                                        setLogoFile(file);
                                    }}
                                >
                                    <p className="text-public-fg">
                                        {t('store.logoDrop')}
                                    </p>
                                    <p className="mt-0.5 text-xs text-public-muted">
                                        {t('store.logoRules')}
                                    </p>
                                    <button
                                        type="button"
                                        className="mt-2 text-sm font-medium text-public-primary hover:text-public-primary-hover"
                                        onClick={() =>
                                            logoInput.current?.click()
                                        }
                                    >
                                        {t('store.chooseLogo')}
                                    </button>
                                    <input
                                        id="logo"
                                        ref={logoInput}
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        className="hidden"
                                        onChange={(e) =>
                                            setLogoFile(
                                                e.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </div>
                                {(store.has_logo || previewLogo) && (
                                    <button
                                        type="button"
                                        className="mt-2 text-sm text-public-danger hover:underline"
                                        onClick={() => {
                                            setLogoFile(null);
                                            setData('remove_logo', true);
                                            if (logoInput.current) {
                                                logoInput.current.value = '';
                                            }
                                        }}
                                    >
                                        {t('store.removeLogo')}
                                    </button>
                                )}
                                <InputError
                                    className="mt-1.5"
                                    message={errorMessage(errors.logo)}
                                />
                            </FieldBlock>

                            <FieldBlock>
                                <InputLabel value={t('store.storeLink')} />
                                <div className="mt-1.5 flex flex-wrap items-center gap-2">
                                    <TextInput
                                        className="block min-w-0 flex-1"
                                        value={storeUrl}
                                        readOnly
                                    />
                                    <button
                                        type="button"
                                        onClick={copyLink}
                                        className="min-h-10 shrink-0 rounded-xl border border-public-border px-3 py-2 text-sm text-public-fg transition hover:bg-public-overlay"
                                    >
                                        {copied
                                            ? t('store.linkCopied')
                                            : t('store.copyLink')}
                                    </button>
                                </div>
                                {canEditSensitive && !editingLink && (
                                    <button
                                        type="button"
                                        className="mt-2 text-sm text-public-primary hover:text-public-primary-hover"
                                        onClick={beginChangeLink}
                                    >
                                        {t('store.changeStoreLink')}
                                    </button>
                                )}
                                {canEditSensitive && editingLink && (
                                    <div className="mt-2">
                                        <InputLabel
                                            htmlFor="store_link_segment"
                                            value={t('store.storeLinkSegment')}
                                        />
                                        <TextInput
                                            id="store_link_segment"
                                            className="mt-1.5 block w-full"
                                            value={data.slug}
                                            onChange={(e) =>
                                                setData('slug', e.target.value)
                                            }
                                            required
                                        />
                                        <p className="mt-1 text-xs text-public-danger">
                                            {t('store.linkChangeWarning')}
                                        </p>
                                        <InputError
                                            className="mt-1.5"
                                            message={errorMessage(errors.slug)}
                                        />
                                    </div>
                                )}
                            </FieldBlock>

                            <FieldBlock>
                                <InputLabel
                                    htmlFor="description"
                                    value={t('store.aboutStore')}
                                />
                                <textarea
                                    id="description"
                                    className="mt-1.5 block w-full rounded-public border-public-border bg-public-elevated text-public-fg shadow-sm focus:border-public-primary focus:ring-public-ring"
                                    rows={3}
                                    value={data.description}
                                    placeholder={t('store.aboutPlaceholder')}
                                    onChange={(e) =>
                                        setData('description', e.target.value)
                                    }
                                />
                                <p className="mt-0.5 text-xs text-public-muted">
                                    {t('store.aboutHelp')}
                                </p>
                                <InputError
                                    className="mt-1.5"
                                    message={errorMessage(errors.description)}
                                />
                            </FieldBlock>

                            <FieldBlock>
                                <p className="text-sm font-medium text-public-fg">
                                    {t('store.contactTitle')}
                                </p>
                                <p className="mt-0.5 text-xs text-public-muted">
                                    {t('store.contactHelp')}
                                </p>
                                <div className="mt-3 space-y-3">
                                    <div>
                                        <InputLabel
                                            htmlFor="support_phone"
                                            value={t('store.supportPhone')}
                                        />
                                        <TextInput
                                            id="support_phone"
                                            className="mt-1.5 block w-full"
                                            value={data.support_phone}
                                            onChange={(e) =>
                                                setData(
                                                    'support_phone',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="0912..."
                                        />
                                        <InputError
                                            className="mt-1.5"
                                            message={errorMessage(
                                                errors.support_phone,
                                            )}
                                        />
                                    </div>
                                    <div>
                                        <InputLabel
                                            htmlFor="contact_telegram"
                                            value={t('store.telegramUsername')}
                                        />
                                        <TextInput
                                            id="contact_telegram"
                                            className="mt-1.5 block w-full"
                                            value={data.contact_telegram}
                                            onChange={(e) =>
                                                setData(
                                                    'contact_telegram',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="@mystore"
                                        />
                                        <InputError
                                            className="mt-1.5"
                                            message={errorMessage(
                                                errors.contact_telegram,
                                            )}
                                        />
                                    </div>
                                    <div>
                                        <InputLabel
                                            htmlFor="contact_instagram"
                                            value={t('store.instagramUsername')}
                                        />
                                        <TextInput
                                            id="contact_instagram"
                                            className="mt-1.5 block w-full"
                                            value={data.contact_instagram}
                                            onChange={(e) =>
                                                setData(
                                                    'contact_instagram',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="@mystore"
                                        />
                                        <InputError
                                            className="mt-1.5"
                                            message={errorMessage(
                                                errors.contact_instagram,
                                            )}
                                        />
                                    </div>
                                </div>
                            </FieldBlock>
                        </div>
                    </SettingsGroup>

                    <SettingsGroup title={t('app.storeHub.groupAppearance')}>
                        <div className="divide-y divide-public-border overflow-hidden rounded-public border border-public-border bg-public-elevated">
                            <FieldBlock>
                                <InputLabel
                                    htmlFor="primary_color"
                                    value={t('store.storeColor')}
                                />
                                <div className="mt-1.5 flex flex-wrap items-center gap-3">
                                    <input
                                        id="primary_color"
                                        type="color"
                                        className="h-10 w-14 cursor-pointer rounded border border-public-border bg-public-elevated p-1"
                                        value={
                                            /^#([A-Fa-f0-9]{6})$/.test(
                                                data.primary_color,
                                            )
                                                ? data.primary_color
                                                : '#0F766E'
                                        }
                                        onChange={(e) =>
                                            setData(
                                                'primary_color',
                                                e.target.value.toUpperCase(),
                                            )
                                        }
                                    />
                                    <TextInput
                                        className="block w-36"
                                        value={data.primary_color}
                                        onChange={(e) =>
                                            setData(
                                                'primary_color',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <p className="mt-0.5 text-xs text-public-muted">
                                    {t('store.colorHelp')}
                                </p>
                                <InputError
                                    className="mt-1.5"
                                    message={errorMessage(errors.primary_color)}
                                />
                            </FieldBlock>

                            <FieldBlock>
                                <InputLabel
                                    htmlFor="default_language"
                                    value={t('store.storeLanguage')}
                                />
                                <select
                                    id="default_language"
                                    className="mt-1.5 block w-full rounded-public border-public-border bg-public-elevated text-public-fg"
                                    value={data.default_language}
                                    onChange={(e) =>
                                        setData(
                                            'default_language',
                                            e.target.value,
                                        )
                                    }
                                >
                                    <option value="fa">
                                        {t('common.persian')}
                                    </option>
                                    <option value="en">
                                        {t('common.english')}
                                    </option>
                                </select>
                                <InputError
                                    className="mt-1.5"
                                    message={errorMessage(
                                        errors.default_language,
                                    )}
                                />
                            </FieldBlock>

                            <FieldBlock>
                                <InputLabel
                                    htmlFor="price_display_unit"
                                    value={t('store.storeCurrency')}
                                />
                                <select
                                    id="price_display_unit"
                                    className="mt-1.5 block w-full rounded-public border-public-border bg-public-elevated text-public-fg"
                                    value={data.price_display_unit}
                                    onChange={(e) =>
                                        setData(
                                            'price_display_unit',
                                            e.target.value as 'rial' | 'toman',
                                        )
                                    }
                                >
                                    <option value="toman">
                                        {t('common.toman')}
                                    </option>
                                    <option value="rial">
                                        {t('common.irr')}
                                    </option>
                                </select>
                                <p className="mt-0.5 text-xs text-public-muted">
                                    {t('store.currencyHelp')}
                                </p>
                                <InputError
                                    className="mt-1.5"
                                    message={errorMessage(
                                        errors.price_display_unit,
                                    )}
                                />
                            </FieldBlock>

                            <FieldBlock>
                                <div className="flex items-center gap-3">
                                    {previewLogo ? (
                                        <img
                                            src={previewLogo}
                                            alt=""
                                            className="h-10 w-10 rounded-lg object-cover"
                                        />
                                    ) : (
                                        <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-public-overlay text-[10px] text-public-muted">
                                            {t('store.noLogo')}
                                        </div>
                                    )}
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium text-public-fg">
                                            {data.name ||
                                                t('store.previewUntitled')}
                                        </p>
                                        <p className="truncate text-xs text-public-muted">
                                            {storeUrl}
                                        </p>
                                    </div>
                                    <span
                                        className="shrink-0 rounded-lg px-2.5 py-1 text-xs font-medium"
                                        style={{
                                            backgroundColor:
                                                data.primary_color ||
                                                '#0F766E',
                                            color: buttonText,
                                        }}
                                    >
                                        {t('store.previewBuyButton')}
                                    </span>
                                </div>
                            </FieldBlock>
                        </div>
                    </SettingsGroup>

                    <div className="flex items-center gap-3 px-1">
                        <PrimaryButton disabled={processing}>
                            {t('common.save')}
                        </PrimaryButton>
                        {recentlySuccessful && (
                            <p className="text-sm text-public-muted">
                                {t('common.saved')}
                            </p>
                        )}
                    </div>
                </form>

                <SettingsGroup title={t('app.storeHub.groupTemplatesFeatures')}>
                    <SettingsList
                        items={[
                            {
                                href: route('store.templates.catalog'),
                                label: t('app.storeHub.templates'),
                                description: t('app.storeHub.templatesDesc'),
                            },
                            {
                                href: route('store.features.catalog'),
                                label: t('app.storeHub.features'),
                                description: t('app.storeHub.featuresDesc'),
                            },
                            {
                                href: route('store.entitlements.index'),
                                label: t('app.storeHub.entitlements'),
                                description: t('app.storeHub.entitlementsDesc'),
                            },
                        ]}
                    />
                </SettingsGroup>

                <SettingsGroup title={t('app.storeHub.groupShipping')}>
                    <SettingsList
                        items={[
                            {
                                href: route('store.shipping.show'),
                                label: t('app.storeHub.shipping'),
                                description: t('app.storeHub.shippingDesc'),
                            },
                        ]}
                    />
                </SettingsGroup>

                <SettingsGroup title={t('app.storeHub.groupBilling')}>
                    <SettingsList
                        items={[
                            {
                                href: route('store.billing.subscription'),
                                label: t('app.storeHub.billing'),
                                description: t('app.storeHub.billingDesc'),
                            },
                        ]}
                    />
                </SettingsGroup>

                <SettingsGroup title={t('app.storeHub.groupReferrals')}>
                    <SettingsList
                        items={[
                            {
                                href: route('store.referrals.settings'),
                                label: t('app.storeHub.referrals'),
                                description: t('app.storeHub.referralsDesc'),
                            },
                        ]}
                    />
                </SettingsGroup>
            </div>
        </AuthenticatedLayout>
    );
}
