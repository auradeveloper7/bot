import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { useI18n } from '@/i18n';
import { Transition } from '@headlessui/react';
import { useForm } from '@inertiajs/react';
import { FormEventHandler, useRef } from 'react';

export default function UpdatePasswordForm({
    className = '',
    hideHeader = false,
}: {
    className?: string;
    hideHeader?: boolean;
}) {
    const { errorMessage, t } = useI18n();
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    const {
        data,
        setData,
        errors,
        put,
        reset,
        processing,
        recentlySuccessful,
    } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const updatePassword: FormEventHandler = (e) => {
        e.preventDefault();

        put(route('password.update'), {
            preserveScroll: true,
            onSuccess: () => reset(),
            onError: (errors) => {
                if (errors.password) {
                    reset('password', 'password_confirmation');
                    passwordInput.current?.focus();
                }

                if (errors.current_password) {
                    reset('current_password');
                    currentPasswordInput.current?.focus();
                }
            },
        });
    };

    return (
        <section className={className}>
            {!hideHeader && (
                <header>
                    <h2 className="text-lg font-medium text-public-fg">
                        {t('profile.passwordTitle')}
                    </h2>
                    <p className="mt-1 text-sm text-public-muted">
                        {t('profile.passwordText')}
                    </p>
                </header>
            )}

            <form
                onSubmit={updatePassword}
                className={hideHeader ? 'space-y-4' : 'mt-6 space-y-4'}
            >
                <div>
                    <InputLabel
                        htmlFor="current_password"
                        value={t('profile.currentPassword')}
                    />
                    <TextInput
                        id="current_password"
                        ref={currentPasswordInput}
                        value={data.current_password}
                        onChange={(e) =>
                            setData('current_password', e.target.value)
                        }
                        type="password"
                        className="mt-1.5 block w-full"
                        autoComplete="current-password"
                    />
                    <InputError
                        message={errorMessage(errors.current_password)}
                        className="mt-1.5"
                    />
                </div>

                <div>
                    <InputLabel
                        htmlFor="password"
                        value={t('profile.newPassword')}
                    />
                    <TextInput
                        id="password"
                        ref={passwordInput}
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        type="password"
                        className="mt-1.5 block w-full"
                        autoComplete="new-password"
                    />
                    <InputError
                        message={errorMessage(errors.password)}
                        className="mt-1.5"
                    />
                </div>

                <div>
                    <InputLabel
                        htmlFor="password_confirmation"
                        value={t('common.confirmPassword')}
                    />
                    <TextInput
                        id="password_confirmation"
                        value={data.password_confirmation}
                        onChange={(e) =>
                            setData('password_confirmation', e.target.value)
                        }
                        type="password"
                        className="mt-1.5 block w-full"
                        autoComplete="new-password"
                    />
                    <InputError
                        message={errorMessage(errors.password_confirmation)}
                        className="mt-1.5"
                    />
                </div>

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
