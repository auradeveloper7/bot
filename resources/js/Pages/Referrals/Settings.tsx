import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import PrimaryButton from '@/Components/PrimaryButton';
import { PageProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Program = {
    enabled: boolean;
    allow_self_referral: boolean;
    description: string | null;
};

export default function Settings({
    program,
    can_manage,
    status,
}: PageProps<{
    program: Program;
    can_manage: boolean;
    status?: string;
}>) {
    const { t } = useI18n();
    const form = useForm({
        enabled: program.enabled,
        allow_self_referral: program.allow_self_referral,
        description: program.description ?? '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(route('store.referrals.settings.update'));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('referrals.settingsTitle')}
                </h2>
            }
        >
            <Head title={t('referrals.settingsTitle')} />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-4 sm:px-6 lg:px-8">
                    <div className="flex gap-4 text-sm">
                        <Link
                            href={route('store.referrals.settings')}
                            className="font-medium text-indigo-600"
                        >
                            {t('referrals.settings')}
                        </Link>
                        <Link
                            href={route('store.referrals.rewards')}
                            className="text-gray-600 hover:text-gray-900"
                        >
                            {t('referrals.rewards')}
                        </Link>
                        <Link
                            href={route('store.referrals.history')}
                            className="text-gray-600 hover:text-gray-900"
                        >
                            {t('referrals.history')}
                        </Link>
                    </div>
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <form
                        onSubmit={submit}
                        className="space-y-4 bg-white p-6 shadow sm:rounded-lg"
                    >
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.enabled}
                                disabled={!can_manage}
                                onChange={(e) =>
                                    form.setData('enabled', e.target.checked)
                                }
                            />
                            {t('referrals.enabled')}
                        </label>
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.allow_self_referral}
                                disabled={!can_manage}
                                onChange={(e) =>
                                    form.setData(
                                        'allow_self_referral',
                                        e.target.checked,
                                    )
                                }
                            />
                            {t('referrals.allowSelfReferral')}
                        </label>
                        <div>
                            <label className="block text-sm font-medium">
                                {t('common.description')}
                            </label>
                            <textarea
                                className="mt-1 w-full rounded-md border-gray-300"
                                rows={3}
                                disabled={!can_manage}
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                            />
                        </div>
                        {can_manage && (
                            <PrimaryButton disabled={form.processing}>
                                {t('common.save')}
                            </PrimaryButton>
                        )}
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
