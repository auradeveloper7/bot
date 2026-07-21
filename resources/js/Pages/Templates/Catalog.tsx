import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import TemplateAppearancePreview from '@/Components/TemplateAppearancePreview';
import PrimaryButton from '@/Components/PrimaryButton';
import { PageProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';

type TemplateItem = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    preview_image_url: string | null;
    is_free: boolean;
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

export default function Catalog({
    templates,
    currentTemplateId,
    canSelect,
}: PageProps<{
    templates: TemplateItem[];
    currentTemplateId: number | null;
    canSelect: boolean;
}>) {
    const { t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('templatesPage.catalogTitle')}
                </h2>
            }
        >
            <Head title={t('templatesPage.catalogTitle')} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="flex gap-4 text-sm">
                        <Link
                            href={route('store.templates.current')}
                            className="text-indigo-600 hover:underline"
                        >
                            {t('templatesPage.currentLink')}
                        </Link>
                    </div>

                    <div className="grid gap-6 md:grid-cols-2">
                        {templates.map((template) => (
                            <div
                                key={template.id}
                                className="space-y-4 bg-white p-4 shadow sm:rounded-lg sm:p-6"
                            >
                                <div>
                                    <h3 className="text-lg font-medium text-gray-900">
                                        {template.name}
                                        {currentTemplateId === template.id && (
                                            <span className="ms-2 text-sm text-green-600">
                                                ({t('templatesPage.active')})
                                            </span>
                                        )}
                                    </h3>
                                    <p className="mt-1 text-sm text-gray-600">
                                        {template.description}
                                    </p>
                                </div>

                                <TemplateAppearancePreview
                                    appearance={template.appearance}
                                />

                                <div className="flex gap-3">
                                    <Link
                                        href={route(
                                            'store.templates.preview',
                                            template.id,
                                        )}
                                        className="text-sm text-indigo-600 hover:underline"
                                    >
                                        {t('templatesPage.previewTitle')}
                                    </Link>
                                    {canSelect && (
                                        <PrimaryButton
                                            type="button"
                                            onClick={() =>
                                                router.post(
                                                    route(
                                                        'store.templates.assign',
                                                    ),
                                                    {
                                                        template_id:
                                                            template.id,
                                                    },
                                                )
                                            }
                                        >
                                            {t('common.select')}
                                        </PrimaryButton>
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
