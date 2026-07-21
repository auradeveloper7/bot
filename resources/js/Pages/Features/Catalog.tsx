import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import PrimaryButton from '@/Components/PrimaryButton';
import { PageProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';

type FeatureItem = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    status: string;
    owner_activatable: boolean;
    category?: { name: string } | null;
    assignment?: { is_active: boolean } | null;
    configuration: {
        ui: { icon: string; badge_label: string | null };
        tags: string[];
    };
};

export default function Catalog({
    features,
    canActivate,
}: PageProps<{
    features: FeatureItem[];
    canActivate: boolean;
}>) {
    const { enumLabel, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('featuresPage.catalogTitle')}
                </h2>
            }
        >
            <Head title={t('featuresPage.catalogTitle')} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="flex gap-4 text-sm">
                        <Link
                            href={route('store.features.active')}
                            className="text-indigo-600 hover:underline"
                        >
                            {t('featuresPage.activeLink')}
                        </Link>
                    </div>

                    <div className="grid gap-4 md:grid-cols-2">
                        {features.map((feature) => (
                            <div
                                key={feature.id}
                                className="space-y-3 bg-white p-4 shadow sm:rounded-lg sm:p-6"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <h3 className="text-lg font-medium text-gray-900">
                                            {feature.name}
                                        </h3>
                                        <p className="text-xs uppercase tracking-wide text-gray-500">
                                            {feature.category?.name} ·{' '}
                                            {enumLabel(feature.status)}
                                        </p>
                                    </div>
                                    {feature.configuration.ui.badge_label && (
                                        <span className="rounded bg-gray-100 px-2 py-1 text-xs text-gray-700">
                                            {feature.configuration.ui.badge_label}
                                        </span>
                                    )}
                                </div>
                                <p className="text-sm text-gray-600">
                                    {feature.description}
                                </p>
                                <div className="flex flex-wrap gap-2">
                                    {feature.configuration.tags.map((tag) => (
                                        <span
                                            key={tag}
                                            className="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600"
                                        >
                                            {tag}
                                        </span>
                                    ))}
                                </div>
                                <div className="flex items-center gap-3">
                                    <Link
                                        href={route(
                                            'store.features.show',
                                            feature.id,
                                        )}
                                        className="text-sm text-indigo-600 hover:underline"
                                    >
                                        {t('common.details')}
                                    </Link>
                                    {canActivate &&
                                        feature.owner_activatable &&
                                        !feature.assignment?.is_active && (
                                            <PrimaryButton
                                                type="button"
                                                onClick={() =>
                                                    router.post(
                                                        route(
                                                            'store.features.activate',
                                                        ),
                                                        {
                                                            feature_id:
                                                                feature.id,
                                                        },
                                                    )
                                                }
                                            >
                                                {t('common.activate')}
                                            </PrimaryButton>
                                        )}
                                    {feature.assignment?.is_active && (
                                        <span className="text-sm text-green-600">
                                            {t('common.active')}
                                        </span>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
