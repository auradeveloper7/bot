import CardDestinationPanel, {
    CardDestination,
} from '@/Components/Payments/CardDestinationPanel';
import MiniAppStorefrontLayout, {
    StorefrontAppearance,
    StorefrontStore,
} from '@/Layouts/MiniAppStorefrontLayout';
import MiniAppPageTitle from '@/Components/MiniApp/MiniAppPageTitle';
import MiniAppSection from '@/Components/MiniApp/MiniAppSection';
import MiniAppStatusBadge from '@/Components/MiniApp/MiniAppStatusBadge';
import MiniAppSurface from '@/Components/MiniApp/MiniAppSurface';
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
    order_number?: string | null;
    order_status?: string | null;
    destination?: CardDestination | null;
};

function paymentStatusVariant(
    status: string,
): 'success' | 'danger' | 'warning' | 'neutral' {
    if (status === 'succeeded') {
        return 'success';
    }
    if (status === 'failed') {
        return 'danger';
    }
    if (['pending', 'awaiting_review', 'processing'].includes(status)) {
        return 'warning';
    }
    return 'neutral';
}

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
    const { enumLabel, formatCurrency, t } = useI18n();
    const form = useForm({
        payer_name: '',
        transfer_reference: '',
        transferred_at: '',
        receipt: null as File | null,
    });
    const accent = appearance.theme.primary_color;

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
    const awaitingReview = payment.status === 'awaiting_review';

    return (
        <MiniAppStorefrontLayout store={store} appearance={appearance}>
            <Head
                title={
                    succeeded
                        ? `${t('miniapp.paymentSuccessTitle')} · ${store.name}`
                        : `${t('miniapp.reviewPayment')} · ${payment.public_reference}`
                }
            />

            {succeeded ? (
                <section className="space-y-4">
                    <div className="rounded-2xl border border-public-success/30 bg-public-success-soft px-4 py-5 text-center">
                        <p className="text-sm font-semibold text-public-success">
                            {t('miniapp.paymentSuccessTitle')}
                        </p>
                        <p className="mt-1 text-sm text-public-success/90">
                            {t('miniapp.paymentSucceeded')}
                        </p>
                        {payment.order_number && (
                            <p className="mt-3 text-base font-bold text-public-fg">
                                {t('miniapp.orderNumber')}: {payment.order_number}
                            </p>
                        )}
                        {payment.order_status && (
                            <div className="mt-2 flex justify-center">
                                <MiniAppStatusBadge variant="success">
                                    {enumLabel(payment.order_status)}
                                </MiniAppStatusBadge>
                            </div>
                        )}
                        <p
                            className="mt-3 text-lg font-bold tabular-nums"
                            style={{ color: accent }}
                        >
                            {formatCurrency(payment.amount_minor, payment.currency)}
                        </p>
                    </div>

                    <div className="space-y-2.5">
                        {payment.order_number && (
                            <Link
                                href={route('miniapp.orders.show', [
                                    store.slug,
                                    payment.order_number,
                                ])}
                                className="flex min-h-12 w-full items-center justify-center rounded-xl px-4 text-sm font-bold text-white shadow-public-sm"
                                style={{ backgroundColor: accent }}
                            >
                                {t('miniapp.viewOrderDetails')}
                            </Link>
                        )}
                        <Link
                            href={route('miniapp.orders.index', store.slug)}
                            className="flex min-h-11 w-full items-center justify-center rounded-xl border border-public-border bg-public-elevated text-sm font-semibold text-public-fg"
                        >
                            {t('miniapp.myOrders')}
                        </Link>
                        <Link
                            href={route('miniapp.catalog', store.slug)}
                            className="flex min-h-11 w-full items-center justify-center rounded-xl text-sm font-medium text-public-muted"
                        >
                            {t('miniapp.continueShopping')}
                        </Link>
                    </div>
                </section>
            ) : (
                <>
                    <MiniAppPageTitle title={t('miniapp.reviewPayment')} />

                    {payment.destination && payment.method === 'card_to_card' && (
                        <CardDestinationPanel
                            className="mb-4"
                            destination={payment.destination}
                            amountMinor={payment.amount_minor}
                            currency={payment.currency}
                        />
                    )}

                    {status && (
                        <p
                            className="mb-4 rounded-xl border border-public-success/30 bg-public-success-soft px-3 py-2.5 text-sm text-public-success"
                            role="status"
                        >
                            {status}
                        </p>
                    )}

                    {awaitingReview && (
                        <p className="mb-4 rounded-xl border border-amber-300/50 bg-amber-50 px-3 py-2.5 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                            {t('miniapp.paymentAwaitingReview')}
                            {payment.order_number
                                ? ` ${t('miniapp.orderNumber')}: ${payment.order_number}`
                                : ''}
                        </p>
                    )}

                    {failed && (
                        <p className="mb-4 rounded-xl border border-public-danger/30 bg-public-danger-soft px-3 py-2.5 text-sm text-public-danger">
                            {t('miniapp.paymentFailed')}
                            {payment.failure_reason
                                ? `: ${payment.failure_reason}`
                                : '.'}
                        </p>
                    )}

                    <MiniAppSurface className="mb-4">
                        <dl className="space-y-3 text-sm">
                            {payment.order_number && (
                                <div className="flex items-start justify-between gap-3">
                                    <dt className="text-public-muted">
                                        {t('miniapp.orderNumber')}
                                    </dt>
                                    <dd className="text-end font-semibold text-public-fg">
                                        {payment.order_number}
                                    </dd>
                                </div>
                            )}
                            <div className="flex items-start justify-between gap-3">
                                <dt className="text-public-muted">{t('common.reference')}</dt>
                                <dd className="text-end font-medium text-public-fg">
                                    {payment.public_reference}
                                </dd>
                            </div>
                            <div className="flex items-center justify-between gap-3">
                                <dt className="text-public-muted">{t('common.status')}</dt>
                                <dd>
                                    <MiniAppStatusBadge
                                        variant={paymentStatusVariant(payment.status)}
                                    >
                                        {enumLabel(payment.status)}
                                    </MiniAppStatusBadge>
                                </dd>
                            </div>
                            <div className="flex items-start justify-between gap-3">
                                <dt className="text-public-muted">{t('common.method')}</dt>
                                <dd className="font-medium">{enumLabel(payment.method)}</dd>
                            </div>
                            <div className="flex items-start justify-between gap-3 border-t border-public-border pt-3">
                                <dt className="text-public-muted">{t('common.amount')}</dt>
                                <dd
                                    className="text-lg font-bold tabular-nums"
                                    style={{ color: accent }}
                                >
                                    {formatCurrency(payment.amount_minor, payment.currency)}
                                </dd>
                            </div>
                        </dl>
                    </MiniAppSurface>

                    <div className="mb-4 flex flex-wrap gap-3 text-sm">
                        {payment.order_number && (
                            <Link
                                href={route('miniapp.orders.show', [
                                    store.slug,
                                    payment.order_number,
                                ])}
                                className="font-medium underline"
                                style={{ color: accent }}
                            >
                                {t('miniapp.viewOrderDetails')}
                            </Link>
                        )}
                        <Link
                            href={route('miniapp.orders.index', store.slug)}
                            className="font-medium underline"
                            style={{ color: accent }}
                        >
                            {t('common.backToOrders')}
                        </Link>
                    </div>

                    {can_submit_evidence && (
                        <form onSubmit={submit} className="mt-2 space-y-4">
                            <MiniAppSection title={t('miniapp.cardToCardEvidence')}>
                                <MiniAppSurface className="space-y-3">
                                    <input
                                        className="public-input"
                                        placeholder={t('platform.payerName')}
                                        value={form.data.payer_name}
                                        onChange={(e) =>
                                            form.setData('payer_name', e.target.value)
                                        }
                                        required
                                        aria-label={t('platform.payerName')}
                                    />
                                    <input
                                        className="public-input"
                                        placeholder={t('platform.transferRef')}
                                        value={form.data.transfer_reference}
                                        onChange={(e) =>
                                            form.setData(
                                                'transfer_reference',
                                                e.target.value,
                                            )
                                        }
                                        required
                                        aria-label={t('platform.transferRef')}
                                    />
                                    <input
                                        type="datetime-local"
                                        className="public-input"
                                        value={form.data.transferred_at}
                                        onChange={(e) =>
                                            form.setData('transferred_at', e.target.value)
                                        }
                                        required
                                        aria-label={t('platform.transferRef')}
                                    />
                                    <div>
                                        <label className="public-label mb-1.5 block">
                                            {t('miniapp.receiptRequired')}
                                        </label>
                                        <input
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp,application/pdf"
                                            className="public-input"
                                            required
                                            onChange={(e) =>
                                                form.setData(
                                                    'receipt',
                                                    e.target.files?.[0] ?? null,
                                                )
                                            }
                                        />
                                        {form.errors.receipt && (
                                            <p
                                                className="mt-1 text-sm text-public-danger"
                                                role="alert"
                                            >
                                                {form.errors.receipt}
                                            </p>
                                        )}
                                    </div>
                                    {(form.errors.payer_name ||
                                        form.errors.transfer_reference ||
                                        form.errors.transferred_at) && (
                                        <p
                                            className="text-sm text-public-danger"
                                            role="alert"
                                        >
                                            {t('miniapp.completeEvidence')}
                                        </p>
                                    )}
                                </MiniAppSurface>
                            </MiniAppSection>

                            <button
                                type="submit"
                                disabled={form.processing}
                                className="flex min-h-12 w-full items-center justify-center rounded-xl px-4 text-sm font-bold text-white shadow-public-sm transition disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-public-ring"
                                style={{ backgroundColor: accent }}
                            >
                                {form.processing
                                    ? t('miniapp.submitting')
                                    : t('miniapp.submitEvidence')}
                            </button>
                        </form>
                    )}
                </>
            )}
        </MiniAppStorefrontLayout>
    );
}
