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
    accentColor,
}: {
    images: GalleryImage[];
    alt: string;
    discountPercent?: number | null;
    accentColor?: string;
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
                className="aspect-square w-full rounded-2xl object-cover"
                discountPercent={discountPercent}
            />
        );
    }


    return (
        <div className="space-y-3">
            <div className="relative overflow-hidden rounded-2xl bg-public-overlay">
                <img
                    src={current.url}
                    alt={alt}
                    loading="lazy"
                    className="aspect-square max-h-[26rem] w-full object-cover"
                />
                {showBadge && <DiscountBadge percent={discountPercent} />}
            </div>
            {ordered.length > 1 && (
                <div className="flex gap-2 overflow-x-auto pb-1">
                    {ordered.map((image, i) => (
                        <button
                            key={image.id ?? image.url}
                            type="button"
                            onClick={() => setIndex(i)}
                            className={`shrink-0 overflow-hidden rounded-xl border-2 transition ${
                                i === index
                                    ? 'border-public-primary'
                                    : 'border-transparent opacity-70 hover:opacity-100'
                            }`}
                            style={
                                i === index && accentColor
                                    ? { borderColor: accentColor }
                                    : undefined
                            }
                            aria-label={t('products.galleryThumb', {
                                n: i + 1,
                            })}
                            aria-current={i === index ? 'true' : undefined}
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
