import { DiscountBadge } from '@/Components/ProductDiscount';
import { ProductThumb } from '@/Components/ProductThumb';
import { useI18n } from '@/i18n';
import { useState } from 'react';

type GalleryImage = {
    id?: number;
    url: string;
    is_primary?: boolean;
};

export default function ProductGallery({
    images,
    alt,
    discountPercent,
}: {
    images: GalleryImage[];
    alt: string;
    discountPercent?: number | null;
}) {
    const { t } = useI18n();
    const ordered = [...images].sort((a, b) => {
        if (a.is_primary === b.is_primary) {
            return 0;
        }
        return a.is_primary ? -1 : 1;
    });
    const [index, setIndex] = useState(0);
    const current = ordered[index] ?? null;
    const showBadge =
        discountPercent !== null &&
        discountPercent !== undefined &&
        discountPercent > 0;

    if (ordered.length === 0) {
        return (
            <ProductThumb
                image={null}
                alt={alt}
                className="h-56 w-full rounded object-cover"
                discountPercent={discountPercent}
            />
        );
    }

    return (
        <div className="space-y-3">
            <div className="relative overflow-hidden rounded bg-gray-50">
                <img
                    src={current.url}
                    alt={alt}
                    loading="lazy"
                    className="h-56 w-full object-cover"
                />
                {showBadge && <DiscountBadge percent={discountPercent} />}
            </div>
            {ordered.length > 1 && (
                <div className="flex flex-wrap gap-2">
                    {ordered.map((image, i) => (
                        <button
                            key={image.id ?? image.url}
                            type="button"
                            onClick={() => setIndex(i)}
                            className={`overflow-hidden rounded border ${
                                i === index
                                    ? 'border-indigo-500 ring-1 ring-indigo-500'
                                    : 'border-transparent'
                            }`}
                            aria-label={t('products.galleryThumb', {
                                n: i + 1,
                            })}
                        >
                            <img
                                src={image.url}
                                alt=""
                                loading="lazy"
                                className="h-14 w-14 object-cover"
                            />
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}
