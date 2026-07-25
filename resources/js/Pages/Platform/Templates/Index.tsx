import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

type Row = {
    id: number;
    name: string;
    slug: string;
    status: string;
};

const statusBadgeClass: Record<string, string> = {
    draft: 'bg-gray-100 text-gray-800',
    published: 'bg-green-100 text-green-800',
    hidden: 'bg-amber-100 text-amber-900',
    archived: 'bg-red-100 text-red-800',
};

export default function Index({
    templates,
    status,
}: PageProps<{ templates: Row[]; status?: string }>) {
    const { enumLabel, t } = useI18n();
    const [busyKey, setBusyKey] = useState<string | null>(null);

    const canPublish = (s: string) => s === 'draft' || s === 'hidden';
    const canHide = (s: string) => s === 'published';
    const canArchive = (s: string) => s !== 'archived';

    const postAction = (
        key: string,
        url: string,
        options?: { confirm?: string },
    ) => {
        if (options?.confirm && !window.confirm(options.confirm)) {
            return;
        }
        router.post(url, {}, {
            preserveScroll: true,
            onStart: () => setBusyKey(key),
            onFinish: () => setBusyKey(null),
        });
    };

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
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.name')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.status')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.actions')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {templates.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={3}
                                                className="px-4 py-8 text-center text-gray-500"
                                            >
                                                {t('platform.templates.empty')}
                                            </td>
                                        </tr>
                                    ) : (
                                        templates.map((row) => {
                                            const busy =
                                                busyKey?.startsWith(
                                                    `${row.id}:`,
                                                ) ?? false;
                                            return (
                                                <tr key={row.id}>
                                                    <td className="px-4 py-3">
                                                        {row.name}
                                                        <div className="text-xs text-gray-500">
                                                            {row.slug}
                                                        </div>
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        <span
                                                            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                                                statusBadgeClass[
                                                                    row.status
                                                                ] ??
                                                                'bg-gray-100 text-gray-800'
                                                            }`}
                                                        >
                                                            {enumLabel(
                                                                row.status,
                                                            )}
                                                        </span>
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        <div className="flex flex-wrap gap-x-3 gap-y-1">
                                                            {canPublish(
                                                                row.status,
                                                            ) ? (
                                                                <button
                                                                    type="button"
                                                                    disabled={
                                                                        busy
                                                                    }
                                                                    className="text-indigo-600 hover:underline disabled:opacity-50"
                                                                    onClick={() =>
                                                                        postAction(
                                                                            `${row.id}:publish`,
                                                                            route(
                                                                                'platform.templates.publish',
                                                                                row.id,
                                                                            ),
                                                                        )
                                                                    }
                                                                >
                                                                    {busyKey ===
                                                                    `${row.id}:publish`
                                                                        ? t(
                                                                              'platform.templates.working',
                                                                          )
                                                                        : t(
                                                                              'common.publish',
                                                                          )}
                                                                </button>
                                                            ) : null}
                                                            {canHide(
                                                                row.status,
                                                            ) ? (
                                                                <button
                                                                    type="button"
                                                                    disabled={
                                                                        busy
                                                                    }
                                                                    className="text-indigo-600 hover:underline disabled:opacity-50"
                                                                    onClick={() =>
                                                                        postAction(
                                                                            `${row.id}:hide`,
                                                                            route(
                                                                                'platform.templates.hide',
                                                                                row.id,
                                                                            ),
                                                                        )
                                                                    }
                                                                >
                                                                    {busyKey ===
                                                                    `${row.id}:hide`
                                                                        ? t(
                                                                              'platform.templates.working',
                                                                          )
                                                                        : t(
                                                                              'common.hide',
                                                                          )}
                                                                </button>
                                                            ) : null}
                                                            {canArchive(
                                                                row.status,
                                                            ) ? (
                                                                <button
                                                                    type="button"
                                                                    disabled={
                                                                        busy
                                                                    }
                                                                    className="text-red-600 hover:underline disabled:opacity-50"
                                                                    onClick={() =>
                                                                        postAction(
                                                                            `${row.id}:archive`,
                                                                            route(
                                                                                'platform.templates.archive',
                                                                                row.id,
                                                                            ),
                                                                            {
                                                                                confirm:
                                                                                    t(
                                                                                        'platform.templates.archiveConfirm',
                                                                                    ),
                                                                            },
                                                                        )
                                                                    }
                                                                >
                                                                    {busyKey ===
                                                                    `${row.id}:archive`
                                                                        ? t(
                                                                              'platform.templates.working',
                                                                          )
                                                                        : t(
                                                                              'common.archive',
                                                                          )}
                                                                </button>
                                                            ) : null}
                                                        </div>
                                                    </td>
                                                </tr>
                                            );
                                        })
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
