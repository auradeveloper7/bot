import InputError from '@/Components/InputError';
import PublicButton from '@/Components/Public/PublicButton';
import AuthLayout from '@/Layouts/AuthLayout';
import { useI18n } from '@/i18n';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function ForgotPassword({ status }: { status?: string }) {
    return (
        <AuthLayout
            heroTitleKey="public.auth.forgotHeroTitle"
            heroSubtitleKey="public.auth.forgotHeroSubtitle"
            formTitleKey="auth.forgotPasswordTitle"
            formSubtitleKey="auth.forgotPasswordText"
            footer={<ForgotFooter />}
        >
            <ForgotForm status={status} />
        </AuthLayout>
    );
}

function ForgotFooter() {
    const { t } = useI18n();

    return (
        <p className="text-center text-sm text-public-muted">
            <Link
                href={route('login')}
                className="font-semibold text-public-primary hover:text-public-primary-hover"
            >
                {t('auth.login')}
            </Link>
        </p>
    );
}

function ForgotForm({ status }: { status?: string }) {
    const { errorMessage, t } = useI18n();
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('password.email'));
    };

    return (
        <>
            <Head title={t('auth.forgotPasswordTitle')} />

            {status && (
                <div className="mb-4 rounded-xl bg-public-success-soft px-3 py-2 text-sm font-medium text-public-success">
                    {status}
                </div>
            )}

            <form onSubmit={submit} className="space-y-5">
                <div>
                    <label htmlFor="email" className="public-label">
                        {t('common.email')}
                    </label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value={data.email}
                        className="public-input mt-1.5"
                        autoFocus
                        onChange={(e) => setData('email', e.target.value)}
                    />
                    <InputError
                        message={errorMessage(errors.email)}
                        className="mt-2"
                    />
                </div>

                <PublicButton
                    type="submit"
                    className="w-full"
                    disabled={processing}
                >
                    {t('auth.sendResetLink')}
                </PublicButton>
            </form>
        </>
    );
}
