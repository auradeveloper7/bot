import { useI18n } from '@/i18n';
import { useState } from 'react';

export type CardDestination = {
    card_number: string;
    card_number_display: string;
    card_holder_name: string;
    instructions: string | null;
};

export default function CardDestinationPanel({
    destination,
    amountMinor,
    currency,
    className = '',
}: {
    destination: CardDestination;
    amountMinor?: number | null;
    currency?: string | null;
    className?: string;
}) {
    const { formatCurrency, t } = useI18n();
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(destination.card_number);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2000);
        } catch {
            setCopied(false);
        }
    };

    return (
        <div
            className={`rounded-xl border border-public-border bg-public-elevated p-4 ${className}`}
        >
            <h3 className="text-sm font-bold text-public-fg">
                {t('miniapp.destinationTitle')}
            </h3>
            {typeof amountMinor === 'number' && currency && (
                <p className="mt-2 text-lg font-bold tabular-nums text-public-fg">
                    {formatCurrency(amountMinor, currency)}
                </p>
            )}
            <dl className="mt-3 space-y-2 text-sm">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <dt className="text-public-muted">
                        {t('owner.settings.fields.cardNumber')}
                    </dt>
                    <dd className="font-mono font-semibold tracking-wide" dir="ltr">
                        {destination.card_number_display}
                    </dd>
                </div>
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <dt className="text-public-muted">{t('miniapp.cardHolder')}</dt>
                    <dd className="font-medium text-public-fg">
                        {destination.card_holder_name}
                    </dd>
                </div>
                {destination.instructions && (
                    <div>
                        <dt className="text-public-muted">
                            {t('owner.settings.fields.cardInstructions')}
                        </dt>
                        <dd className="mt-1 whitespace-pre-wrap text-public-fg">
                            {destination.instructions}
                        </dd>
                    </div>
                )}
            </dl>
            <button
                type="button"
                onClick={copy}
                className="mt-3 inline-flex min-h-10 items-center justify-center rounded-xl border border-public-border bg-public-bg px-3 text-sm font-semibold text-public-fg transition hover:bg-public-overlay"
            >
                {copied ? t('miniapp.cardCopied') : t('miniapp.copyCardNumber')}
            </button>
        </div>
    );
}
