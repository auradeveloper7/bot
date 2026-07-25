import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

type Row = {
    id: number;
    status: string;
    store_name: string | null;
    plan: { name: string } | null;
    starts_at: string | null;
    ends_at: string | null;
    activation_source: string | null;
};

const statusBadgeClass: Record<string, string> = {
    pending: 'bg-amber-100 text-amber-900',
    active: 'bg-green-100 text-green-800',
    suspended: 'bg-orange-100 text-orange-900',
    expired: 'bg-gray-100 text-gray-700',
    cancelled: 'bg-red-100 text-red-800',
};

export default function Index({
    subscriptions,
    status,
}: PageProps<{ subscriptions: Row[]; status?: string }>) {
    const { enumLabel, formatDate, t } = useI18n();
    const [busyId, setBusyId] = useState<number | null>(null);

    const display = (value: string | null | undefined) =>
        value && value.trim() !== '' ? value : t('common.notRecorded');

    const displayDate = (value: string | null | undefined) =>
        value ? formatDate(value) : t('common.notRecorded');

    const postActivate = (id: number, confirmKey: string) => {
        if (busyId !== null) {
            return;
        }
        if (!window.confirm(t(confirmKey))) {
            return;
        }
        router.post(
            route('platform.subscriptions.activate', id),
            {},
            {
                preserveScroll: true,
                onStart: () => setBusyId(id),
                onFinish: () => setBusyId(null),
            },
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('platform.storeSubscriptions')}
                </h2>
            }
        >
            <Head title={t('platform.storeSubscriptions')} />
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
                                            {t('common.store')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.plan')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.status')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('platform.subscriptions.startsAt')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('platform.subscriptions.endsAt')}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t(
                                                'platform.subscriptions.activationSource',
                                            )}
                                        </th>
                                        <th className="px-4 py-3 text-left">
                                            {t('common.actions')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {subscriptions.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={7}
                                                className="px-4 py-8 text-center text-gray-500"
                                            >
                                                {t(
                                                    'platform.subscriptions.empty',
                                                )}
                                            </td>
                                        </tr>
                                    ) : (
                                        subscriptions.map((row) => {
                                            const busy = busyId === row.id;
                                            return (
                                                <tr key={row.id}>
                                                    <td className="px-4 py-3">
                                                        {display(row.store_name)}
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        {display(
                                                            row.plan?.name ??
                                                                null,
                                                        )}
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
                                                        {displayDate(
                                                            row.starts_at,
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        {displayDate(
                                                            row.ends_at,
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        {row.activation_source
                                                            ? enumLabel(
                                                                  row.activation_source,
                                                              )
                                                            : t(
                                                                  'common.notRecorded',
                                                              )}
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        {row.status ===
                                                        'pending' ? (
                                                            <button
                                                                type="button"
                                                                disabled={busy}
                                                                className="text-indigo-600 hover:underline disabled:opacity-50"
                                                                onClick={() =>
                                                                    postActivate(
                                                                        row.id,
                                                                        'platform.subscriptions.activateConfirm',
                                                                    )
                                                                }
                                                            >
                                                                {busy
                                                                    ? t(
                                                                          'platform.subscriptions.working',
                                                                      )
                                                                    : t(
                                                                          'common.activate',
                                                                      )}
                                                            </button>
                                                        ) : null}
                                                        {row.status ===
                                                        'suspended' ? (
                                                            <button
                                                                type="button"
                                                                disabled={busy}
                                                                className="text-indigo-600 hover:underline disabled:opacity-50"
                                                                onClick={() =>
                                                                    postActivate(
                                                                        row.id,
                                                                        'platform.subscriptions.resumeConfirm',
                                                                    )
                                                                }
                                                            >
                                                                {busy
                                                                    ? t(
                                                                          'platform.subscriptions.working',
                                                                      )
                                                                    : t(
                                                                          'common.resume',
                                                                      )}
                                                            </button>
                                                        ) : null}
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
