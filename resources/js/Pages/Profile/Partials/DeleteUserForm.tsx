import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { useI18n } from '@/i18n';
import { useForm } from '@inertiajs/react';
import { FormEventHandler, useRef, useState } from 'react';

export default function DeleteUserForm({
    className = '',
    hideHeader = false,
}: {
    className?: string;
    hideHeader?: boolean;
}) {
    const { errorMessage, t } = useI18n();
    const [confirmingUserDeletion, setConfirmingUserDeletion] = useState(false);
    const passwordInput = useRef<HTMLInputElement>(null);

    const {
        data,
        setData,
        delete: destroy,
        processing,
        reset,
        errors,
        clearErrors,
    } = useForm({
        password: '',
    });

    const confirmUserDeletion = () => {
        setConfirmingUserDeletion(true);
    };

    const deleteUser: FormEventHandler = (e) => {
        e.preventDefault();

        destroy(route('profile.destroy'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
            onError: () => passwordInput.current?.focus(),
            onFinish: () => reset(),
        });
    };

    const closeModal = () => {
        setConfirmingUserDeletion(false);
        clearErrors();
        reset();
    };

    return (
        <section className={className}>
            {!hideHeader && (
                <header>
                    <h2 className="text-lg font-medium text-public-fg">
                        {t('profile.deleteTitle')}
                    </h2>
                    <p className="mt-1 text-sm text-public-muted">
                        {t('profile.deleteText')}
                    </p>
                </header>
            )}

            {hideHeader && (
                <p className="text-sm text-public-muted">
                    {t('profile.deleteText')}
                </p>
            )}

            <DangerButton
                className={hideHeader ? 'mt-3' : 'mt-4'}
                onClick={confirmUserDeletion}
            >
                {t('profile.deleteAccount')}
            </DangerButton>

            <Modal show={confirmingUserDeletion} onClose={closeModal}>
                <form onSubmit={deleteUser} className="p-6">
                    <h2 className="text-lg font-medium text-public-fg">
                        {t('profile.deleteConfirmTitle')}
                    </h2>
                    <p className="mt-1 text-sm text-public-muted">
                        {t('profile.deleteConfirmText')}
                    </p>
                    <div className="mt-4">
                        <InputLabel
                            htmlFor="password"
                            value={t('common.password')}
                            className="sr-only"
                        />
                        <TextInput
                            id="password"
                            type="password"
                            name="password"
                            ref={passwordInput}
                            value={data.password}
                            onChange={(e) =>
                                setData('password', e.target.value)
                            }
                            className="mt-1 block w-full"
                            isFocused
                            placeholder={t('common.password')}
                        />
                        <InputError
                            message={errorMessage(errors.password)}
                            className="mt-1.5"
                        />
                    </div>
                    <div className="mt-4 flex justify-end gap-3">
                        <SecondaryButton onClick={closeModal}>
                            {t('common.cancel')}
                        </SecondaryButton>
                        <DangerButton disabled={processing}>
                            {t('profile.deleteAccount')}
                        </DangerButton>
                    </div>
                </form>
            </Modal>
        </section>
    );
}
