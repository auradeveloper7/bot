import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { useI18n } from '@/i18n';
import { Transition } from '@headlessui/react';
import { Link, useForm, usePage } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function UpdateProfileInformation({
    mustVerifyEmail,
    status,
    className = '',
    hideHeader = false,
}: {
    mustVerifyEmail: boolean;
    status?: string;
    className?: string;
    hideHeader?: boolean;
}) {
    const { errorMessage, t } = useI18n();
    const user = usePage().props.auth.user;

    const { data, setData, patch, errors, processing, recentlySuccessful } =
        useForm({
            name: user.name,
            email: user.email,
        });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        patch(route('profile.update'));
    };

    return (
        <section className={className}>
            {!hideHeader && (
                <header>
                    <h2 className="text-lg font-medium text-public-fg">
                        {t('profile.infoTitle')}
                    </h2>
                    <p className="mt-1 text-sm text-public-muted">
                        {t('profile.infoText')}
                    </p>
                </header>
            )}

            <form
                onSubmit={submit}
                className={hideHeader ? 'space-y-4' : 'mt-6 space-y-4'}
            >
                <div>
                    <InputLabel htmlFor="name" value={t('common.name')} />
                    <TextInput
                        id="name"
                        className="mt-1.5 block w-full"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        required
                        isFocused
                        autoComplete="name"
                    />
                    <InputError
                        className="mt-1.5"
                        message={errorMessage(errors.name)}
                    />
                </div>

                <div>
                    <InputLabel htmlFor="email" value={t('common.email')} />
                    <TextInput
                        id="email"
                        type="email"
                        className="mt-1.5 block w-full"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        required
                        autoComplete="username"
                    />
                    <InputError
                        className="mt-1.5"
                        message={errorMessage(errors.email)}
                    />
                </div>

                {mustVerifyEmail && user.email_verified_at === null && (
                    <div>
                        <p className="text-sm text-public-fg">
                            {t('profile.unverified')}{' '}
                            <Link
                                href={route('verification.send')}
                                method="post"
                                as="button"
                                className="text-sm text-public-primary underline hover:text-public-primary-hover"
                            >
                                {t('profile.resendVerification')}
                            </Link>
                        </p>
                        {status === 'verification-link-sent' && (
                            <div className="mt-1.5 text-sm font-medium text-public-success">
                                {t('profile.verificationSent')}
                            </div>
                        )}
                    </div>
                )}

                <div className="flex items-center gap-3">
                    <PrimaryButton disabled={processing}>
                        {t('common.save')}
                    </PrimaryButton>
                    <Transition
                        show={recentlySuccessful}
                        enter="transition ease-in-out"
                        enterFrom="opacity-0"
                        leave="transition ease-in-out"
                        leaveTo="opacity-0"
                    >
                        <p className="text-sm text-public-muted">
                            {t('common.saved')}
                        </p>
                    </Transition>
                </div>
            </form>
        </section>
    );
}
