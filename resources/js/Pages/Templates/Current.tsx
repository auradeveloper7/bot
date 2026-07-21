import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import TemplateAppearancePreview from '@/Components/TemplateAppearancePreview';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type TemplateItem = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    appearance: {
        layout: string;
        theme: {
            primary_color: string;
            secondary_color: string;
            background_color: string;
            text_color: string;
            font_family: string;
            border_radius: string;
        };
        header: {
            show_logo: boolean;
            show_store_name: boolean;
            style: string;
        };
        product_grid: {
            columns: number;
            show_price: boolean;
            card_style: string;
        };
    };
};

export default function Current({
    assignment,
    canSelect,
    status,
}: PageProps<{
    assignment: {
        assigned_at: string | null;
        template: TemplateItem | null;
    } | null;
    canSelect: boolean;
    status?: string;
}>) {
    const { formatDate, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('templatesPage.currentTitle')}
                </h2>
            }
        >
            <Head title={t('templatesPage.currentTitle')} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="flex gap-4 text-sm">
                        <Link
                            href={route('store.templates.catalog')}
                            className="text-indigo-600 hover:underline"
                        >
                            {t('templatesPage.catalogTitle')}
                        </Link>
                    </div>

                    {status && (
                        <div className="text-sm font-medium text-green-600">
                            {status}
                        </div>
                    )}

                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        {!assignment?.template ? (
                            <p className="text-gray-600">
                                {t('templatesPage.noTemplate')}
                                {canSelect && (
                                    <>
                                        {' '}
                                        <Link
                                            href={route(
                                                'store.templates.catalog',
                                            )}
                                            className="text-indigo-600 hover:underline"
                                        >
                                            {t('templatesPage.chooseOne')}
                                        </Link>
                                    </>
                                )}
                            </p>
                        ) : (
                            <div className="space-y-4">
                                <div>
                                    <h3 className="text-lg font-medium text-gray-900">
                                        {assignment.template.name}
                                    </h3>
                                    <p className="mt-1 text-sm text-gray-600">
                                        {assignment.template.description}
                                    </p>
                                    {assignment.assigned_at && (
                                        <p className="mt-1 text-xs text-gray-500">
                                            {t('common.assignedAt')} {formatDate(assignment.assigned_at)}
                                        </p>
                                    )}
                                    {!canSelect && (
                                        <p className="mt-2 text-sm text-amber-700">
                                            {t('templatesPage.storeAdminViewOnly')}
                                        </p>
                                    )}
                                </div>
                                <TemplateAppearancePreview
                                    appearance={assignment.template.appearance}
                                />
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
