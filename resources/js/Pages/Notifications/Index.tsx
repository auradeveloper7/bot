import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import PrimaryButton from '@/Components/PrimaryButton';
import { PageProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';

type NotificationRow = {
    id: string;
    title: string;
    message: string;
    category: string;
    action_url: string | null;
    read_at: string | null;
    created_at: string | null;
};

export default function Index({
    notifications,
    unread_count,
    status,
}: PageProps<{
    notifications: NotificationRow[];
    unread_count: number;
    status?: string;
}>) {
    const { enumLabel, formatDate, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('notifications.title')}
                </h2>
            }
        >
            <Head title={t('notifications.title')} />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-4 sm:px-6 lg:px-8">
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <div className="flex items-center justify-between">
                        <p className="text-sm text-gray-600">
                            {t('notifications.unread')}: {unread_count}
                        </p>
                        {unread_count > 0 && (
                            <PrimaryButton
                                onClick={() =>
                                    router.post(route('notifications.read-all'))
                                }
                            >
                                {t('notifications.markAllRead')}
                            </PrimaryButton>
                        )}
                    </div>
                    <div className="divide-y divide-gray-100 overflow-hidden bg-white shadow sm:rounded-lg">
                        {notifications.length === 0 && (
                            <p className="px-4 py-8 text-center text-sm text-gray-500">
                                {t('notifications.noNotifications')}
                            </p>
                        )}
                        {notifications.map((row) => (
                            <div
                                key={row.id}
                                className={`px-4 py-4 ${row.read_at ? 'bg-white' : 'bg-indigo-50/40'}`}
                            >
                                <div className="flex items-start justify-between gap-4">
                                    <div>
                                        <p className="text-sm font-medium text-gray-900">
                                            {row.title}
                                        </p>
                                        <p className="mt-1 text-sm text-gray-600">
                                            {row.message}
                                        </p>
                                        <p className="mt-1 text-xs text-gray-400">
                                            {enumLabel(row.category)}
                                            {row.created_at
                                                ? ` · ${formatDate(row.created_at)}`
                                                : ''}
                                        </p>
                                        {row.action_url && (
                                            <Link
                                                href={row.action_url}
                                                className="mt-2 inline-block text-sm text-indigo-600 hover:text-indigo-800"
                                            >
                                                {t('common.open')}
                                            </Link>
                                        )}
                                    </div>
                                    {!row.read_at && (
                                        <button
                                            type="button"
                                            className="shrink-0 text-sm text-gray-600 hover:text-gray-900"
                                            onClick={() =>
                                                router.post(
                                                    route(
                                                        'notifications.read',
                                                        row.id,
                                                    ),
                                                )
                                            }
                                        >
                                            {t('notifications.markRead')}
                                        </button>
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
