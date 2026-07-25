import InputError from '@/Components/InputError';
import PublicButton from '@/Components/Public/PublicButton';
import AuthLayout from '@/Layouts/AuthLayout';
import { useI18n } from '@/i18n';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

type Props = {
    owner: {
        name: string;
        email: string;
        mobile: string | null;
    };
    store_status: 'not_created';
    next_step: 'create_store';
};

export default function Onboarding({ owner, store_status }: Props) {
    const { errorMessage, t } = useI18n();
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        slug: '',
        description: '',
        support_phone: owner.mobile ?? '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        if (processing) {
            return;
        }

        post(route('owner.onboarding.store'));
    };

    return (
        <AuthLayout
            heroTitleKey="owner.onboarding.heroTitle"
            heroSubtitleKey="owner.onboarding.heroSubtitle"
            formTitleKey="owner.onboarding.formTitle"
            formSubtitleKey="owner.onboarding.formSubtitle"
            footer={
                <p className="text-center text-sm text-public-muted">
                    <Link
                        href={route('logout')}
                        method="post"
                        as="button"
                        className="font-semibold text-public-primary hover:text-public-primary-hover"
                    >
                        {t('common.logout')}
                    </Link>
                </p>
            }
        >
            <Head title={t('owner.onboarding.pageTitle')} />

            <div className="space-y-5">
                <div className="rounded-xl border border-public-border bg-public-success-soft/40 px-4 py-3 text-sm text-public-success">
                    {t('owner.onboarding.successBanner')}
                </div>

                <dl className="space-y-3 text-sm">
                    <div className="flex items-start justify-between gap-4">
                        <dt className="text-public-muted">
                            {t('owner.onboarding.accountStatus')}
                        </dt>
                        <dd className="font-medium text-public-fg">
                            {t('owner.onboarding.accountReady')}
                        </dd>
                    </div>
                    <div className="flex items-start justify-between gap-4">
                        <dt className="text-public-muted">
                            {t('owner.onboarding.storeStatus')}
                        </dt>
                        <dd className="font-medium text-public-fg">
                            {store_status === 'not_created'
                                ? t('owner.onboarding.storeNotCreated')
                                : store_status}
                        </dd>
                    </div>
                    <div className="flex items-start justify-between gap-4">
                        <dt className="text-public-muted">
                            {t('common.name')}
                        </dt>
                        <dd className="font-medium text-public-fg">
                            {owner.name}
                        </dd>
                    </div>
                    <div className="flex items-start justify-between gap-4">
                        <dt className="text-public-muted">
                            {t('common.email')}
                        </dt>
                        <dd className="font-medium text-public-fg" dir="ltr">
                            {owner.email}
                        </dd>
                    </div>
                </dl>

                <div className="rounded-xl border border-dashed border-public-border bg-public-overlay/40 px-4 py-3 text-sm text-public-muted">
                    {t('owner.onboarding.nextStepHint')}
                </div>

                <form onSubmit={submit} className="space-y-5" noValidate>
                    <div>
                        <label htmlFor="name" className="public-label">
                            {t('owner.onboarding.storeName')}
                        </label>
                        <input
                            id="name"
                            name="name"
                            value={data.name}
                            className="public-input mt-1.5"
                            autoComplete="organization"
                            autoFocus
                            required
                            disabled={processing}
                            onChange={(e) => setData('name', e.target.value)}
                        />
                        <InputError
                            message={errorMessage(errors.name)}
                            className="mt-2"
                        />
                    </div>

                    <div>
                        <label htmlFor="slug" className="public-label">
                            {t('owner.onboarding.storeSlug')}
                        </label>
                        <input
                            id="slug"
                            name="slug"
                            value={data.slug}
                            className="public-input mt-1.5"
                            dir="ltr"
                            autoComplete="off"
                            placeholder="my-store"
                            disabled={processing}
                            onChange={(e) => setData('slug', e.target.value)}
                        />
                        <p className="mt-1.5 text-xs text-public-muted">
                            {t('owner.onboarding.storeSlugHint')}
                        </p>
                        <InputError
                            message={errorMessage(errors.slug)}
                            className="mt-2"
                        />
                    </div>

                    <div>
                        <label htmlFor="description" className="public-label">
                            {t('owner.onboarding.storeDescription')}
                        </label>
                        <textarea
                            id="description"
                            name="description"
                            value={data.description}
                            className="public-input mt-1.5 min-h-24"
                            rows={3}
                            disabled={processing}
                            onChange={(e) =>
                                setData('description', e.target.value)
                            }
                        />
                        <InputError
                            message={errorMessage(errors.description)}
                            className="mt-2"
                        />
                    </div>

                    <div>
                        <label
                            htmlFor="support_phone"
                            className="public-label"
                        >
                            {t('owner.onboarding.supportPhone')}
                        </label>
                        <input
                            id="support_phone"
                            name="support_phone"
                            type="tel"
                            value={data.support_phone}
                            className="public-input mt-1.5"
                            dir="ltr"
                            autoComplete="tel"
                            disabled={processing}
                            onChange={(e) =>
                                setData('support_phone', e.target.value)
                            }
                        />
                        <InputError
                            message={errorMessage(errors.support_phone)}
                            className="mt-2"
                        />
                    </div>

                    <PublicButton
                        type="submit"
                        className="w-full"
                        disabled={processing}
                    >
                        {processing
                            ? t('owner.onboarding.creatingStore')
                            : t('owner.onboarding.continueCreateStore')}
                    </PublicButton>
                </form>
            </div>
        </AuthLayout>
    );
}
