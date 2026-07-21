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

export default function Preview({
    template,
    canSelect,
}: PageProps<{
    template: TemplateItem;
    canSelect: boolean;
}>) {
    const { t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('templatesPage.previewTitle')}: {template.name}
                </h2>
            }
        >
            <Head title={`${t('templatesPage.previewTitle')} ${template.name}`} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="flex gap-4 text-sm">
                        <Link
                            href={route('store.templates.catalog')}
                            className="text-indigo-600 hover:underline"
                        >
                            {t('templatesPage.backToCatalog')}
                        </Link>
                    </div>

                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <p className="mb-4 text-sm text-gray-600">
                            {template.description}
                        </p>
                        <TemplateAppearancePreview
                            appearance={template.appearance}
                        />
                        {canSelect && (
                            <div className="mt-6">
                                <PrimaryButton
                                    type="button"
                                    onClick={() =>
                                        router.post(
                                            route('store.templates.assign'),
                                            { template_id: template.id },
                                        )
                                    }
                                >
                                    {t('templatesPage.selectThisTemplate')}
                                </PrimaryButton>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
