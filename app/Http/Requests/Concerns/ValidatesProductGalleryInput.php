<?php

namespace App\Http\Requests\Concerns;

trait ValidatesProductGalleryInput
{
    /**
     * @return array<string, mixed>
     */
    protected function galleryRules(): array
    {
        return [
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer'],
            'image_order' => ['nullable', 'array', 'max:10'],
            'image_order.*' => ['string', 'regex:/^(existing:\d+|new:\d+)$/'],
            'primary_image' => ['nullable', 'string', 'regex:/^(existing:\d+|new:\d+)$/'],
        ];
    }

    public function hasGalleryInput(): bool
    {
        return $this->hasFile('images')
            || $this->filled('remove_image_ids')
            || $this->filled('image_order')
            || $this->filled('primary_image');
    }

    /**
     * @return list<\Illuminate\Http\UploadedFile>
     */
    public function newImages(): array
    {
        $files = $this->file('images', []);

        return is_array($files) ? array_values($files) : [];
    }

    /**
     * @return list<int>
     */
    public function removeImageIds(): array
    {
        $ids = $this->input('remove_image_ids', []);

        if (! is_array($ids)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * @return list<string>
     */
    public function imageOrder(): array
    {
        $order = $this->input('image_order', []);

        if (! is_array($order)) {
            return [];
        }

        return array_values(array_map('strval', $order));
    }

    public function primaryImageKey(): ?string
    {
        $key = $this->input('primary_image');

        return is_string($key) && $key !== '' ? $key : null;
    }
}
