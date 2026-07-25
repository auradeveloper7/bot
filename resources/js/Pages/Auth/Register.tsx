import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import PublicButton from '@/Components/Public/PublicButton';
import AuthLayout from '@/Layouts/AuthLayout';
import { useI18n } from '@/i18n';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';

export default function Register() {
    return (
        <AuthLayout
            heroTitleKey="public.auth.registerHeroTitle"
            heroSubtitleKey="public.auth.registerHeroSubtitle"
            formTitleKey="public.auth.registerFormTitle"
            formSubtitleKey="public.auth.registerFormSubtitle"
            footer={<RegisterFooter />}
        >
            <RegisterForm />
        </AuthLayout>
    );
}

function RegisterFooter() {
    const { t } = useI18n();

    return (
        <p className="text-center text-sm text-public-muted">
            {t('auth.alreadyRegistered')}{' '}
            <Link
                href={route('login')}
                className="font-semibold text-public-primary hover:text-public-primary-hover"
            >
                {t('auth.login')}
            </Link>
        </p>
    );
}

function PasswordField({
    id,
    label,
    value,
    autoComplete,
    error,
    onChange,
}: {
    id: string;
    label: string;
    value: string;
    autoComplete: string;
    error?: string;
    onChange: (value: string) => void;
}) {
    const { errorMessage, t } = useI18n();
    const [visible, setVisible] = useState(false);

    return (
        <div>
            <div className="flex items-center justify-between gap-3">
                <label htmlFor={id} className="public-label">
                    {label}
                </label>
                <button
                    type="button"
                    className="text-xs font-medium text-public-primary hover:text-public-primary-hover"
                    onClick={() => setVisible((v) => !v)}
                >
                    {visible ? t('auth.hidePassword') : t('auth.showPassword')}
                </button>
            </div>
            <input
                id={id}
                type={visible ? 'text' : 'password'}
                name={id}
                value={value}
                className="public-input mt-1.5"
                autoComplete={autoComplete}
                required
                onChange={(e) => onChange(e.target.value)}
            />
            <InputError message={errorMessage(error)} className="mt-2" />
        </div>
    );
}

function RegisterForm() {
    const { errorMessage, t } = useI18n();
    const { data, setData, post, processing, errors, reset } = useForm({
        first_name: '',
        last_name: '',
        mobile: '',
        email: '',
        password: '',
        password_confirmation: '',
        terms: false as boolean,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        if (processing) {
            return;
        }

        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <>
            <Head title={t('auth.register')} />

            <form onSubmit={submit} className="space-y-5" noValidate>
                <div className="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label htmlFor="first_name" className="public-label">
                            {t('auth.firstName')}
                        </label>
                        <input
                            id="first_name"
                            name="first_name"
                            value={data.first_name}
                            className="public-input mt-1.5"
                            autoComplete="given-name"
                            autoFocus
                            required
                            onChange={(e) =>
                                setData('first_name', e.target.value)
                            }
                        />
                        <InputError
                            message={errorMessage(errors.first_name)}
                            className="mt-2"
                        />
                    </div>

                    <div>
                        <label htmlFor="last_name" className="public-label">
                            {t('auth.lastName')}
                        </label>
                        <input
                            id="last_name"
                            name="last_name"
                            value={data.last_name}
                            className="public-input mt-1.5"
                            autoComplete="family-name"
                            required
                            onChange={(e) =>
                                setData('last_name', e.target.value)
                            }
                        />
                        <InputError
                            message={errorMessage(errors.last_name)}
                            className="mt-2"
                        />
                    </div>
                </div>

                <div>
                    <label htmlFor="mobile" className="public-label">
                        {t('auth.mobile')}
                    </label>
                    <input
                        id="mobile"
                        name="mobile"
                        type="tel"
                        inputMode="numeric"
                        value={data.mobile}
                        className="public-input mt-1.5"
                        autoComplete="tel"
                        placeholder="09xxxxxxxxx"
                        required
                        onChange={(e) => setData('mobile', e.target.value)}
                    />
                    <InputError
                        message={errorMessage(errors.mobile)}
                        className="mt-2"
                    />
                </div>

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
                        required
                        onChange={(e) => setData('email', e.target.value)}
                    />
                    <InputError
                        message={errorMessage(errors.email)}
                        className="mt-2"
                    />
                </div>

                <PasswordField
                    id="password"
                    label={t('common.password')}
                    value={data.password}
                    autoComplete="new-password"
                    error={errors.password}
                    onChange={(value) => setData('password', value)}
                />

                <PasswordField
                    id="password_confirmation"
                    label={t('common.confirmPassword')}
                    value={data.password_confirmation}
                    autoComplete="new-password"
                    error={errors.password_confirmation}
                    onChange={(value) =>
                        setData('password_confirmation', value)
                    }
                />

                <div>
                    <label className="flex items-start gap-2">
                        <Checkbox
                            name="terms"
                            className="mt-0.5"
                            checked={data.terms}
                            onChange={(e) =>
                                setData('terms', e.target.checked)
                            }
                        />
                        <span className="text-sm text-public-muted">
                            {t('auth.acceptTerms')}
                        </span>
                    </label>
                    <InputError
                        message={errorMessage(errors.terms)}
                        className="mt-2"
                    />
                </div>

                <PublicButton
                    type="submit"
                    className="w-full"
                    disabled={processing}
                >
                    {processing
                        ? t('auth.registering')
                        : t('auth.register')}
                </PublicButton>
            </form>
        </>
    );
}
