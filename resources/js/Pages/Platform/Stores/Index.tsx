import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type StoreRow = {
    id: number;
    name: string;
    slug: string;
    status: string;
    owner_email: string | null;
};

export default function Index({
    stores,
}: PageProps<{ stores: StoreRow[] }>) {
    const { enumLabel, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('platform.stores')}
                </h2>
            }
        >
            <Head title={t('platform.stores')} />
            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <PlatformNav />
                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left">{t('common.name')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.status')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.owner')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {stores.map((store) => (
                                    <tr key={store.id}>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={route(
                                                    'platform.stores.show',
                                                    store.id,
                                                )}
                                                className="text-indigo-600 hover:underline"
                                            >
                                                {store.name}
                                            </Link>
                                            <div className="text-xs text-gray-500">
                                                {store.slug}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {enumLabel(store.status)}
                                        </td>
                                        <td className="px-4 py-3">
                                            {store.owner_email ?? '—'}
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
