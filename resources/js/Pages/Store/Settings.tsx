import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler, useRef } from 'react';

type StoreSettings = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    logo_url: string | null;
    has_logo: boolean;
    primary_color: string | null;
    default_language: string | null;
    default_currency: string | null;
    timezone: string | null;
    contact_username: string | null;
    status: string;
};

export default function Settings({
    store,
    canEditSensitive,
    status,
}: PageProps<{
    store: StoreSettings;
    canEditSensitive: boolean;
    status?: string;
}>) {
    const { errorMessage, t } = useI18n();
    const logoInput = useRef<HTMLInputElement>(null);

    const { data, setData, post, errors, processing, recentlySuccessful } =
        useForm({
            name: store.name,
            slug: store.slug,
            description: store.description ?? '',
            primary_color: store.primary_color ?? '',
            default_language: store.default_language ?? '',
            default_currency: store.default_currency ?? '',
            timezone: store.timezone ?? '',
            contact_username: store.contact_username ?? '',
            logo: null as File | null,
            remove_logo: false as boolean,
        });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('store.settings.update'), {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('store.settingsTitle')}
                </h2>
            }
        >
            <Head title={t('store.settingsTitle')} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <section className="max-w-xl">
                            <header>
                                <h2 className="text-lg font-medium text-gray-900">
                                    {t('store.profileTitle')}
                                </h2>
                                <p className="mt-1 text-sm text-gray-600">
                                    {t('store.profileText')}
                                </p>
                            </header>

                            {status && (
                                <div className="mt-4 text-sm font-medium text-green-600">
                                    {status}
                                </div>
                            )}

                            <form
                                onSubmit={submit}
                                className="mt-6 space-y-6"
                                encType="multipart/form-data"
                            >
                                {canEditSensitive && (
                                    <>
                                        <div>
                                            <InputLabel htmlFor="name" value={t('common.name')} />
                                            <TextInput
                                                id="name"
                                                className="mt-1 block w-full"
                                                value={data.name}
                                                onChange={(e) =>
                                                    setData('name', e.target.value)
                                                }
                                                required
                                            />
                                            <InputError
                                                className="mt-2"
                                                message={errorMessage(errors.name)}
                                            />
                                        </div>

                                        <div>
                                            <InputLabel htmlFor="slug" value={t('common.slug')} />
                                            <TextInput
                                                id="slug"
                                                className="mt-1 block w-full"
                                                value={data.slug}
                                                onChange={(e) =>
                                                    setData('slug', e.target.value)
                                                }
                                                required
                                            />
                                            <InputError
                                                className="mt-2"
                                                message={errorMessage(errors.slug)}
                                            />
                                        </div>
                                    </>
                                )}

                                <div>
                                    <InputLabel
                                        htmlFor="description"
                                        value={t('common.description')}
                                    />
                                    <textarea
                                        id="description"
                                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        rows={4}
                                        value={data.description}
                                        onChange={(e) =>
                                            setData('description', e.target.value)
                                        }
                                    />
                                    <InputError
                                        className="mt-2"
                                        message={errorMessage(errors.description)}
                                    />
                                </div>

                                <div>
                                    <InputLabel
                                        htmlFor="primary_color"
                                        value={t('store.primaryColor')}
                                    />
                                    <TextInput
                                        id="primary_color"
                                        className="mt-1 block w-full"
                                        value={data.primary_color}
                                        onChange={(e) =>
                                            setData('primary_color', e.target.value)
                                        }
                                        placeholder="#0F766E"
                                    />
                                    <InputError
                                        className="mt-2"
                                        message={errorMessage(errors.primary_color)}
                                    />
                                </div>

                                <div>
                                    <InputLabel
                                        htmlFor="default_language"
                                        value={t('store.defaultLanguage')}
                                    />
                                    <TextInput
                                        id="default_language"
                                        className="mt-1 block w-full"
                                        value={data.default_language}
                                        onChange={(e) =>
                                            setData(
                                                'default_language',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="fa"
                                    />
                                    <InputError
                                        className="mt-2"
                                        message={errorMessage(errors.default_language)}
                                    />
                                </div>

                                <div>
                                    <InputLabel
                                        htmlFor="default_currency"
                                        value={t('store.defaultCurrency')}
                                    />
                                    <TextInput
                                        id="default_currency"
                                        className="mt-1 block w-full"
                                        value={data.default_currency}
                                        onChange={(e) =>
                                            setData(
                                                'default_currency',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="IRR"
                                    />
                                    <InputError
                                        className="mt-2"
                                        message={errorMessage(errors.default_currency)}
                                    />
                                </div>

                                <div>
                                    <InputLabel htmlFor="timezone" value={t('store.timezone')} />
                                    <TextInput
                                        id="timezone"
                                        className="mt-1 block w-full"
                                        value={data.timezone}
                                        onChange={(e) =>
                                            setData('timezone', e.target.value)
                                        }
                                        placeholder="Asia/Tehran"
                                    />
                                    <InputError
                                        className="mt-2"
                                        message={errorMessage(errors.timezone)}
                                    />
                                </div>

                                <div>
                                    <InputLabel
                                        htmlFor="contact_username"
                                        value={t('store.contactUsername')}
                                    />
                                    <TextInput
                                        id="contact_username"
                                        className="mt-1 block w-full"
                                        value={data.contact_username}
                                        onChange={(e) =>
                                            setData(
                                                'contact_username',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        className="mt-2"
                                        message={errorMessage(errors.contact_username)}
                                    />
                                </div>

                                <div>
                                    <InputLabel htmlFor="logo" value={t('store.logo')} />
                                    {store.logo_url && !data.remove_logo && (
                                        <img
                                            src={store.logo_url}
                                            alt={t('store.logo')}
                                            className="mt-2 h-16 w-16 rounded object-cover"
                                        />
                                    )}
                                    <input
                                        id="logo"
                                        ref={logoInput}
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        className="mt-2 block w-full text-sm text-gray-600"
                                        onChange={(e) =>
                                            setData(
                                                'logo',
                                                e.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                    {store.has_logo && (
                                        <label className="mt-2 flex items-center gap-2 text-sm text-gray-600">
                                            <input
                                                type="checkbox"
                                                checked={data.remove_logo}
                                                onChange={(e) =>
                                                    setData(
                                                        'remove_logo',
                                                        e.target.checked,
                                                    )
                                                }
                                            />
                                            {t('store.removeLogo')}
                                        </label>
                                    )}
                                    <InputError
                                        className="mt-2"
                                        message={errorMessage(errors.logo)}
                                    />
                                </div>

                                <div className="flex items-center gap-4">
                                    <PrimaryButton disabled={processing}>
                                        {t('common.save')}
                                    </PrimaryButton>
                                    {recentlySuccessful && (
                                        <p className="text-sm text-gray-600">
                                            {t('common.saved')}
                                        </p>
                                    )}
                                </div>
                            </form>
                        </section>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
