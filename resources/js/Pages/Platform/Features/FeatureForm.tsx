import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import InputError from '@/Components/InputError';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type CategoryOpt = { id: number; name: string; slug: string };

type FeaturePayload = {
    id: number;
    name: string;
    slug: string;
    key: string;
    description: string | null;
    status: string;
    is_visible: boolean;
    sort_order: number;
    category?: { id: number; name: string } | null;
    configuration?: {
        ui?: { icon?: string; badge_label?: string | null };
        flags?: { requires_wizard?: boolean };
        tags?: string[];
    } | null;
};

type Props = PageProps<{
    feature: FeaturePayload | null;
    categories: CategoryOpt[];
    statuses: string[];
    icons: string[];
    status?: string;
}>;

const inputClass =
    'mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';

export default function FeatureForm({
    feature,
    categories,
    statuses,
    icons,
}: Props) {
    const { enumLabel, t } = useI18n();
    const isEdit = feature !== null;
    const config = feature?.configuration ?? {};
    const [tagsText, setTagsText] = useState(
        Array.isArray(config.tags) ? config.tags.join(', ') : '',
    );

    const form = useForm({
        feature_category_id:
            feature?.category?.id ?? categories[0]?.id ?? ('' as number | ''),
        name: feature?.name ?? '',
        slug: feature?.slug ?? '',
        key: feature?.key ?? '',
        description: feature?.description ?? '',
        status: feature?.status ?? statuses[0] ?? 'free',
        is_visible: feature?.is_visible ?? true,
        sort_order: feature?.sort_order ?? 0,
        icon: config.ui?.icon ?? icons[0] ?? 'spark',
        badge_label: config.ui?.badge_label ?? '',
        requires_wizard: config.flags?.requires_wizard ?? false,
        tags: (Array.isArray(config.tags) ? config.tags : []) as string[],
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const tags = tagsText
            .split(',')
            .map((tag) => tag.trim())
            .filter(Boolean);
        form.transform((data) => ({
            ...data,
            tags,
            feature_category_id: Number(data.feature_category_id),
        }));
        if (isEdit) {
            form.post(route('platform.features.update', feature.id), {
                preserveScroll: true,
            });
        } else {
            form.post(route('platform.features.store'), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {isEdit
                        ? t('platform.features.editTitle')
                        : t('platform.features.createTitle')}
                </h2>
            }
        >
            <Head
                title={
                    isEdit
                        ? t('platform.features.editTitle')
                        : t('platform.features.createTitle')
                }
            />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    <PlatformNav />

                    {categories.length === 0 ? (
                        <div className="rounded-md bg-amber-50 p-4 text-sm text-amber-900">
                            {t('platform.features.needCategory')}{' '}
                            <Link
                                href={route(
                                    'platform.features.categories.create',
                                )}
                                className="font-medium underline"
                            >
                                {t('platform.features.createCategory')}
                            </Link>
                        </div>
                    ) : (
                        <form
                            onSubmit={submit}
                            className="space-y-5 rounded-lg bg-white p-5 shadow sm:p-6"
                        >
                            <div>
                                <label className="block text-sm font-medium text-gray-700">
                                    {t('platform.features.fields.category')}
                                </label>
                                <select
                                    className={inputClass}
                                    value={form.data.feature_category_id}
                                    onChange={(e) =>
                                        form.setData(
                                            'feature_category_id',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                >
                                    {categories.map((category) => (
                                        <option
                                            key={category.id}
                                            value={category.id}
                                        >
                                            {category.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError
                                    message={form.errors.feature_category_id}
                                    className="mt-1"
                                />
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700">
                                    {t('platform.features.fields.name')}
                                </label>
                                <input
                                    className={inputClass}
                                    value={form.data.name}
                                    onChange={(e) =>
                                        form.setData('name', e.target.value)
                                    }
                                    required
                                />
                                <InputError
                                    message={form.errors.name}
                                    className="mt-1"
                                />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">
                                        {t('platform.features.fields.key')}
                                    </label>
                                    <input
                                        className={inputClass}
                                        value={form.data.key}
                                        onChange={(e) =>
                                            form.setData('key', e.target.value)
                                        }
                                        dir="ltr"
                                        required={!isEdit}
                                        disabled={isEdit}
                                        readOnly={isEdit}
                                    />
                                    {isEdit ? (
                                        <p className="mt-1 text-xs text-gray-500">
                                            {t(
                                                'platform.features.fields.keyImmutable',
                                            )}
                                        </p>
                                    ) : null}
                                    <InputError
                                        message={form.errors.key}
                                        className="mt-1"
                                    />
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">
                                        {t('platform.features.fields.slug')}
                                    </label>
                                    <input
                                        className={inputClass}
                                        value={form.data.slug}
                                        onChange={(e) =>
                                            form.setData('slug', e.target.value)
                                        }
                                        dir="ltr"
                                        placeholder={t(
                                            'platform.features.fields.slugHint',
                                        )}
                                    />
                                    <InputError
                                        message={form.errors.slug}
                                        className="mt-1"
                                    />
                                </div>
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700">
                                    {t('platform.features.fields.description')}
                                </label>
                                <textarea
                                    className={inputClass}
                                    rows={3}
                                    value={form.data.description}
                                    onChange={(e) =>
                                        form.setData(
                                            'description',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={form.errors.description}
                                    className="mt-1"
                                />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">
                                        {t('platform.features.fields.status')}
                                    </label>
                                    <select
                                        className={inputClass}
                                        value={form.data.status}
                                        onChange={(e) =>
                                            form.setData(
                                                'status',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        {statuses.map((status) => (
                                            <option key={status} value={status}>
                                                {enumLabel(status)}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={form.errors.status}
                                        className="mt-1"
                                    />
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">
                                        {t('platform.features.fields.sortOrder')}
                                    </label>
                                    <input
                                        type="number"
                                        min={0}
                                        className={inputClass}
                                        value={form.data.sort_order}
                                        onChange={(e) =>
                                            form.setData(
                                                'sort_order',
                                                Number(e.target.value || 0),
                                            )
                                        }
                                        dir="ltr"
                                    />
                                    <InputError
                                        message={form.errors.sort_order}
                                        className="mt-1"
                                    />
                                </div>
                            </div>

                            <label className="flex items-center gap-2 text-sm text-gray-700">
                                <input
                                    type="checkbox"
                                    checked={form.data.is_visible}
                                    onChange={(e) =>
                                        form.setData(
                                            'is_visible',
                                            e.target.checked,
                                        )
                                    }
                                />
                                {t('platform.features.fields.isVisible')}
                            </label>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">
                                        {t('platform.features.fields.icon')}
                                    </label>
                                    <select
                                        className={inputClass}
                                        value={form.data.icon}
                                        onChange={(e) =>
                                            form.setData('icon', e.target.value)
                                        }
                                    >
                                        {icons.map((icon) => (
                                            <option key={icon} value={icon}>
                                                {icon}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={form.errors.icon}
                                        className="mt-1"
                                    />
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">
                                        {t(
                                            'platform.features.fields.badgeLabel',
                                        )}
                                    </label>
                                    <input
                                        className={inputClass}
                                        value={form.data.badge_label}
                                        onChange={(e) =>
                                            form.setData(
                                                'badge_label',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={form.errors.badge_label}
                                        className="mt-1"
                                    />
                                </div>
                            </div>

                            <label className="flex items-center gap-2 text-sm text-gray-700">
                                <input
                                    type="checkbox"
                                    checked={form.data.requires_wizard}
                                    onChange={(e) =>
                                        form.setData(
                                            'requires_wizard',
                                            e.target.checked,
                                        )
                                    }
                                />
                                {t('platform.features.fields.requiresWizard')}
                            </label>

                            <div>
                                <label className="block text-sm font-medium text-gray-700">
                                    {t('platform.features.fields.tags')}
                                </label>
                                <input
                                    className={inputClass}
                                    value={tagsText}
                                    onChange={(e) =>
                                        setTagsText(e.target.value)
                                    }
                                    dir="ltr"
                                    placeholder={t(
                                        'platform.features.fields.tagsHint',
                                    )}
                                />
                                <InputError
                                    message={form.errors.tags}
                                    className="mt-1"
                                />
                            </div>

                            <InputError
                                message={
                                    (
                                        form.errors as Record<
                                            string,
                                            string | undefined
                                        >
                                    ).configuration
                                }
                                className="mt-1"
                            />

                            <div className="flex flex-wrap items-center justify-end gap-3 border-t border-gray-100 pt-4">
                                <Link
                                    href={route('platform.features.index')}
                                    className="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                                >
                                    {t('common.cancel')}
                                </Link>
                                <button
                                    type="submit"
                                    disabled={
                                        form.processing || categories.length === 0
                                    }
                                    className="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-60"
                                >
                                    {form.processing
                                        ? t('platform.features.saving')
                                        : isEdit
                                          ? t('platform.features.saveChanges')
                                          : t('platform.features.createSubmit')}
                                </button>
                            </div>
                        </form>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
