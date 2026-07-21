import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type Profile = {
    method: string;
    fixed_amount_minor: number;
    currency: string;
    requires_customer_address: boolean;
    description: string | null;
    is_active: boolean;
} | null;

export default function Show({
    store,
    profile,
    can_manage,
    status,
}: PageProps<{
    store: { id: number; name: string; default_currency: string | null };
    profile: Profile;
    can_manage: boolean;
    status?: string;
}>) {
    const { enumLabel, formatCurrency, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('shipping.title')}
                </h2>
            }
        >
            <Head title={t('shipping.title')} />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        <h3 className="mb-4 font-medium">{store.name}</h3>
                        {profile ? (
                            <dl className="grid gap-3 sm:grid-cols-2 text-sm">
                                <div>
                                    <dt className="text-gray-500">{t('common.method')}</dt>
                                    <dd className="font-medium">
                                        {enumLabel(profile.method)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-gray-500">{t('common.amount')}</dt>
                                    <dd className="font-medium">
                                        {formatCurrency(profile.fixed_amount_minor, profile.currency)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-gray-500">
                                        {t('shipping.requiresAddress')}
                                    </dt>
                                    <dd className="font-medium">
                                        {profile.requires_customer_address
                                            ? t('common.yes')
                                            : t('common.no')}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-gray-500">{t('common.active')}</dt>
                                    <dd className="font-medium">
                                        {profile.is_active ? t('common.yes') : t('common.no')}
                                    </dd>
                                </div>
                                <div className="sm:col-span-2">
                                    <dt className="text-gray-500">
                                        {t('common.description')}
                                    </dt>
                                    <dd className="font-medium">
                                        {profile.description ?? '—'}
                                    </dd>
                                </div>
                            </dl>
                        ) : (
                            <p className="text-sm text-gray-600">
                                {t('shipping.noProfile')}
                            </p>
                        )}
                        {can_manage && (
                            <Link
                                href={route('store.shipping.edit')}
                                className="mt-4 inline-block text-sm text-indigo-600 hover:underline"
                            >
                                {t('shipping.editSettings')}
                            </Link>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
