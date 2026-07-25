/**
 * Mini App product image resolver (UI-only).
 * Prefer real API/storage URLs; fall back to slug-mapped demo assets for portfolio preview.
 */
export const MINIAPP_PRODUCT_IMAGES: Record<string, string> = {
    'leather-wallet': '/images/miniapp/products/leather-wallet.jpg',
    'wireless-headphones': '/images/miniapp/products/wireless-headphones.jpg',
    'wool-scarf': '/images/miniapp/products/wool-scarf.jpg',
    'online-business-pack': '/images/miniapp/products/online-business-pack.jpg',
    'ceramic-mug': '/images/miniapp/products/ceramic-mug.jpg',
    'telegram-shop-kit': '/images/miniapp/products/telegram-shop-kit.jpg',
};

export const MINIAPP_FEATURED_SLUGS = new Set([
    'leather-wallet',
    'wireless-headphones',
    'online-business-pack',
    'telegram-shop-kit',
]);

export const MINIAPP_DEMO_IMAGES = [
    '/images/miniapp/demo-1.svg',
    '/images/miniapp/demo-2.svg',
    '/images/miniapp/demo-3.svg',
    '/images/miniapp/demo-4.svg',
    '/images/miniapp/demo-5.svg',
    '/images/miniapp/demo-6.svg',
] as const;

function seedIndex(seed: string): number {
    let hash = 0;
    for (let i = 0; i < seed.length; i += 1) {
        hash = (hash + seed.charCodeAt(i) * (i + 1)) % MINIAPP_DEMO_IMAGES.length;
    }
    return hash;
}

/** Returns API image when present; otherwise a slug-mapped or deterministic demo image. */
export function resolveMiniAppProductImage(
    imageUrl: string | null | undefined,
    seed = 'product',
): string {
    if (typeof imageUrl === 'string' && imageUrl.trim() !== '') {
        return imageUrl.trim();
    }

    if (MINIAPP_PRODUCT_IMAGES[seed]) {
        return MINIAPP_PRODUCT_IMAGES[seed];
    }

    return MINIAPP_DEMO_IMAGES[seedIndex(seed)];
}

export function isMiniAppFeaturedProduct(slug: string): boolean {
    return MINIAPP_FEATURED_SLUGS.has(slug);
}

/** Extract bullet features from a product description (UI helper). */
export function extractProductFeatures(description: string | null | undefined): string[] {
    if (!description) {
        return [];
    }

    return description
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line.startsWith('•') || line.startsWith('-') || line.startsWith('*'))
        .map((line) => line.replace(/^[•\-*]\s*/, ''))
        .filter(Boolean);
}

export function productDescriptionBody(description: string | null | undefined): string {
    if (!description) {
        return '';
    }

    return description
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line && !line.startsWith('•') && !line.startsWith('-') && !line.startsWith('*'))
        .join('\n')
        .trim();
}
