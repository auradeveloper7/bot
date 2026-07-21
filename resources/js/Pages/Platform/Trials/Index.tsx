import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PlatformNav from '@/Components/PlatformNav';
import PrimaryButton from '@/Components/PrimaryButton';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Row = {
    id: number;
    status: string;
    store_id: number;
    store_name: string | null;
};

export default function Index({
    trials,
    status,
}: PageProps<{ trials: Row[]; status?: string }>) {
    const { enumLabel, t } = useI18n();
    const form = useForm({ store_id: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('platform.trials.reset-eligibility'));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('platform.storeTrials')}
                </h2>
            }
        >
            <Head title={t('platform.storeTrials')} />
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
                                {t('platform.resetTrialEligibility')} (ID)
                            </label>
                            <input
                                type="number"
                                className="mt-1 rounded-md border-gray-300 text-sm"
                                value={form.data.store_id}
                                onChange={(e) =>
                                    form.setData('store_id', e.target.value)
                                }
                                required
                            />
                        </div>
                        <PrimaryButton disabled={form.processing}>
                            {t('common.reset')}
                        </PrimaryButton>
                    </form>
                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left">ID</th>
                                    <th className="px-4 py-3 text-left">{t('common.store')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.status')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {trials.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-4 py-3">{row.id}</td>
                                        <td className="px-4 py-3">
                                            {row.store_name} (#{row.store_id})
                                        </td>
                                        <td className="px-4 py-3">{enumLabel(row.status)}</td>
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
