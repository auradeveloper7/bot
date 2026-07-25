import PublicButton from '@/Components/Public/PublicButton';
import AuthLayout from '@/Layouts/AuthLayout';
import { useI18n } from '@/i18n';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function VerifyEmail({ status }: { status?: string }) {
    return (
        <AuthLayout
            heroTitleKey="public.auth.verifyHeroTitle"
            heroSubtitleKey="public.auth.verifyHeroSubtitle"
            formTitleKey="auth.verifyEmailTitle"
            formSubtitleKey="auth.verifyEmailText"
        >
            <VerifyForm status={status} />
        </AuthLayout>
    );
}

function VerifyForm({ status }: { status?: string }) {
    const { t } = useI18n();
    const { post, processing } = useForm({});

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('verification.send'));
    };

    return (
        <>
            <Head title={t('auth.verifyEmailTitle')} />

            {status === 'verification-link-sent' && (
                <div className="mb-4 rounded-xl bg-public-success-soft px-3 py-2 text-sm font-medium text-public-success">
                    {t('auth.verificationSent')}
                </div>
            )}

            <form onSubmit={submit} className="space-y-5">
                <PublicButton
                    type="submit"
                    className="w-full"
                    disabled={processing}
                >
                    {t('auth.resendVerification')}
                </PublicButton>

                <div className="text-center">
                    <Link
                        href={route('logout')}
                        method="post"
                        as="button"
                        className="text-sm font-medium text-public-muted hover:text-public-fg"
                    >
                        {t('common.logout')}
                    </Link>
                </div>
            </form>
        </>
    );
}
