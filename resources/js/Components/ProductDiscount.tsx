import { useI18n } from '@/i18n';
import { calcProductDiscount } from '@/lib/productMoney';

export function DiscountBadge({
    percent,
    className = '',
}: {
    percent: number;
    className?: string;
}) {
    const { t } = useI18n();

    if (! Number.isFinite(percent) || percent <= 0) {
        return null;
    }

    return (
        <span
            className={`absolute start-2 top-2 z-10 rounded-md bg-public-danger px-2 py-0.5 text-xs font-bold text-white shadow-public-sm ${className}`}
        >
            {t('products.discountBadge', { percent })}
        </span>
    );
}

export function ProductDiscountDetails({
    basePrice,
    compareAtPrice,
    currency = 'IRR',
    compact = false,
}: {
    basePrice: number;
    compareAtPrice?: number | null;
    currency?: string;
    compact?: boolean;
}) {
    const { formatCurrency, t } = useI18n();
    const discount = calcProductDiscount(basePrice, compareAtPrice);

    if (! discount) {
        return null;
    }

    if (compact) {
        return (
            <p className="text-xs text-public-muted" data-testid="product-discount">
                {compareAtPrice != null && (
                    <span className="me-1.5 line-through">
                        {formatCurrency(compareAtPrice, currency)}
                    </span>
                )}
                <span className="font-medium text-public-danger">
                    {t('products.discountPercentLabel', {
                        percent: discount.percent,
                    })}
                </span>
            </p>
        );
    }

    return (
        <div className="mt-1 space-y-0.5 text-sm" data-testid="product-discount">
            {compareAtPrice != null && (
                <p className="text-public-muted line-through">
                    {formatCurrency(compareAtPrice, currency)}
                </p>
            )}
            <p className="font-medium text-public-danger">
                {t('products.discountAmount', {
                    amount: formatCurrency(discount.amountRial, currency || 'IRR'),
                })}
            </p>
            <p className="text-public-danger">
                {t('products.discountPercentLabel', {
                    percent: discount.percent,
                })}
            </p>
        </div>
    );
}
