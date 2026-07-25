import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import InputError from '@/Components/InputError';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type FeatureOpt = { key: string; name: string };

type PlanPayload = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    billing_period: string;
    price_minor: number;
    currency: string;
    trial_days: number;
    sort_order: number;
    status: string;
    configuration: {
        schema_version?: number;
        feature_keys?: string[];
        rule_keys?: string[];
    } | null;
};

type Props = PageProps<{
    plan: PlanPayload | null;
    features: FeatureOpt[];
    billing_periods: string[];
    status?: string;
}>;

const inputClass =
    'mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';

export default function Form({ plan, features, billing_periods }: Props) {
    const { enumLabel, t } = useI18n();
    const isEdit = plan !== null;
    const config = plan?.configuration ?? {};
    const selectedFeatures = Array.isArray(config.feature_keys)
        ? config.feature_keys
        : [];
    const ruleKeys = Array.isArray(config.rule_keys) ? config.rule_keys : [];

    const form = useForm({
        name: plan?.name ?? '',
        slug: plan?.slug ?? '',
        description: plan?.description ?? '',
        billing_period: plan?.billing_period ?? billing_periods[0] ?? 'monthly',
        price_minor: plan?.price_minor ?? 0,
        currency: plan?.currency ?? 'IRR',
        trial_days: plan?.trial_days ?? 0,
        sort_order: plan?.sort_order ?? 0,
        feature_keys: selectedFeatures as string[],
        rule_keys: ruleKeys as string[],
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (isEdit) {
            form.post(route('platform.plans.update', plan.id), {
                preserveScroll: true,
            });
        } else {
            form.post(route('platform.plans.store'), {
                preserveScroll: true,
            });
        }
    };

    const toggleFeature = (key: string) => {
        const current = form.data.feature_keys;
        form.setData(
            'feature_keys',
            current.includes(key)
                ? current.filter((item) => item !== key)
                : [...current, key],
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {isEdit
                        ? t('platform.plans.editTitle')
                        : t('platform.plans.createTitle')}
                </h2>
            }
        >
            <Head
                title={
                    isEdit
                        ? t('platform.plans.editTitle')
                        : t('platform.plans.createTitle')
                }
            />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    <PlatformNav />

                    <form
                        onSubmit={submit}
                        className="space-y-5 rounded-lg bg-white p-5 shadow sm:p-6"
                    >
                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                {t('platform.plans.fields.name')}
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

                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                {t('platform.plans.fields.slug')}
                            </label>
                            <input
                                className={inputClass}
                                value={form.data.slug}
                                onChange={(e) =>
                                    form.setData('slug', e.target.value)
                                }
                                dir="ltr"
                                placeholder={t(
                                    'platform.plans.fields.slugHint',
                                )}
                            />
                            <InputError
                                message={form.errors.slug}
                                className="mt-1"
                            />
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                {t('platform.plans.fields.description')}
                            </label>
                            <textarea
                                className={inputClass}
                                rows={3}
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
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
                                    {t('platform.plans.fields.billingPeriod')}
                                </label>
                                <select
                                    className={inputClass}
                                    value={form.data.billing_period}
                                    onChange={(e) =>
                                        form.setData(
                                            'billing_period',
                                            e.target.value,
                                        )
                                    }
                                >
                                    {billing_periods.map((period) => (
                                        <option key={period} value={period}>
                                            {enumLabel(period)}
                                        </option>
                                    ))}
                                </select>
                                <InputError
                                    message={form.errors.billing_period}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700">
                                    {t('platform.plans.fields.trialDays')}
                                </label>
                                <input
                                    type="number"
                                    min={0}
                                    className={inputClass}
                                    value={form.data.trial_days}
                                    onChange={(e) =>
                                        form.setData(
                                            'trial_days',
                                            Number(e.target.value || 0),
                                        )
                                    }
                                    dir="ltr"
                                />
                                <InputError
                                    message={form.errors.trial_days}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label className="block text-sm font-medium text-gray-700">
                                    {t('platform.plans.fields.priceMinor')}
                                </label>
                                <input
                                    type="number"
                                    min={0}
                                    className={inputClass}
                                    value={form.data.price_minor}
                                    onChange={(e) =>
                                        form.setData(
                                            'price_minor',
                                            Number(e.target.value || 0),
                                        )
                                    }
                                    dir="ltr"
                                />
                                <p className="mt-1 text-xs text-gray-500">
                                    {t('platform.plans.fields.priceMinorHint')}
                                </p>
                                <InputError
                                    message={form.errors.price_minor}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700">
                                    {t('platform.plans.fields.currency')}
                                </label>
                                <input
                                    className={inputClass}
                                    value={form.data.currency}
                                    onChange={(e) =>
                                        form.setData(
                                            'currency',
                                            e.target.value.toUpperCase(),
                                        )
                                    }
                                    dir="ltr"
                                    maxLength={3}
                                />
                                <InputError
                                    message={form.errors.currency}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                {t('platform.plans.fields.sortOrder')}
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

                        <div>
                            <p className="mb-2 text-sm font-medium text-gray-700">
                                {t('platform.plans.fields.featureKeys')}
                            </p>
                            <p className="mb-3 text-xs text-gray-500">
                                {t('platform.plans.fields.featureKeysHint')}
                            </p>
                            {features.length === 0 ? (
                                <p className="text-sm text-gray-500">
                                    {t('platform.plans.noFeatures')}
                                </p>
                            ) : (
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {features.map((feature) => (
                                        <label
                                            key={feature.key}
                                            className="flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm"
                                        >
                                            <input
                                                type="checkbox"
                                                checked={form.data.feature_keys.includes(
                                                    feature.key,
                                                )}
                                                onChange={() =>
                                                    toggleFeature(feature.key)
                                                }
                                            />
                                            <span>
                                                {feature.name}
                                                <span className="ms-1 text-xs text-gray-400">
                                                    ({feature.key})
                                                </span>
                                            </span>
                                        </label>
                                    ))}
                                </div>
                            )}
                            <InputError
                                message={
                                    form.errors.feature_keys ||
                                    (
                                        form.errors as Record<
                                            string,
                                            string | undefined
                                        >
                                    ).configuration
                                }
                                className="mt-1"
                            />
                        </div>

                        <div className="flex flex-wrap items-center justify-end gap-3 border-t border-gray-100 pt-4">
                            <Link
                                href={route('platform.plans.index')}
                                className="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                            >
                                {t('common.cancel')}
                            </Link>
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-60"
                            >
                                {form.processing
                                    ? t('platform.plans.saving')
                                    : isEdit
                                      ? t('platform.plans.saveChanges')
                                      : t('platform.plans.createSubmit')}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
