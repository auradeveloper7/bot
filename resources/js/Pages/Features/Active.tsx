import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import PrimaryButton from '@/Components/PrimaryButton';
import { PageProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';

type FeatureItem = {
    id: number;
    name: string;
    description: string | null;
    status: string;
    assignment?: {
        is_active: boolean;
        activated_at: string | null;
    } | null;
};

export default function Active({
    features,
    canActivate,
    status,
}: PageProps<{
    features: FeatureItem[];
    canActivate: boolean;
    status?: string;
}>) {
    const { enumLabel, formatDate, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('featuresPage.activeTitle')}
                </h2>
            }
        >
            <Head title={t('featuresPage.activeTitle')} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="flex gap-4 text-sm">
                        <Link
                            href={route('store.features.catalog')}
                            className="text-indigo-600 hover:underline"
                        >
                            {t('featuresPage.catalogLink')}
                        </Link>
                    </div>

                    {status && (
                        <div className="text-sm font-medium text-green-600">
                            {status}
                        </div>
                    )}

                    <div className="space-y-4">
                        {features.length === 0 ? (
                            <div className="bg-white p-6 text-gray-600 shadow sm:rounded-lg">
                                {t('featuresPage.noActive')}
                            </div>
                        ) : (
                            features.map((feature) => (
                                <div
                                    key={feature.id}
                                    className="flex items-center justify-between gap-4 bg-white p-4 shadow sm:rounded-lg sm:p-6"
                                >
                                    <div>
                                        <h3 className="font-medium text-gray-900">
                                            {feature.name}
                                        </h3>
                                        <p className="text-sm text-gray-600">
                                            {feature.description}
                                        </p>
                                        <p className="mt-1 text-xs text-gray-500">
                                            {t('featuresPage.statusMetadata')}: {enumLabel(feature.status)}
                                            {feature.assignment?.activated_at
                                                ? ` · ${t('featuresPage.activatedAt')} ${formatDate(feature.assignment.activated_at)}`
                                                : ''}
                                        </p>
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
                                        {canActivate && (
                                            <PrimaryButton
                                                type="button"
                                                onClick={() =>
                                                    router.post(
                                                        route(
                                                            'store.features.deactivate',
                                                        ),
                                                        {
                                                            feature_id:
                                                                feature.id,
                                                        },
                                                    )
                                                }
                                            >
                                                {t('common.deactivate')}
                                            </PrimaryButton>
                                        )}
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
