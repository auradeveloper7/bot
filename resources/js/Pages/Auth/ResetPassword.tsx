import InputError from '@/Components/InputError';
import PublicButton from '@/Components/Public/PublicButton';
import AuthLayout from '@/Layouts/AuthLayout';
import { useI18n } from '@/i18n';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function ResetPassword(props: {
    token: string;
    email: string;
}) {
    return (
        <AuthLayout
            heroTitleKey="public.auth.resetHeroTitle"
            heroSubtitleKey="public.auth.resetHeroSubtitle"
            formTitleKey="auth.resetPassword"
            formSubtitleKey="public.auth.resetFormSubtitle"
        >
            <ResetForm {...props} />
        </AuthLayout>
    );
}

function ResetForm({ token, email }: { token: string; email: string }) {
    const { errorMessage, t } = useI18n();
    const { data, setData, post, processing, errors, reset } = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('password.store'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <>
            <Head title={t('auth.resetPassword')} />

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
                        autoComplete="username"
                        onChange={(e) => setData('email', e.target.value)}
                    />
                    <InputError
                        message={errorMessage(errors.email)}
                        className="mt-2"
                    />
                </div>

                <div>
                    <label htmlFor="password" className="public-label">
                        {t('common.password')}
                    </label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        value={data.password}
                        className="public-input mt-1.5"
                        autoComplete="new-password"
                        autoFocus
                        onChange={(e) => setData('password', e.target.value)}
                    />
                    <InputError
                        message={errorMessage(errors.password)}
                        className="mt-2"
                    />
                </div>

                <div>
                    <label
                        htmlFor="password_confirmation"
                        className="public-label"
                    >
                        {t('common.confirmPassword')}
                    </label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        value={data.password_confirmation}
                        className="public-input mt-1.5"
                        autoComplete="new-password"
                        onChange={(e) =>
                            setData('password_confirmation', e.target.value)
                        }
                    />
                    <InputError
                        message={errorMessage(errors.password_confirmation)}
                        className="mt-2"
                    />
                </div>

                <PublicButton
                    type="submit"
                    className="w-full"
                    disabled={processing}
                >
                    {t('auth.resetPassword')}
                </PublicButton>
            </form>
        </>
    );
}
