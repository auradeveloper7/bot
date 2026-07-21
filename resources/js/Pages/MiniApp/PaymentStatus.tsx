import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import { useI18n } from '@/i18n';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Payment = {
    public_reference: string;
    status: string;
    method: string;
    amount_minor: number;
    currency: string;
    failure_reason: string | null;
};

export default function PaymentStatus({
    store,
    appearance,
    payment,
    can_submit_evidence,
    status,
}: {
    store: StorefrontStore;
    appearance: StorefrontAppearance;
    payment: Payment;
    can_submit_evidence: boolean;
    status?: string;
}) {
    const { enumLabel, errorMessage, formatCurrency, t } = useI18n();
    const form = useForm({
        payer_name: '',
        transfer_reference: '',
        transferred_at: '',
        receipt: null as File | null,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(
            route('miniapp.payments.evidence', [
                store.slug,
                payment.public_reference,
            ]),
            { forceFormData: true },
        );
    };

    const failed = payment.status === 'failed';
    const succeeded = payment.status === 'succeeded';

    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head title={`${t('miniapp.reviewPayment')} · ${payment.public_reference}`} />
            <h2 className="mb-2 text-lg font-semibold">{t('miniapp.reviewPayment')}</h2>
            {status && (
                <p className="mb-2 rounded bg-green-50 px-3 py-2 text-sm text-green-800">
                    {status}
                </p>
            )}
            {succeeded && (
                <p className="mb-3 rounded bg-green-50 px-3 py-2 text-sm text-green-800">
                    {t('miniapp.paymentSucceeded')}
                </p>
            )}
            {failed && (
                <p className="mb-3 rounded bg-red-50 px-3 py-2 text-sm text-red-700">
                    {t('miniapp.paymentFailed')}
                    {payment.failure_reason
                        ? `: ${payment.failure_reason}`
                        : '.'}
                </p>
            )}
            <dl className="space-y-2 text-sm">
                <div>
                    <dt className="opacity-70">{t('common.reference')}</dt>
                    <dd className="font-medium">{payment.public_reference}</dd>
                </div>
                <div>
                    <dt className="opacity-70">{t('common.status')}</dt>
                    <dd className="font-medium">{enumLabel(payment.status)}</dd>
                </div>
                <div>
                    <dt className="opacity-70">{t('common.method')}</dt>
                    <dd className="font-medium">{enumLabel(payment.method)}</dd>
                </div>
                <div>
                    <dt className="opacity-70">{t('common.amount')}</dt>
                    <dd className="font-medium">
                        {formatCurrency(payment.amount_minor, payment.currency)}
                    </dd>
                </div>
            </dl>

            <div className="mt-4 text-sm">
                <Link
                    href={route('miniapp.orders.index', store.slug)}
                    className="underline"
                    style={{ color: appearance.theme.primary_color }}
                >
                    {t('common.backToOrders')}
                </Link>
            </div>

            {can_submit_evidence && (
                <form onSubmit={submit} className="mt-6 space-y-3">
                    <h3 className="font-medium">{t('miniapp.cardToCardEvidence')}</h3>
                    <input
                        className="w-full rounded border px-3 py-2 text-sm"
                        placeholder={t('platform.payerName')}
                        value={form.data.payer_name}
                        onChange={(e) =>
                            form.setData('payer_name', e.target.value)
                        }
                        required
                    />
                    <input
                        className="w-full rounded border px-3 py-2 text-sm"
                        placeholder={t('platform.transferRef')}
                        value={form.data.transfer_reference}
                        onChange={(e) =>
                            form.setData('transfer_reference', e.target.value)
                        }
                        required
                    />
                    <input
                        type="datetime-local"
                        className="w-full rounded border px-3 py-2 text-sm"
                        value={form.data.transferred_at}
                        onChange={(e) =>
                            form.setData('transferred_at', e.target.value)
                        }
                        required
                    />
                    {(form.errors.payer_name ||
                        form.errors.transfer_reference ||
                        form.errors.transferred_at) && (
                        <p className="text-sm text-red-600">
                            {t('miniapp.completeEvidence')}
                        </p>
                    )}
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="w-full rounded px-4 py-2 text-white disabled:opacity-50"
                        style={{
                            backgroundColor: appearance.theme.primary_color,
                        }}
                    >
                        {form.processing ? t('miniapp.submitting') : t('miniapp.submitEvidence')}
                    </button>
                </form>
            )}
        </MiniAppStorefrontLayout>
    );
}
