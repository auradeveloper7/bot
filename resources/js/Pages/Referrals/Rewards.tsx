import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import PrimaryButton from '@/Components/PrimaryButton';
import { PageProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type RewardConfig = {
    schema_version: number;
    target: string;
    key: string;
    duration_days: number | null;
};

type Program = {
    reward_referrer: RewardConfig | null;
    reward_referred_customer: RewardConfig | null;
};

function emptyStoreReward(): RewardConfig {
    return {
        schema_version: 1,
        target: 'feature_entitlement',
        key: '',
        duration_days: null,
    };
}

function emptyCustomerReward(): RewardConfig {
    return {
        schema_version: 1,
        target: 'feature_access',
        key: '',
        duration_days: null,
    };
}

export default function Rewards({
    program,
    store_targets,
    customer_targets,
    can_manage,
    status,
}: PageProps<{
    program: Program;
    store_targets: string[];
    customer_targets: string[];
    can_manage: boolean;
    status?: string;
}>) {
    const { t } = useI18n();
    const form = useForm({
        reward_referrer: program.reward_referrer ?? emptyStoreReward(),
        reward_referred_customer:
            program.reward_referred_customer ?? emptyCustomerReward(),
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(route('store.referrals.rewards.update'));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('referrals.rewardsTitle')}
                </h2>
            }
        >
            <Head title={t('referrals.rewardsTitle')} />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-4 sm:px-6 lg:px-8">
                    <div className="flex gap-4 text-sm">
                        <Link
                            href={route('store.referrals.settings')}
                            className="text-gray-600 hover:text-gray-900"
                        >
                            {t('referrals.settings')}
                        </Link>
                        <Link
                            href={route('store.referrals.rewards')}
                            className="font-medium text-indigo-600"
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
                        className="space-y-6 bg-white p-6 shadow sm:rounded-lg"
                    >
                        {(
                            [
                                [
                                    'reward_referrer',
                                    t('referrals.referrerReward'),
                                    store_targets,
                                ],
                                [
                                    'reward_referred_customer',
                                    t('referrals.referredReward'),
                                    customer_targets,
                                ],
                            ] as const
                        ).map(([field, label, targets]) => (
                            <fieldset key={field} className="space-y-3">
                                <legend className="text-sm font-semibold">
                                    {label}
                                </legend>
                                <div>
                                    <label className="block text-sm">
                                        {t('referrals.target')}
                                    </label>
                                    <select
                                        className="mt-1 w-full rounded-md border-gray-300"
                                        disabled={!can_manage}
                                        value={form.data[field].target}
                                        onChange={(e) =>
                                            form.setData(field, {
                                                ...form.data[field],
                                                target: e.target.value,
                                            })
                                        }
                                    >
                                        {targets.map((t) => (
                                            <option key={t} value={t}>
                                                {t}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-sm">{t('common.key')}</label>
                                    <input
                                        type="text"
                                        className="mt-1 w-full rounded-md border-gray-300"
                                        disabled={!can_manage}
                                        value={form.data[field].key}
                                        onChange={(e) =>
                                            form.setData(field, {
                                                ...form.data[field],
                                                key: e.target.value,
                                            })
                                        }
                                    />
                                </div>
                                <div>
                                    <label className="block text-sm">
                                        {t('referrals.durationDays')}
                                    </label>
                                    <input
                                        type="number"
                                        min={1}
                                        className="mt-1 w-full rounded-md border-gray-300"
                                        disabled={!can_manage}
                                        value={
                                            form.data[field].duration_days ??
                                            ''
                                        }
                                        onChange={(e) =>
                                            form.setData(field, {
                                                ...form.data[field],
                                                duration_days: e.target.value
                                                    ? Number(e.target.value)
                                                    : null,
                                            })
                                        }
                                    />
                                </div>
                            </fieldset>
                        ))}
                        {can_manage && (
                            <PrimaryButton disabled={form.processing}>
                                {t('referrals.saveRewards')}
                            </PrimaryButton>
                        )}
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
