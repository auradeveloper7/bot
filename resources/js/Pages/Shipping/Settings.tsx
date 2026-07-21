import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import PrimaryButton from '@/Components/PrimaryButton';
import { PageProps } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Profile = {
    method: string;
    fixed_amount_minor: number;
    currency: string;
    requires_customer_address: boolean;
    description: string | null;
    is_active: boolean;
} | null;

export default function Settings({
    store,
    profile,
    methods,
    status,
}: PageProps<{
    store: { default_currency: string | null };
    profile: Profile;
    methods: string[];
    status?: string;
}>) {
    const { enumLabel, formatCurrency, t } = useI18n();
    const form = useForm({
        method: profile?.method ?? 'fixed_price',
        fixed_amount_minor: profile?.fixed_amount_minor ?? 0,
        currency: profile?.currency ?? store.default_currency ?? 'IRR',
        requires_customer_address: profile?.requires_customer_address ?? true,
        description: profile?.description ?? '',
        is_active: profile?.is_active ?? true,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(route('store.shipping.update'));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('shipping.settingsTitle')}
                </h2>
            }
        >
            <Head title={t('shipping.settingsTitle')} />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <form
                        onSubmit={submit}
                        className="space-y-4 bg-white p-6 shadow sm:rounded-lg"
                    >
                        <div>
                            <label className="block text-sm font-medium">
                                {t('common.method')}
                            </label>
                            <select
                                className="mt-1 w-full rounded-md border-gray-300"
                                value={form.data.method}
                                onChange={(e) =>
                                    form.setData('method', e.target.value)
                                }
                            >
                                {methods.map((m) => (
                                    <option key={m} value={m}>
                                        {enumLabel(m)}
                                    </option>
                                ))}
                            </select>
                        </div>
                        {form.data.method === 'fixed_price' && (
                            <div>
                                <label className="block text-sm font-medium">
                                    {t('shipping.fixedAmountMinor')}
                                </label>
                                <input
                                    type="number"
                                    min={0}
                                    className="mt-1 w-full rounded-md border-gray-300"
                                    value={form.data.fixed_amount_minor}
                                    onChange={(e) =>
                                        form.setData(
                                            'fixed_amount_minor',
                                            Number(e.target.value),
                                        )
                                    }
                                />
                            </div>
                        )}
                        <div>
                            <label className="block text-sm font-medium">
                                {t('common.currency')}
                            </label>
                            <input
                                className="mt-1 w-full rounded-md border-gray-300"
                                value={form.data.currency}
                                onChange={(e) =>
                                    form.setData(
                                        'currency',
                                        e.target.value.toUpperCase(),
                                    )
                                }
                                maxLength={3}
                            />
                        </div>
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.requires_customer_address}
                                onChange={(e) =>
                                    form.setData(
                                        'requires_customer_address',
                                        e.target.checked,
                                    )
                                }
                            />
                            {t('shipping.requiresAddress')}
                        </label>
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.is_active}
                                onChange={(e) =>
                                    form.setData('is_active', e.target.checked)
                                }
                            />
                            {t('common.active')}
                        </label>
                        <div>
                            <label className="block text-sm font-medium">
                                {t('common.description')}
                            </label>
                            <textarea
                                className="mt-1 w-full rounded-md border-gray-300"
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                            />
                        </div>
                        <PrimaryButton disabled={form.processing}>
                            {t('shipping.saveShipping')}
                        </PrimaryButton>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
