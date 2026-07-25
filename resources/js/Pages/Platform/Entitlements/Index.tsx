import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import PlatformNav from '@/Components/PlatformNav';
import PrimaryButton from '@/Components/PrimaryButton';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Row = {
    id: number;
    entitlement_key: string;
    type: string;
    status: string;
    store_name: string | null;
};

export default function Index({
    entitlements,
    features,
    stores,
    status,
}: PageProps<{
    entitlements: Row[];
    features: { id: number; name: string; key: string }[];
    stores: { id: number; name: string }[];
    status?: string;
}>) {
    const { enumLabel, t } = useI18n();
    const form = useForm({
        store_id: stores[0]?.id?.toString() ?? '',
        feature_id: features[0]?.id?.toString() ?? '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (form.processing) {
            return;
        }
        form.post(route('platform.entitlements.gift'));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('platform.storeEntitlements')}
                </h2>
            }
        >
            <Head title={t('platform.storeEntitlements')} />
            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <PlatformNav />
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <form
                        onSubmit={submit}
                        className="flex flex-wrap items-end gap-3 bg-white p-4 shadow sm:rounded-lg"
                    >
                        <div>
                            <label className="block text-sm text-gray-600">
                                {t('common.store')}
                            </label>
                            <select
                                className="mt-1 rounded-md border-gray-300 text-sm"
                                value={form.data.store_id}
                                onChange={(e) =>
                                    form.setData('store_id', e.target.value)
                                }
                                disabled={form.processing}
                            >
                                {stores.map((s) => (
                                    <option key={s.id} value={s.id}>
                                        {s.name}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                className="mt-1"
                                message={form.errors.store_id}
                            />
                        </div>
                        <div>
                            <label className="block text-sm text-gray-600">
                                {t('common.feature')}
                            </label>
                            <select
                                className="mt-1 rounded-md border-gray-300 text-sm"
                                value={form.data.feature_id}
                                onChange={(e) =>
                                    form.setData('feature_id', e.target.value)
                                }
                                disabled={form.processing}
                            >
                                {features.map((f) => (
                                    <option key={f.id} value={f.id}>
                                        {f.name}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                className="mt-1"
                                message={form.errors.feature_id}
                            />
                        </div>
                        <PrimaryButton disabled={form.processing}>
                            {t('platform.giftEntitlement')}
                        </PrimaryButton>
                    </form>
                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left">{t('common.key')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.store')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.type')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.status')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {entitlements.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-4 py-3">
                                            {row.entitlement_key}
                                        </td>
                                        <td className="px-4 py-3">
                                            {row.store_name}
                                        </td>
                                        <td className="px-4 py-3">{enumLabel(row.type)}</td>
                                        <td className="px-4 py-3">
                                            {enumLabel(row.status)}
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
