import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useI18n } from '@/i18n';
import { PageProps } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Destination = {
    card_number: string | null;
    card_holder_name: string | null;
    instructions: string | null;
    configured: boolean;
};

export default function CardToCardSettings({
    destination,
    status,
}: PageProps<{
    destination: Destination;
    status?: string;
}>) {
    const { errorMessage, t } = useI18n();
    const form = useForm({
        card_to_card_number: destination.card_number ?? '',
        card_to_card_holder_name: destination.card_holder_name ?? '',
        card_to_card_instructions: destination.instructions ?? '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('platform.card-to-card.update'));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('platform.nav.cardToCard')}
                </h2>
            }
        >
            <Head title={t('platform.nav.cardToCard')} />
            <div className="py-12">
                <div className="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}
                    <form
                        onSubmit={submit}
                        className="space-y-4 bg-white p-6 shadow sm:rounded-lg"
                    >
                        <p className="text-sm text-gray-600">
                            Destination card for store-owner subscription
                            card-to-card payments.
                        </p>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                {t('owner.settings.fields.cardNumber')}
                            </label>
                            <input
                                type="text"
                                inputMode="numeric"
                                className="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                                value={form.data.card_to_card_number}
                                onChange={(e) =>
                                    form.setData(
                                        'card_to_card_number',
                                        e.target.value,
                                    )
                                }
                                dir="ltr"
                                autoComplete="off"
                            />
                            {form.errors.card_to_card_number && (
                                <p className="mt-1 text-sm text-red-600">
                                    {errorMessage(
                                        form.errors.card_to_card_number,
                                    )}
                                </p>
                            )}
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                {t('owner.settings.fields.cardHolder')}
                            </label>
                            <input
                                type="text"
                                className="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                                value={form.data.card_to_card_holder_name}
                                onChange={(e) =>
                                    form.setData(
                                        'card_to_card_holder_name',
                                        e.target.value,
                                    )
                                }
                            />
                            {form.errors.card_to_card_holder_name && (
                                <p className="mt-1 text-sm text-red-600">
                                    {errorMessage(
                                        form.errors.card_to_card_holder_name,
                                    )}
                                </p>
                            )}
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                {t('owner.settings.fields.cardInstructions')}
                            </label>
                            <textarea
                                className="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                                rows={3}
                                value={form.data.card_to_card_instructions}
                                onChange={(e) =>
                                    form.setData(
                                        'card_to_card_instructions',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="rounded-md bg-gray-800 px-4 py-2 text-sm text-white"
                        >
                            {form.processing
                                ? t('owner.settings.saving')
                                : t('common.save')}
                        </button>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
