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
            className={`flex items-center justify-center bg-gray-100 text-center text-xs text-gray-400 ${className}`}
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
}: {
    image?: ImageRef | string | null;
    alt: string;
    className?: string;
}) {
    const url =
        typeof image === 'string'
            ? image
            : image && typeof image === 'object'
              ? image.url
              : null;

    if (!url) {
        return <ProductImagePlaceholder className={className} />;
    }

    return (
        <img
            src={url}
            alt={alt}
            loading="lazy"
            className={className}
        />
    );
}
