import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import PrimaryButton from '@/Components/PrimaryButton';
import { PageProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

export default function Apply({
    store,
    my_code,
    program_enabled,
    program_description,
    status,
}: PageProps<{
    store: { id: number; name: string; slug: string };
    my_code: { code: string };
    program_enabled: boolean;
    program_description: string | null;
    status?: string;
}>) {
    const { errorMessage, t } = useI18n();
    const form = useForm({ code: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('customer.referrals.apply', store.id));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('common.referrals')} - {store.name}
                </h2>
            }
        >
            <Head title={t('common.referrals')} />
            <div className="py-12">
                <div className="mx-auto max-w-lg space-y-6 sm:px-6 lg:px-8">
                    <Link
                        href={route('customer.rewards.index', store.id)}
                        className="text-sm text-gray-600 hover:text-gray-900"
                    >
                        {t('referrals.myRewardsTitle')}
                    </Link>
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        <p className="text-sm text-gray-600">{t('referrals.yourCode')}</p>
                        <p className="mt-1 font-mono text-lg tracking-wide">
                            {my_code.code}
                        </p>
                        {program_description && (
                            <p className="mt-3 text-sm text-gray-600">
                                {program_description}
                            </p>
                        )}
                        {!program_enabled && (
                            <p className="mt-3 text-sm text-amber-700">
                                {t('referrals.programDisabled')}
                            </p>
                        )}
                    </div>
                    <form
                        onSubmit={submit}
                        className="space-y-4 bg-white p-6 shadow sm:rounded-lg"
                    >
                        <div>
                            <label className="block text-sm font-medium">
                                {t('referrals.enterReferralCode')}
                            </label>
                            <input
                                type="text"
                                className="mt-1 w-full rounded-md border-gray-300 uppercase"
                                value={form.data.code}
                                onChange={(e) =>
                                    form.setData('code', e.target.value)
                                }
                            />
                            {form.errors.code && (
                                <p className="mt-1 text-sm text-red-600">
                                    {errorMessage(form.errors.code)}
                                </p>
                            )}
                        </div>
                        <PrimaryButton disabled={form.processing}>
                            {t('referrals.applyCode')}
                        </PrimaryButton>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
