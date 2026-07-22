import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import {
    FormEventHandler,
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
        data.remove_logo
            ? null
            : logoPreview || store.logo_url;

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
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('store.myStoreTitle')}
                </h2>
            }
        >
            <Head title={t('store.myStoreTitle')} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                        <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                            <section>
                                <header>
                                    <h2 className="text-lg font-medium text-gray-900">
                                        {t('store.myStoreTitle')}
                                    </h2>
                                    <p className="mt-1 text-sm text-gray-600">
                                        {t('store.myStoreIntro')}
                                    </p>
                                </header>

                                {status && (
                                    <div className="mt-4 text-sm font-medium text-green-600">
                                        {status}
                                    </div>
                                )}

                                <form
                                    onSubmit={submit}
                                    className="mt-6 space-y-6"
                                    encType="multipart/form-data"
                                >
                                    {canEditSensitive && (
                                        <div>
                                            <InputLabel
                                                htmlFor="name"
                                                value={t('store.storeName')}
                                            />
                                            <TextInput
                                                id="name"
                                                className="mt-1 block w-full"
                                                value={data.name}
                                                onChange={(e) =>
                                                    setData('name', e.target.value)
                                                }
                                                required
                                            />
                                            <InputError
                                                className="mt-2"
                                                message={errorMessage(errors.name)}
                                            />
                                        </div>
                                    )}

                                    <div>
                                        <InputLabel value={t('store.storeLogo')} />
                                        <p className="mt-1 text-xs text-gray-500">
                                            {t('store.logoHelp')}
                                        </p>
                                        {previewLogo && (
                                            <img
                                                src={previewLogo}
                                                alt={t('store.storeLogo')}
                                                className="mt-3 h-20 w-20 rounded-lg object-cover ring-1 ring-gray-200"
                                            />
                                        )}
                                        <div
                                            className={`mt-3 rounded-lg border-2 border-dashed p-6 text-center text-sm ${
                                                dragOver
                                                    ? 'border-indigo-500 bg-indigo-50'
                                                    : 'border-gray-300 bg-gray-50'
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
                                                    e.dataTransfer.files?.[0] ??
                                                    null;
                                                setLogoFile(file);
                                            }}
                                        >
                                            <p className="text-gray-700">
                                                {t('store.logoDrop')}
                                            </p>
                                            <p className="mt-1 text-xs text-gray-500">
                                                {t('store.logoRules')}
                                            </p>
                                            <button
                                                type="button"
                                                className="mt-3 text-sm font-medium text-indigo-600 hover:underline"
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
                                                        e.target.files?.[0] ??
                                                            null,
                                                    )
                                                }
                                            />
                                        </div>
                                        {(store.has_logo || previewLogo) && (
                                            <button
                                                type="button"
                                                className="mt-2 text-sm text-red-600 hover:underline"
                                                onClick={() => {
                                                    setLogoFile(null);
                                                    setData('remove_logo', true);
                                                    if (logoInput.current) {
                                                        logoInput.current.value =
                                                            '';
                                                    }
                                                }}
                                            >
                                                {t('store.removeLogo')}
                                            </button>
                                        )}
                                        <InputError
                                            className="mt-2"
                                            message={errorMessage(errors.logo)}
                                        />
                                    </div>

                                    <div>
                                        <InputLabel value={t('store.storeLink')} />
                                        <div className="mt-2 flex flex-wrap items-center gap-2">
                                            <TextInput
                                                className="block w-full flex-1"
                                                value={storeUrl}
                                                readOnly
                                            />
                                            <button
                                                type="button"
                                                onClick={copyLink}
                                                className="rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
                                            >
                                                {copied
                                                    ? t('store.linkCopied')
                                                    : t('store.copyLink')}
                                            </button>
                                        </div>
                                        {canEditSensitive && !editingLink && (
                                            <button
                                                type="button"
                                                className="mt-2 text-sm text-indigo-600 hover:underline"
                                                onClick={beginChangeLink}
                                            >
                                                {t('store.changeStoreLink')}
                                            </button>
                                        )}
                                        {canEditSensitive && editingLink && (
                                            <div className="mt-3">
                                                <InputLabel
                                                    htmlFor="store_link_segment"
                                                    value={t(
                                                        'store.storeLinkSegment',
                                                    )}
                                                />
                                                <TextInput
                                                    id="store_link_segment"
                                                    className="mt-1 block w-full"
                                                    value={data.slug}
                                                    onChange={(e) =>
                                                        setData(
                                                            'slug',
                                                            e.target.value,
                                                        )
                                                    }
                                                    required
                                                />
                                                <p className="mt-1 text-xs text-amber-700">
                                                    {t('store.linkChangeWarning')}
                                                </p>
                                                <InputError
                                                    className="mt-2"
                                                    message={errorMessage(
                                                        errors.slug,
                                                    )}
                                                />
                                            </div>
                                        )}
                                    </div>

                                    <div>
                                        <InputLabel
                                            htmlFor="description"
                                            value={t('store.aboutStore')}
                                        />
                                        <textarea
                                            id="description"
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                            rows={4}
                                            value={data.description}
                                            placeholder={t(
                                                'store.aboutPlaceholder',
                                            )}
                                            onChange={(e) =>
                                                setData(
                                                    'description',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        <p className="mt-1 text-xs text-gray-500">
                                            {t('store.aboutHelp')}
                                        </p>
                                        <InputError
                                            className="mt-2"
                                            message={errorMessage(
                                                errors.description,
                                            )}
                                        />
                                    </div>

                                    <div>
                                        <InputLabel
                                            htmlFor="primary_color"
                                            value={t('store.storeColor')}
                                        />
                                        <div className="mt-2 flex flex-wrap items-center gap-3">
                                            <input
                                                id="primary_color"
                                                type="color"
                                                className="h-10 w-14 cursor-pointer rounded border border-gray-300 bg-white p-1"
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
                                        <p className="mt-1 text-xs text-gray-500">
                                            {t('store.colorHelp')}
                                        </p>
                                        <InputError
                                            className="mt-2"
                                            message={errorMessage(
                                                errors.primary_color,
                                            )}
                                        />
                                    </div>

                                    <div>
                                        <InputLabel
                                            htmlFor="default_language"
                                            value={t('store.storeLanguage')}
                                        />
                                        <select
                                            id="default_language"
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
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
                                            className="mt-2"
                                            message={errorMessage(
                                                errors.default_language,
                                            )}
                                        />
                                    </div>

                                    <div>
                                        <InputLabel
                                            htmlFor="price_display_unit"
                                            value={t('store.storeCurrency')}
                                        />
                                        <select
                                            id="price_display_unit"
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                            value={data.price_display_unit}
                                            onChange={(e) =>
                                                setData(
                                                    'price_display_unit',
                                                    e.target.value as
                                                        | 'rial'
                                                        | 'toman',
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
                                        <p className="mt-1 text-xs text-gray-500">
                                            {t('store.currencyHelp')}
                                        </p>
                                        <InputError
                                            className="mt-2"
                                            message={errorMessage(
                                                errors.price_display_unit,
                                            )}
                                        />
                                    </div>

                                    <div className="space-y-4 rounded-lg border border-gray-100 p-4">
                                        <h3 className="text-sm font-semibold text-gray-900">
                                            {t('store.contactTitle')}
                                        </h3>
                                        <p className="text-xs text-gray-500">
                                            {t('store.contactHelp')}
                                        </p>
                                        <div>
                                            <InputLabel
                                                htmlFor="support_phone"
                                                value={t('store.supportPhone')}
                                            />
                                            <TextInput
                                                id="support_phone"
                                                className="mt-1 block w-full"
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
                                                className="mt-2"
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
                                                className="mt-1 block w-full"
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
                                                className="mt-2"
                                                message={errorMessage(
                                                    errors.contact_telegram,
                                                )}
                                            />
                                        </div>
                                        <div>
                                            <InputLabel
                                                htmlFor="contact_instagram"
                                                value={t(
                                                    'store.instagramUsername',
                                                )}
                                            />
                                            <TextInput
                                                id="contact_instagram"
                                                className="mt-1 block w-full"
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
                                                className="mt-2"
                                                message={errorMessage(
                                                    errors.contact_instagram,
                                                )}
                                            />
                                        </div>
                                    </div>

                                    <div className="flex items-center gap-4">
                                        <PrimaryButton disabled={processing}>
                                            {t('common.save')}
                                        </PrimaryButton>
                                        {recentlySuccessful && (
                                            <p className="text-sm text-gray-600">
                                                {t('common.saved')}
                                            </p>
                                        )}
                                    </div>
                                </form>
                            </section>
                        </div>

                        <aside className="lg:sticky lg:top-6 lg:self-start">
                            <div className="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                                <div
                                    className="px-4 py-3 text-sm font-semibold"
                                    style={{
                                        backgroundColor:
                                            data.primary_color || '#0F766E',
                                        color: buttonText,
                                    }}
                                >
                                    {t('store.previewTitle')}
                                </div>
                                <div className="space-y-4 p-4">
                                    <div className="flex items-center gap-3">
                                        {previewLogo ? (
                                            <img
                                                src={previewLogo}
                                                alt=""
                                                className="h-14 w-14 rounded-lg object-cover"
                                            />
                                        ) : (
                                            <div className="flex h-14 w-14 items-center justify-center rounded-lg bg-gray-100 text-xs text-gray-400">
                                                {t('store.noLogo')}
                                            </div>
                                        )}
                                        <div>
                                            <p className="font-semibold text-gray-900">
                                                {data.name ||
                                                    t('store.previewUntitled')}
                                            </p>
                                            <p className="text-xs text-gray-500 break-all">
                                                {storeUrl}
                                            </p>
                                        </div>
                                    </div>
                                    <p className="text-sm text-gray-600 whitespace-pre-wrap">
                                        {data.description ||
                                            t('store.aboutPlaceholder')}
                                    </p>
                                    <p className="text-xs text-gray-500">
                                        {t('store.previewCurrency')}:{' '}
                                        {data.price_display_unit === 'rial'
                                            ? t('common.irr')
                                            : t('common.toman')}
                                    </p>
                                    <div className="flex flex-wrap gap-2">
                                        <button
                                            type="button"
                                            className="rounded-md px-3 py-2 text-sm font-medium"
                                            style={{
                                                backgroundColor:
                                                    data.primary_color ||
                                                    '#0F766E',
                                                color: buttonText,
                                            }}
                                        >
                                            {t('store.previewBuyButton')}
                                        </button>
                                        <button
                                            type="button"
                                            className="rounded-md border px-3 py-2 text-sm font-medium"
                                            style={{
                                                borderColor:
                                                    data.primary_color ||
                                                    '#0F766E',
                                                color:
                                                    data.primary_color ||
                                                    '#0F766E',
                                            }}
                                        >
                                            {t('store.previewViewButton')}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
