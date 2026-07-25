import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import MiniAppPageTitle from '@/Components/MiniApp/MiniAppPageTitle';
import MiniAppSurface from '@/Components/MiniApp/MiniAppSurface';
import { useI18n } from '@/i18n';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

type TelegramPreferences = {
    order_new: boolean;
    order_status: boolean;
    payment_outcome: boolean;
    billing_warning: boolean;
};

const PREF_KEYS: Array<keyof TelegramPreferences> = [
    'order_new',
    'order_status',
    'payment_outcome',
    'billing_warning',
];

export default function Settings({
    store,
    appearance,
    telegram_preferences,
    status,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    telegram_preferences: TelegramPreferences;
    status?: string;
}) {
    const { errorMessage, t } = useI18n();
    const form = useForm({
        order_new: telegram_preferences.order_new,
        order_status: telegram_preferences.order_status,
        payment_outcome: telegram_preferences.payment_outcome,
        billing_warning: telegram_preferences.billing_warning,
    });

    const onSubmit: FormEventHandler = (e) => {
        e.preventDefault();
        if (form.processing) return;
        form.post(route('miniapp.settings.telegram-preferences', store.slug), {
            preserveScroll: true,
        });
    };

    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('miniapp.settings')} · ${store.name}`} />
            <MiniAppPageTitle title={t('miniapp.settings')} />

            {status === 'telegram_preferences_saved' && (
                <p
                    className="mb-4 rounded-xl border border-public-success/30 bg-public-success-soft px-3 py-2.5 text-sm text-public-success"
                    role="status"
                >
                    {t('miniapp.telegramPrefsSaved')}
                </p>
            )}

            <MiniAppSurface className="!p-4">
                <h2 className="text-sm font-bold text-public-fg">
                    {t('miniapp.telegramPrefsTitle')}
                </h2>
                <p className="mt-1 text-xs text-public-muted">
                    {t('miniapp.telegramPrefsHint')}
                </p>

                <form onSubmit={onSubmit} className="mt-4 space-y-3">
                    {PREF_KEYS.map((key) => (
                        <label
                            key={key}
                            className="flex items-center justify-between gap-3 rounded-xl border border-public-border bg-public-bg px-3 py-2.5"
                        >
                            <span className="text-sm font-medium text-public-fg">
                                {t(`miniapp.telegramPrefs.${key}`)}
                            </span>
                            <input
                                type="checkbox"
                                className="h-4 w-4 rounded border-public-border text-public-primary focus:ring-public-ring"
                                checked={form.data[key]}
                                onChange={(e) => form.setData(key, e.target.checked)}
                            />
                        </label>
                    ))}

                    {(form.errors.order_new ||
                        form.errors.order_status ||
                        form.errors.payment_outcome ||
                        form.errors.billing_warning) && (
                        <p className="text-sm text-public-danger" role="alert">
                            {errorMessage(
                                form.errors.order_new ||
                                    form.errors.order_status ||
                                    form.errors.payment_outcome ||
                                    form.errors.billing_warning ||
                                    '',
                            )}
                        </p>
                    )}

                    <button
                        type="submit"
                        disabled={form.processing}
                        className="mt-1 flex min-h-11 w-full items-center justify-center rounded-xl text-sm font-bold text-white disabled:opacity-50"
                        style={{ backgroundColor: appearance.theme.primary_color }}
                    >
                        {form.processing
                            ? t('miniapp.saving')
                            : t('miniapp.saveTelegramPrefs')}
                    </button>
                </form>
            </MiniAppSurface>
        </MiniAppStorefrontLayout>
    );
}
