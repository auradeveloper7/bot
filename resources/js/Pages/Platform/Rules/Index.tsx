import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import PlatformNav from '@/Components/PlatformNav';
import PrimaryButton from '@/Components/PrimaryButton';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent, useMemo } from 'react';

type Def = {
    id: number;
    key: string;
    group: string | null;
    value_type: string;
    effective_value: unknown;
    is_hard_constraint: boolean;
    description: string | null;
};

export default function Index({
    definitions,
    status,
}: PageProps<{ definitions: Def[]; status?: string }>) {
    const { enumLabel, t } = useI18n();
    const bindable = useMemo(
        () => definitions.filter((d) => !d.is_hard_constraint),
        [definitions],
    );

    const form = useForm({
        rule_key: bindable[0]?.key ?? '',
        value: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('platform.rules.bind'));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('platform.businessRules')}
                </h2>
            }
        >
            <Head title={t('platform.businessRules')} />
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
                        className="space-y-3 bg-white p-4 shadow sm:rounded-lg"
                    >
                        <div>
                            <label className="block text-sm text-gray-600">
                                {t('platform.ruleKey')}
                            </label>
                            <select
                                className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                value={form.data.rule_key}
                                onChange={(e) =>
                                    form.setData('rule_key', e.target.value)
                                }
                                disabled={form.processing || bindable.length === 0}
                            >
                                {bindable.map((d) => (
                                    <option key={d.id} value={d.key}>
                                        {d.key}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                className="mt-1"
                                message={form.errors.rule_key}
                            />
                        </div>
                        <div>
                            <label className="block text-sm text-gray-600">
                                {t('platform.platformValue')}
                            </label>
                            <input
                                className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                value={form.data.value}
                                onChange={(e) =>
                                    form.setData('value', e.target.value)
                                }
                                placeholder='e.g. true, 14, ["a","b"]'
                                required
                                disabled={form.processing}
                            />
                            <InputError
                                className="mt-1"
                                message={form.errors.value}
                            />
                        </div>
                        <PrimaryButton
                            disabled={form.processing || bindable.length === 0}
                        >
                            {t('platform.bindPlatformValue')}
                        </PrimaryButton>
                    </form>
                    <div className="overflow-hidden bg-white shadow sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-4 py-3 text-left">{t('common.key')}</th>
                                    <th className="px-4 py-3 text-left">{t('common.type')}</th>
                                    <th className="px-4 py-3 text-left">
                                        {t('platform.effective')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {definitions.map((d) => (
                                    <tr key={d.id}>
                                        <td className="px-4 py-3">
                                            {d.key}
                                            {d.is_hard_constraint && (
                                                <span className="ml-2 text-xs text-amber-700">
                                                    ({t('platform.hard')})
                                                </span>
                                            )}
                                            <div className="text-xs text-gray-500">
                                                {d.group}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {enumLabel(d.value_type)}
                                        </td>
                                        <td className="px-4 py-3 font-mono text-xs">
                                            {JSON.stringify(d.effective_value)}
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
