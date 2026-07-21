<?php

namespace App\Catalog;

use App\Models\Product;
use App\Models\Store;

/**
 * Store-scoped product slug normalization and uniqueness.
 */
final class ProductSlug
{
    /**
     * Build a URL-safe slug from a product name or manual slug source.
     * Uses Persian→Latin transliteration when practical; otherwise a stable fallback.
     */
    public static function normalize(string $source): string
    {
        $source = trim($source);
        if ($source === '') {
            return self::fallback();
        }

        $latin = self::transliterate($source);
        $slug = strtolower($latin);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = preg_replace('/-+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');

        if ($slug === '' || ! preg_match('/[a-z0-9]/', $slug)) {
            return self::fallback();
        }

        return substr($slug, 0, 180);
    }

    /**
     * Ensure the slug is unique within the store by appending -2, -3, …
     */
    public static function uniqueForStore(Store $store, string $slug, ?int $ignoreProductId = null): string
    {
        $base = self::normalize($slug);
        $candidate = $base;
        $suffix = 2;

        while (self::exists($store, $candidate, $ignoreProductId)) {
            $trimmed = substr($base, 0, max(1, 180 - (strlen((string) $suffix) + 1)));
            $candidate = $trimmed.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    public static function fallback(): string
    {
        return 'product-'.bin2hex(random_bytes(4));
    }

    private static function exists(Store $store, string $slug, ?int $ignoreProductId): bool
    {
        $query = Product::query()
            ->where('store_id', $store->id)
            ->where('slug', $slug);

        if ($ignoreProductId !== null) {
            $query->whereKeyNot($ignoreProductId);
        }

        return $query->exists();
    }

    private static function transliterate(string $value): string
    {
        $map = [
            'ا' => 'a', 'آ' => 'a', 'أ' => 'a', 'إ' => 'e', 'ء' => '',
            'ب' => 'b', 'پ' => 'p', 'ت' => 't', 'ث' => 's',
            'ج' => 'j', 'چ' => 'ch', 'ح' => 'h', 'خ' => 'kh',
            'د' => 'd', 'ذ' => 'z', 'ر' => 'r', 'ز' => 'z', 'ژ' => 'zh',
            'س' => 's', 'ش' => 'sh', 'ص' => 's', 'ض' => 'z',
            'ط' => 't', 'ظ' => 'z', 'ع' => 'a', 'غ' => 'gh',
            'ف' => 'f', 'ق' => 'gh', 'ک' => 'k', 'ك' => 'k', 'گ' => 'g',
            'ل' => 'l', 'م' => 'm', 'ن' => 'n', 'و' => 'v', 'ؤ' => 'o',
            'ه' => 'h', 'ة' => 'h', 'ی' => 'y', 'ي' => 'y', 'ئ' => 'y',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            'ً' => '', 'ٌ' => '', 'ٍ' => '', 'َ' => '', 'ُ' => '', 'ِ' => '',
            'ّ' => '', 'ْ' => '', 'ـ' => '',
        ];

        return strtr($value, $map);
    }
}
