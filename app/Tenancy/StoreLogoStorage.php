<?php

namespace App\Tenancy;

use App\Models\Store;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Store-scoped logo files on the public disk. Paths never escape stores/{id}/.
 */
final class StoreLogoStorage
{
    public const DISK = 'public';

    public const MAX_BYTES = 2_097_152; // 2 MB

    /** @var list<string> */
    public const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public function store(Store $store, UploadedFile $file): string
    {
        return $this->storeNamed($store, $file, 'logo', 'logo');
    }

    public function storeBanner(Store $store, UploadedFile $file): string
    {
        return $this->storeNamed($store, $file, 'banner', 'banner');
    }

    /**
     * @param  non-empty-string  $prefix
     * @param  non-empty-string  $errorKey
     */
    public function storeNamed(Store $store, UploadedFile $file, string $prefix, string $errorKey): string
    {
        $this->assertValidImage($file, $errorKey);

        $directory = $this->directory($store);
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw ValidationException::withMessages([
                $errorKey => ucfirst($errorKey).' must be a JPEG, PNG, or WebP image.',
            ]);
        }

        $filename = $prefix.'_'.bin2hex(random_bytes(8)).'.'.$extension;
        $path = $file->storeAs($directory, $filename, self::DISK);

        if (! is_string($path) || $path === '' || ! $this->belongsToStore($store, $path)) {
            throw new RuntimeException('Failed to store store '.$errorKey.'.');
        }

        return $path;
    }

    public function deleteIfOwned(Store $store, ?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        if (! $this->belongsToStore($store, $path)) {
            throw new RuntimeException('Refusing to delete a logo outside this store.');
        }

        Storage::disk(self::DISK)->delete($path);
    }

    public function belongsToStore(Store $store, string $path): bool
    {
        $normalized = str_replace('\\', '/', ltrim($path, '/'));
        $prefix = $this->directory($store).'/';

        return str_starts_with($normalized, $prefix)
            && ! str_contains($normalized, '..');
    }

    public function publicUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', $path), '/');

        return '/storage/'.$normalized;
    }

    public function directory(Store $store): string
    {
        return 'stores/'.$store->id;
    }

    private function assertValidImage(UploadedFile $file, string $errorKey = 'logo'): void
    {
        $label = ucfirst($errorKey);

        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                $errorKey => $label.' upload failed.',
            ]);
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                $errorKey => $label.' must be at most 2 MB.',
            ]);
        }

        $mime = $file->getMimeType();
        if (! is_string($mime) || ! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                $errorKey => $label.' must be a JPEG, PNG, or WebP image.',
            ]);
        }

        $imageInfo = @getimagesize($file->getRealPath() ?: '');
        if ($imageInfo === false) {
            throw ValidationException::withMessages([
                $errorKey => $label.' file is not a valid image.',
            ]);
        }
    }
}
