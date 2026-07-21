import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, router } from '@inertiajs/react';

type Row = {
    id: number;
    name: string;
    slug: string;
    status: string;
};

export default function Index({
    templates,
    status,
}: PageProps<{ templates: Row[]; status?: string }>) {
    const { enumLabel, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('common.templates')}
                </h2>
            }
        >
            <Head title={t('common.templates')} />
            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <PlatformNav />
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left">{t('common.name')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.status')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {templates.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-4 py-3">
                                            {row.name}
                                            <div className="text-xs text-gray-500">
                                                {row.slug}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">{enumLabel(row.status)}</td>
                                        <td className="px-4 py-3 space-x-2">
                                            <button
                                                type="button"
                                                className="text-indigo-600 hover:underline"
                                                onClick={() =>
                                                    router.post(
                                                        route(
                                                            'platform.templates.publish',
                                                            row.id,
                                                        ),
                                                    )
                                                }
                                            >
                                                {t('common.publish')}
                                            </button>
                                            <button
                                                type="button"
                                                className="text-indigo-600 hover:underline"
                                                onClick={() =>
                                                    router.post(
                                                        route(
                                                            'platform.templates.hide',
                                                            row.id,
                                                        ),
                                                    )
                                                }
                                            >
                                                {t('common.hide')}
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
