<?php

namespace App\Templates;

use App\Models\Template;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Preview images for platform templates (not store-scoped).
 */
final class TemplatePreviewImageStorage
{
    public const DISK = 'public';

    public const MAX_BYTES = 2_097_152;

    /** @var list<string> */
    public const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public function store(Template $template, UploadedFile $file): string
    {
        $this->assertValidImage($file);

        $directory = 'templates/'.$template->id;
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'png');
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw ValidationException::withMessages([
                'preview_image' => 'Preview image must be JPEG, PNG, or WebP.',
            ]);
        }

        $filename = 'preview_'.bin2hex(random_bytes(8)).'.'.$extension;
        $path = $file->storeAs($directory, $filename, self::DISK);

        if (! is_string($path) || $path === '' || ! str_starts_with(str_replace('\\', '/', $path), $directory.'/')) {
            throw new RuntimeException('Failed to store template preview image.');
        }

        return $path;
    }

    public function deleteIfOwned(Template $template, ?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        $normalized = str_replace('\\', '/', ltrim($path, '/'));
        $prefix = 'templates/'.$template->id.'/';
        if (! str_starts_with($normalized, $prefix) || str_contains($normalized, '..')) {
            throw new RuntimeException('Refusing to delete a preview image outside this template.');
        }

        Storage::disk(self::DISK)->delete($path);
    }

    private function assertValidImage(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'preview_image' => 'Preview image upload failed.',
            ]);
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'preview_image' => 'Preview image must be at most 2 MB.',
            ]);
        }

        $mime = $file->getMimeType();
        if (! is_string($mime) || ! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'preview_image' => 'Preview image must be JPEG, PNG, or WebP.',
            ]);
        }

        if (@getimagesize($file->getRealPath() ?: '') === false) {
            throw ValidationException::withMessages([
                'preview_image' => 'Preview file is not a valid image.',
            ]);
        }
    }
}
