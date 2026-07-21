/**
 * Frontend product slug helper — mirrors server ProductSlug rules for live preview.
 * Server remains the source of truth for uniqueness and final normalization.
 */
const PERSIAN_MAP: Record<string, string> = {
    ا: 'a',
    آ: 'a',
    أ: 'a',
    إ: 'e',
    ء: '',
    ب: 'b',
    پ: 'p',
    ت: 't',
    ث: 's',
    ج: 'j',
    چ: 'ch',
    ح: 'h',
    خ: 'kh',
    د: 'd',
    ذ: 'z',
    ر: 'r',
    ز: 'z',
    ژ: 'zh',
    س: 's',
    ش: 'sh',
    ص: 's',
    ض: 'z',
    ط: 't',
    ظ: 'z',
    ع: 'a',
    غ: 'gh',
    ف: 'f',
    ق: 'gh',
    ک: 'k',
    ك: 'k',
    گ: 'g',
    ل: 'l',
    م: 'm',
    ن: 'n',
    و: 'v',
    ؤ: 'o',
    ه: 'h',
    ة: 'h',
    ی: 'y',
    ي: 'y',
    ئ: 'y',
    '۰': '0',
    '۱': '1',
    '۲': '2',
    '۳': '3',
    '۴': '4',
    '۵': '5',
    '۶': '6',
    '۷': '7',
    '۸': '8',
    '۹': '9',
};

function transliterate(value: string): string {
    return value
        .split('')
        .map((char) => PERSIAN_MAP[char] ?? char)
        .join('');
}

function shortId(): string {
    return Math.random().toString(16).slice(2, 10);
}

export function slugifyProductName(source: string): string {
    const trimmed = source.trim();
    if (!trimmed) {
        return `product-${shortId()}`;
    }

    let slug = transliterate(trimmed)
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '');

    if (!slug || !/[a-z0-9]/.test(slug)) {
        slug = `product-${shortId()}`;
    }

    return slug.slice(0, 180);
}
