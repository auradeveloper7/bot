import { DiscountBadge } from '@/Components/ProductDiscount';
import { useI18n } from '@/i18n';

type ImageRef = {
    url?: string | null;
};

export function ProductImagePlaceholder({
    className = 'h-24 w-24',
}: {
    className?: string;
}) {
    const { t } = useI18n();

    return (
        <div
            className={`flex items-center justify-center bg-public-overlay text-center text-xs text-public-muted ${className}`}
            role="img"
            aria-label={t('products.noImage')}
        >
            {t('products.noImage')}
        </div>
    );
}

export function ProductThumb({
    image,
    alt,
    className = 'h-24 w-24 object-cover',
    discountPercent,
}: {
    image?: ImageRef | string | null;
    alt: string;
    className?: string;
    discountPercent?: number | null;
}) {
    const url =
        typeof image === 'string'
            ? image
            : image && typeof image === 'object'
              ? image.url
              : null;

    const showBadge =
        discountPercent !== null &&
        discountPercent !== undefined &&
        discountPercent > 0;

    return (
        <div className="relative block w-full max-w-full">
            {url ? (
                <img
                    src={url}
                    alt={alt}
                    loading="lazy"
                    className={className}
                />
            ) : (
                <ProductImagePlaceholder className={className} />
            )}
            {showBadge && <DiscountBadge percent={discountPercent} />}
        </div>
    );
}
