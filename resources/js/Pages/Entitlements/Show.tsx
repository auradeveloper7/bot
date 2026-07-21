import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type EntitlementPayload = {
    id: number;
    entitlement_key: string;
    rule_key: string | null;
    type: string;
    status: string;
    starts_at: string | null;
    ends_at: string | null;
    is_unlimited: boolean;
    is_effectively_active: boolean;
    source: string;
    meta: Record<string, unknown> | null;
    feature: {
        id: number;
        name: string;
        slug: string;
        key: string;
        status: string;
    } | null;
};

export default function Show({
    entitlement,
}: PageProps<{
    entitlement: EntitlementPayload;
}>) {
    const { enumLabel, formatDate, t } = useI18n();
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('entitlementsPage.showTitle')} {entitlement.entitlement_key}
                </h2>
            }
        >
            <Head title={`${t('entitlementsPage.showTitle')} ${entitlement.entitlement_key}`} />

            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    <Link
                        href={route('store.entitlements.index')}
                        className="text-sm text-indigo-600 hover:underline"
                    >
                        {t('entitlementsPage.backToEntitlements')}
                    </Link>

                    <div className="bg-white p-6 shadow sm:rounded-lg">
                        <dl className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt className="text-sm text-gray-500">{t('common.status')}</dt>
                                <dd className="font-medium">
                                    {enumLabel(entitlement.status)}
                                    {entitlement.is_effectively_active
                                        ? ` (${t('entitlementsPage.effective')})`
                                        : ''}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">{t('common.type')}</dt>
                                <dd className="font-medium">{enumLabel(entitlement.type)}</dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">{t('common.starts')}</dt>
                                <dd className="font-medium">
                                    {formatDate(entitlement.starts_at)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">{t('common.ends')}</dt>
                                <dd className="font-medium">
                                    {entitlement.is_unlimited
                                        ? t('entitlementsPage.unlimited')
                                        : formatDate(entitlement.ends_at)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">
                                    {t('entitlementsPage.ruleBinding')}
                                </dt>
                                <dd className="font-medium">
                                    {entitlement.rule_key ?? '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">{t('common.source')}</dt>
                                <dd className="font-medium">
                                    {entitlement.source}
                                </dd>
                            </div>
                            <div className="sm:col-span-2">
                                <dt className="text-sm text-gray-500">
                                    {t('common.feature')}
                                </dt>
                                <dd className="font-medium">
                                    {entitlement.feature
                                        ? `${entitlement.feature.name} (${entitlement.feature.key})`
                                        : '—'}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
