<?php

namespace App\Catalog;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Store-scoped product gallery images on the public disk.
 * Paths never escape stores/{storeId}/products/{productId}/images/.
 */
final class ProductImageStorage
{
    public const DISK = 'public';

    public const MAX_BYTES = 5_242_880; // 5 MB

    public const MAX_PER_PRODUCT = 10;

    /** @var list<string> */
    public const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /** @var list<string> */
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public function store(Store $store, Product $product, UploadedFile $file): string
    {
        $this->assertValidImage($file);

        $directory = $this->directory($store, $product);
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: '');
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'images' => 'Product images must be JPEG, PNG, or WebP.',
            ]);
        }

        $filename = Str::uuid()->toString().'.'.$extension;
        $path = $file->storeAs($directory, $filename, self::DISK);

        if (! is_string($path) || $path === '' || ! $this->belongsToProduct($store, $product, $path)) {
            throw new RuntimeException('Failed to store product image.');
        }

        return $path;
    }

    public function deleteIfOwned(Store $store, Product $product, ?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        if (! $this->belongsToProduct($store, $product, $path)) {
            throw new RuntimeException('Refusing to delete an image outside this product.');
        }

        Storage::disk(self::DISK)->delete($path);
    }

    public function belongsToProduct(Store $store, Product $product, string $path): bool
    {
        $normalized = str_replace('\\', '/', ltrim($path, '/'));
        $prefix = $this->directory($store, $product).'/';

        return str_starts_with($normalized, $prefix)
            && ! str_contains($normalized, '..');
    }

    public function publicUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        // Root-relative so browsers resolve against the current origin
        // (e.g. http://127.0.0.1:8005), not a mismatched APP_URL host.
        $normalized = ltrim(str_replace('\\', '/', $path), '/');

        return '/storage/'.$normalized;
    }

    public function directory(Store $store, Product $product): string
    {
        return 'stores/'.$store->id.'/products/'.$product->id.'/images';
    }

    private function assertValidImage(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'images' => 'Image upload failed.',
            ]);
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'images' => 'Each product image must be at most 5 MB.',
            ]);
        }

        $mime = $file->getMimeType();
        if (! is_string($mime) || ! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'images' => 'Product images must be JPEG, PNG, or WebP.',
            ]);
        }

        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: '');
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'images' => 'Product images must be JPEG, PNG, or WebP.',
            ]);
        }

        $imageInfo = @getimagesize($file->getRealPath() ?: '');
        if ($imageInfo === false) {
            throw ValidationException::withMessages([
                'images' => 'Uploaded file is not a valid image.',
            ]);
        }

        $detectedMime = $imageInfo['mime'] ?? null;
        if (! is_string($detectedMime) || ! in_array($detectedMime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'images' => 'Image MIME type does not match an allowed image format.',
            ]);
        }

        if ($detectedMime !== $mime) {
            throw ValidationException::withMessages([
                'images' => 'Image MIME type does not match file contents.',
            ]);
        }
    }
}
