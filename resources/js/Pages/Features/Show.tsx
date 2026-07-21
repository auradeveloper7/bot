import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import PrimaryButton from '@/Components/PrimaryButton';
import { PageProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';

type FeatureItem = {
    id: number;
    name: string;
    slug: string;
    key: string;
    description: string | null;
    status: string;
    owner_activatable: boolean;
    category?: { name: string; slug: string } | null;
    configuration: {
        ui: { icon: string; badge_label: string | null };
        flags: { requires_wizard: boolean };
        tags: string[];
        default_settings: Record<string, string | number | boolean>;
    };
    assignment?: { is_active: boolean; activated_at: string | null } | null;
};

export default function Show({
    feature,
    canActivate,
}: PageProps<{
    feature: FeatureItem;
    canActivate: boolean;
}>) {
    const { enumLabel, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {feature.name}
                </h2>
            }
        >
            <Head title={feature.name} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="flex gap-4 text-sm">
                        <Link
                            href={route('store.features.catalog')}
                            className="text-indigo-600 hover:underline"
                        >
                            {t('featuresPage.backToCatalog')}
                        </Link>
                    </div>

                    <div className="space-y-4 bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <p className="text-sm text-gray-600">
                            {feature.description}
                        </p>
                        <dl className="grid gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt className="text-gray-500">{t('common.key')}</dt>
                                <dd className="font-medium text-gray-900">
                                    {feature.key}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-gray-500">{t('common.status')}</dt>
                                <dd className="font-medium text-gray-900">
                                    {enumLabel(feature.status)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-gray-500">{t('common.category')}</dt>
                                <dd className="font-medium text-gray-900">
                                    {feature.category?.name ?? '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-gray-500">{t('featuresPage.icon')}</dt>
                                <dd className="font-medium text-gray-900">
                                    {feature.configuration.ui.icon}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-gray-500">{t('featuresPage.requiresWizard')}</dt>
                                <dd className="font-medium text-gray-900">
                                    {feature.configuration.flags.requires_wizard
                                        ? t('common.yes')
                                        : t('common.no')}
                                </dd>
                            </div>
                        </dl>

                        {canActivate &&
                            feature.owner_activatable &&
                            !feature.assignment?.is_active && (
                                <PrimaryButton
                                    type="button"
                                    onClick={() =>
                                        router.post(
                                            route('store.features.activate'),
                                            { feature_id: feature.id },
                                        )
                                    }
                                >
                                    {t('featuresPage.activateFeature')}
                                </PrimaryButton>
                            )}

                        {!feature.owner_activatable && (
                            <p className="text-sm text-amber-700">
                                {t('featuresPage.notImplemented', { status: enumLabel(feature.status) })}
                            </p>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
