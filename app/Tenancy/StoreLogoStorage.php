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
        $this->assertValidImage($file);

        $directory = $this->directory($store);
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw ValidationException::withMessages([
                'logo' => 'Logo must be a JPEG, PNG, or WebP image.',
            ]);
        }

        $filename = 'logo_'.bin2hex(random_bytes(8)).'.'.$extension;
        $path = $file->storeAs($directory, $filename, self::DISK);

        if (! is_string($path) || $path === '' || ! $this->belongsToStore($store, $path)) {
            throw new RuntimeException('Failed to store store logo.');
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

    private function assertValidImage(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'logo' => 'Logo upload failed.',
            ]);
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'logo' => 'Logo must be at most 2 MB.',
            ]);
        }

        $mime = $file->getMimeType();
        if (! is_string($mime) || ! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'logo' => 'Logo must be a JPEG, PNG, or WebP image.',
            ]);
        }

        $imageInfo = @getimagesize($file->getRealPath() ?: '');
        if ($imageInfo === false) {
            throw ValidationException::withMessages([
                'logo' => 'Logo file is not a valid image.',
            ]);
        }
    }
}
