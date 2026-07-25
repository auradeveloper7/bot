import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import PublicButton from '@/Components/Public/PublicButton';
import AuthLayout from '@/Layouts/AuthLayout';
import { useI18n } from '@/i18n';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function Login(props: {
    status?: string;
    canResetPassword: boolean;
}) {
    return (
        <AuthLayout
            heroTitleKey="public.auth.loginHeroTitle"
            heroSubtitleKey="public.auth.loginHeroSubtitle"
            formTitleKey="public.auth.loginFormTitle"
            formSubtitleKey="public.auth.loginFormSubtitle"
            footer={<LoginFooter />}
        >
            <LoginForm {...props} />
        </AuthLayout>
    );
}

function LoginFooter() {
    const { t } = useI18n();

    return (
        <p className="text-center text-sm text-public-muted">
            {t('public.auth.noAccount')}{' '}
            <Link
                href={route('register')}
                className="font-semibold text-public-primary hover:text-public-primary-hover"
            >
                {t('landing.nav.startFree')}
            </Link>
        </p>
    );
}

function LoginForm({
    status,
    canResetPassword,
}: {
    status?: string;
    canResetPassword: boolean;
}) {
    const { errorMessage, t } = useI18n();
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false as boolean,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <>
            <Head title={t('auth.login')} />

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
                        autoComplete="username"
                        autoFocus
                        onChange={(e) => setData('email', e.target.value)}
                    />
                    <InputError
                        message={errorMessage(errors.email)}
                        className="mt-2"
                    />
                </div>

                <div>
                    <div className="flex items-center justify-between gap-3">
                        <label htmlFor="password" className="public-label">
                            {t('common.password')}
                        </label>
                        {canResetPassword && (
                            <Link
                                href={route('password.request')}
                                className="text-xs font-medium text-public-primary hover:text-public-primary-hover"
                            >
                                {t('auth.forgotPassword')}
                            </Link>
                        )}
                    </div>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        value={data.password}
                        className="public-input mt-1.5"
                        autoComplete="current-password"
                        onChange={(e) => setData('password', e.target.value)}
                    />
                    <InputError
                        message={errorMessage(errors.password)}
                        className="mt-2"
                    />
                </div>

                <label className="flex items-center gap-2">
                    <Checkbox
                        name="remember"
                        checked={data.remember}
                        onChange={(e) =>
                            setData(
                                'remember',
                                (e.target.checked || false) as false,
                            )
                        }
                    />
                    <span className="text-sm text-public-muted">
                        {t('auth.rememberMe')}
                    </span>
                </label>

                <PublicButton
                    type="submit"
                    className="w-full"
                    disabled={processing}
                >
                    {t('auth.login')}
                </PublicButton>
            </form>
        </>
    );
}
