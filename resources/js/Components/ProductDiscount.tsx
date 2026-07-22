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
            className={`absolute start-2 top-2 z-10 rounded bg-indigo-600 px-2 py-0.5 text-xs font-semibold text-white shadow-sm ${className}`}
        >
            {t('products.discountBadge', { percent })}
        </span>
    );
}

export function ProductDiscountDetails({
    basePrice,
    compareAtPrice,
    currency = 'IRR',
}: {
    basePrice: number;
    compareAtPrice?: number | null;
    currency?: string;
}) {
    const { formatCurrency, t } = useI18n();
    const discount = calcProductDiscount(basePrice, compareAtPrice);

    if (! discount) {
        return null;
    }

    return (
        <div className="mt-1 space-y-0.5 text-sm" data-testid="product-discount">
            {compareAtPrice != null && (
                <p className="text-gray-500 line-through">
                    {formatCurrency(compareAtPrice, currency)}
                </p>
            )}
            <p className="font-medium text-indigo-700">
                {t('products.discountAmount', {
                    amount: formatCurrency(
                        Math.round(discount.amountRial / 10),
                        'TOMAN',
                    ),
                })}
            </p>
            <p className="text-indigo-700">
                {t('products.discountPercentLabel', {
                    percent: discount.percent,
                })}
            </p>
        </div>
    );
}
