import OwnerLayout from '@/Layouts/OwnerLayout';
import { useI18n } from '@/i18n';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler, ReactNode, useEffect, useRef, useState } from 'react';

type SettingsPayload = {
    name: string;
    description: string | null;
    support_phone: string | null;
    support_email: string | null;
    address: string | null;
    primary_color: string | null;
    logo_url: string | null;
    has_logo: boolean;
    banner_url: string | null;
    has_banner: boolean;
    customer_notice: string | null;
    store_open: boolean;
    can_toggle_store: boolean;
    payment_card_to_card: boolean;
    payment_online_gateway: boolean;
    card_to_card_number: string | null;
    card_to_card_holder_name: string | null;
    card_to_card_instructions: string | null;
};

type ShippingPayload = {
    method: string;
    is_active: boolean;
    fixed_amount_minor: number;
    currency: string;
};

type Props = {
    store: { name: string; slug: string };
    owner: { name: string; email: string };
    settings: SettingsPayload;
    shipping: ShippingPayload;
    shipping_methods: string[];
    can_edit_sensitive: boolean;
    can_manage_shipping: boolean;
    status?: string | null;
};

function SectionCard({
    title,
    hint,
    children,
}: {
    title: string;
    hint?: string;
    children: ReactNode;
}) {
    return (
        <section className="rounded-2xl border border-public-border bg-public-elevated p-4 shadow-public-sm sm:p-5">
            <div className="mb-4 border-b border-public-border pb-3">
                <h2 className="text-base font-bold text-public-fg">{title}</h2>
                {hint ? (
                    <p className="mt-1 text-sm text-public-muted">{hint}</p>
                ) : null}
            </div>
            <div className="space-y-4">{children}</div>
        </section>
    );
}

function Field({
    label,
    error,
    children,
}: {
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div>
            <label className="mb-1.5 block text-sm font-medium text-public-fg">
                {label}
            </label>
            {children}
            {error ? (
                <p className="mt-1 text-sm text-public-danger">{error}</p>
            ) : null}
        </div>
    );
}

const inputClass =
    'w-full rounded-public border border-public-border bg-public-bg px-3 py-2.5 text-sm text-public-fg shadow-public-sm outline-none focus:border-public-primary focus:ring-2 focus:ring-public-primary/20 disabled:opacity-60';

export default function OwnerSettings({
    store,
    owner,
    settings,
    shipping,
    shipping_methods,
    can_edit_sensitive,
    can_manage_shipping,
    status,
}: Props) {
    const { t } = useI18n();
    const logoInput = useRef<HTMLInputElement>(null);
    const bannerInput = useRef<HTMLInputElement>(null);
    const [logoPreview, setLogoPreview] = useState<string | null>(null);
    const [bannerPreview, setBannerPreview] = useState<string | null>(null);
    const [flash, setFlash] = useState<string | null>(null);

    const { data, setData, post, processing, errors, recentlySuccessful } =
        useForm({
            name: settings.name,
            description: settings.description ?? '',
            support_phone: settings.support_phone ?? '',
            support_email: settings.support_email ?? '',
            address: settings.address ?? '',
            primary_color: settings.primary_color || '#0F766E',
            logo: null as File | null,
            remove_logo: false as boolean,
            banner: null as File | null,
            remove_banner: false as boolean,
            store_open: settings.store_open,
            customer_notice: settings.customer_notice ?? '',
            shipping_method: shipping.method,
            shipping_active: shipping.is_active,
            shipping_cost_minor: shipping.fixed_amount_minor,
            payment_card_to_card: settings.payment_card_to_card,
            payment_online_gateway: settings.payment_online_gateway,
            card_to_card_number: settings.card_to_card_number ?? '',
            card_to_card_holder_name: settings.card_to_card_holder_name ?? '',
            card_to_card_instructions: settings.card_to_card_instructions ?? '',
        });

    useEffect(() => {
        if (status === 'settings_saved' || recentlySuccessful) {
            setFlash(t('owner.settings.flash.saved'));
        }
    }, [status, recentlySuccessful, t]);

    useEffect(() => {
        return () => {
            if (logoPreview) URL.revokeObjectURL(logoPreview);
            if (bannerPreview) URL.revokeObjectURL(bannerPreview);
        };
    }, [logoPreview, bannerPreview]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('owner.settings.update'), {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    const methodLabel = (method: string) => {
        switch (method) {
            case 'fixed_price':
                return t('owner.settings.shipping.methods.fixed_price');
            case 'free_shipping':
                return t('owner.settings.shipping.methods.free_shipping');
            case 'local_pickup':
                return t('owner.settings.shipping.methods.local_pickup');
            default:
                return method;
        }
    };

    return (
        <OwnerLayout storeName={store.name} ownerName={owner.name}>
            <Head title={t('owner.settings.title')} />

            <form onSubmit={submit} className="space-y-5">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 className="text-xl font-bold text-public-fg sm:text-2xl">
                            {t('owner.settings.title')}
                        </h1>
                        <p className="mt-1 text-sm text-public-muted">
                            {t('owner.settings.subtitle')}
                        </p>
                    </div>
                    <button
                        type="submit"
                        disabled={processing}
                        className="inline-flex min-h-10 items-center justify-center rounded-public bg-public-primary px-5 py-2.5 text-sm font-semibold text-public-primary-fg shadow-public-sm hover:bg-public-primary-hover disabled:opacity-60"
                    >
                        {processing
                            ? t('owner.settings.saving')
                            : t('owner.settings.save')}
                    </button>
                </div>

                {flash ? (
                    <div className="rounded-public border border-public-success/30 bg-public-success-soft px-4 py-3 text-sm text-public-success">
                        {flash}
                    </div>
                ) : null}

                <SectionCard
                    title={t('owner.settings.sections.basic')}
                    hint={t('owner.settings.sections.basicHint')}
                >
                    <Field
                        label={t('owner.settings.fields.name')}
                        error={errors.name}
                    >
                        <input
                            className={inputClass}
                            value={data.name}
                            disabled={!can_edit_sensitive}
                            onChange={(e) => setData('name', e.target.value)}
                        />
                    </Field>
                    <Field
                        label={t('owner.settings.fields.description')}
                        error={errors.description}
                    >
                        <textarea
                            className={inputClass}
                            rows={3}
                            value={data.description}
                            onChange={(e) =>
                                setData('description', e.target.value)
                            }
                        />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label={t('owner.settings.fields.phone')}
                            error={errors.support_phone}
                        >
                            <input
                                className={inputClass}
                                value={data.support_phone}
                                onChange={(e) =>
                                    setData('support_phone', e.target.value)
                                }
                                dir="ltr"
                            />
                        </Field>
                        <Field
                            label={t('owner.settings.fields.email')}
                            error={errors.support_email}
                        >
                            <input
                                type="email"
                                className={inputClass}
                                value={data.support_email}
                                onChange={(e) =>
                                    setData('support_email', e.target.value)
                                }
                                dir="ltr"
                            />
                        </Field>
                    </div>
                    <Field
                        label={t('owner.settings.fields.address')}
                        error={errors.address}
                    >
                        <textarea
                            className={inputClass}
                            rows={2}
                            value={data.address}
                            onChange={(e) => setData('address', e.target.value)}
                        />
                    </Field>
                </SectionCard>

                <SectionCard
                    title={t('owner.settings.sections.branding')}
                    hint={t('owner.settings.sections.brandingHint')}
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label={t('owner.settings.fields.logo')}
                            error={errors.logo}
                        >
                            <div className="flex items-center gap-3">
                                <div className="flex h-16 w-16 items-center justify-center overflow-hidden rounded-public border border-public-border bg-public-bg">
                                    {logoPreview || settings.logo_url ? (
                                        <img
                                            src={
                                                logoPreview ||
                                                settings.logo_url ||
                                                undefined
                                            }
                                            alt=""
                                            className="h-full w-full object-cover"
                                        />
                                    ) : (
                                        <span className="text-xs text-public-muted">
                                            —
                                        </span>
                                    )}
                                </div>
                                <div className="flex flex-col gap-2">
                                    <button
                                        type="button"
                                        className="rounded-public border border-public-border px-3 py-1.5 text-sm"
                                        onClick={() =>
                                            logoInput.current?.click()
                                        }
                                    >
                                        {t('owner.settings.actions.upload')}
                                    </button>
                                    {(settings.has_logo || data.logo) &&
                                    !data.remove_logo ? (
                                        <button
                                            type="button"
                                            className="text-sm text-public-danger"
                                            onClick={() => {
                                                setData('logo', null);
                                                setData('remove_logo', true);
                                                setLogoPreview(null);
                                                if (logoInput.current)
                                                    logoInput.current.value = '';
                                            }}
                                        >
                                            {t('owner.settings.actions.remove')}
                                        </button>
                                    ) : null}
                                </div>
                                <input
                                    ref={logoInput}
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    className="hidden"
                                    onChange={(e) => {
                                        const file =
                                            e.target.files?.[0] ?? null;
                                        setData('logo', file);
                                        setData('remove_logo', false);
                                        setLogoPreview(
                                            file
                                                ? URL.createObjectURL(file)
                                                : null,
                                        );
                                    }}
                                />
                            </div>
                        </Field>

                        <Field
                            label={t('owner.settings.fields.banner')}
                            error={errors.banner}
                        >
                            <div className="space-y-2">
                                <div className="flex h-24 w-full items-center justify-center overflow-hidden rounded-public border border-public-border bg-public-bg">
                                    {bannerPreview || settings.banner_url ? (
                                        <img
                                            src={
                                                bannerPreview ||
                                                settings.banner_url ||
                                                undefined
                                            }
                                            alt=""
                                            className="h-full w-full object-cover"
                                        />
                                    ) : (
                                        <span className="text-xs text-public-muted">
                                            —
                                        </span>
                                    )}
                                </div>
                                <div className="flex gap-3">
                                    <button
                                        type="button"
                                        className="rounded-public border border-public-border px-3 py-1.5 text-sm"
                                        onClick={() =>
                                            bannerInput.current?.click()
                                        }
                                    >
                                        {t('owner.settings.actions.upload')}
                                    </button>
                                    {(settings.has_banner || data.banner) &&
                                    !data.remove_banner ? (
                                        <button
                                            type="button"
                                            className="text-sm text-public-danger"
                                            onClick={() => {
                                                setData('banner', null);
                                                setData('remove_banner', true);
                                                setBannerPreview(null);
                                                if (bannerInput.current)
                                                    bannerInput.current.value =
                                                        '';
                                            }}
                                        >
                                            {t('owner.settings.actions.remove')}
                                        </button>
                                    ) : null}
                                </div>
                                <input
                                    ref={bannerInput}
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    className="hidden"
                                    onChange={(e) => {
                                        const file =
                                            e.target.files?.[0] ?? null;
                                        setData('banner', file);
                                        setData('remove_banner', false);
                                        setBannerPreview(
                                            file
                                                ? URL.createObjectURL(file)
                                                : null,
                                        );
                                    }}
                                />
                            </div>
                        </Field>
                    </div>

                    <Field
                        label={t('owner.settings.fields.primaryColor')}
                        error={errors.primary_color}
                    >
                        <div className="flex items-center gap-3">
                            <input
                                type="color"
                                className="h-10 w-14 cursor-pointer rounded-public border border-public-border bg-transparent"
                                value={data.primary_color}
                                onChange={(e) =>
                                    setData('primary_color', e.target.value)
                                }
                            />
                            <input
                                className={`${inputClass} max-w-[10rem]`}
                                value={data.primary_color}
                                onChange={(e) =>
                                    setData('primary_color', e.target.value)
                                }
                                dir="ltr"
                            />
                        </div>
                    </Field>
                </SectionCard>

                <SectionCard
                    title={t('owner.settings.sections.orders')}
                    hint={t('owner.settings.sections.ordersHint')}
                >
                    <label className="flex items-center gap-3 text-sm text-public-fg">
                        <input
                            type="checkbox"
                            className="h-4 w-4 rounded border-public-border text-public-primary focus:ring-public-primary"
                            checked={data.store_open}
                            disabled={!settings.can_toggle_store}
                            onChange={(e) =>
                                setData('store_open', e.target.checked)
                            }
                        />
                        {t('owner.settings.fields.storeOpen')}
                    </label>
                    {!settings.can_toggle_store ? (
                        <p className="text-sm text-public-muted">
                            {t('owner.settings.storeLockedHint')}
                        </p>
                    ) : null}
                    <Field
                        label={t('owner.settings.fields.customerNotice')}
                        error={errors.customer_notice}
                    >
                        <textarea
                            className={inputClass}
                            rows={3}
                            value={data.customer_notice}
                            onChange={(e) =>
                                setData('customer_notice', e.target.value)
                            }
                            placeholder={t(
                                'owner.settings.fields.customerNoticeHint',
                            )}
                        />
                    </Field>
                </SectionCard>

                <SectionCard
                    title={t('owner.settings.sections.shipping')}
                    hint={t('owner.settings.sections.shippingHint')}
                >
                    {!can_manage_shipping ? (
                        <p className="text-sm text-public-muted">
                            {t('owner.settings.shipping.readOnly')}
                        </p>
                    ) : null}
                    <Field
                        label={t('owner.settings.fields.shippingMethod')}
                        error={errors.shipping_method}
                    >
                        <select
                            className={inputClass}
                            value={data.shipping_method}
                            disabled={!can_manage_shipping}
                            onChange={(e) =>
                                setData('shipping_method', e.target.value)
                            }
                        >
                            {shipping_methods.map((method) => (
                                <option key={method} value={method}>
                                    {methodLabel(method)}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <label className="flex items-center gap-3 text-sm text-public-fg">
                        <input
                            type="checkbox"
                            className="h-4 w-4 rounded border-public-border text-public-primary focus:ring-public-primary"
                            checked={data.shipping_active}
                            disabled={!can_manage_shipping}
                            onChange={(e) =>
                                setData('shipping_active', e.target.checked)
                            }
                        />
                        {t('owner.settings.fields.shippingActive')}
                    </label>
                    {data.shipping_method === 'fixed_price' ? (
                        <Field
                            label={t('owner.settings.fields.shippingCost')}
                            error={errors.shipping_cost_minor}
                        >
                            <input
                                type="number"
                                min={0}
                                className={inputClass}
                                value={data.shipping_cost_minor}
                                disabled={!can_manage_shipping}
                                onChange={(e) =>
                                    setData(
                                        'shipping_cost_minor',
                                        Number(e.target.value || 0),
                                    )
                                }
                                dir="ltr"
                            />
                            <p className="mt-1 text-xs text-public-muted">
                                {t('owner.settings.fields.shippingCostHint')}
                            </p>
                        </Field>
                    ) : null}
                </SectionCard>

                <SectionCard
                    title={t('owner.settings.sections.payment')}
                    hint={t('owner.settings.sections.paymentHint')}
                >
                    <label className="flex items-center gap-3 text-sm text-public-fg">
                        <input
                            type="checkbox"
                            className="h-4 w-4 rounded border-public-border text-public-primary focus:ring-public-primary"
                            checked={data.payment_card_to_card}
                            onChange={(e) =>
                                setData(
                                    'payment_card_to_card',
                                    e.target.checked,
                                )
                            }
                        />
                        {t('owner.settings.fields.paymentCard')}
                    </label>
                    <label className="flex items-center gap-3 text-sm text-public-muted">
                        <input
                            type="checkbox"
                            className="h-4 w-4 rounded border-public-border text-public-primary focus:ring-public-primary"
                            checked={false}
                            disabled
                            readOnly
                            aria-disabled="true"
                        />
                        <span>
                            {t('owner.settings.fields.paymentOnline')}
                            <span className="mt-0.5 block text-xs">
                                {t('owner.settings.fields.paymentOnlineUnavailable')}
                            </span>
                        </span>
                    </label>
                    {data.payment_card_to_card ? (
                        <div className="mt-4 space-y-3 border-t border-public-border pt-4">
                            <Field
                                label={t('owner.settings.fields.cardNumber')}
                                error={errors.card_to_card_number}
                            >
                                <input
                                    type="text"
                                    inputMode="numeric"
                                    className={inputClass}
                                    value={data.card_to_card_number}
                                    onChange={(e) =>
                                        setData(
                                            'card_to_card_number',
                                            e.target.value,
                                        )
                                    }
                                    dir="ltr"
                                    autoComplete="off"
                                    placeholder="6037••••••••••••"
                                />
                            </Field>
                            <Field
                                label={t('owner.settings.fields.cardHolder')}
                                error={errors.card_to_card_holder_name}
                            >
                                <input
                                    type="text"
                                    className={inputClass}
                                    value={data.card_to_card_holder_name}
                                    onChange={(e) =>
                                        setData(
                                            'card_to_card_holder_name',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label={t(
                                    'owner.settings.fields.cardInstructions',
                                )}
                                error={errors.card_to_card_instructions}
                            >
                                <textarea
                                    className={inputClass}
                                    rows={3}
                                    value={data.card_to_card_instructions}
                                    onChange={(e) =>
                                        setData(
                                            'card_to_card_instructions',
                                            e.target.value,
                                        )
                                    }
                                />
                                <p className="mt-1 text-xs text-public-muted">
                                    {t(
                                        'owner.settings.fields.cardInstructionsHint',
                                    )}
                                </p>
                            </Field>
                        </div>
                    ) : null}
                </SectionCard>

                <div className="flex justify-end pb-6">
                    <button
                        type="submit"
                        disabled={processing}
                        className="inline-flex min-h-10 items-center justify-center rounded-public bg-public-primary px-5 py-2.5 text-sm font-semibold text-public-primary-fg shadow-public-sm hover:bg-public-primary-hover disabled:opacity-60"
                    >
                        {processing
                            ? t('owner.settings.saving')
                            : t('owner.settings.save')}
                    </button>
                </div>
            </form>
        </OwnerLayout>
    );
}
