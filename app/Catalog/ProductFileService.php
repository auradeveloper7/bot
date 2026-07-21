<?php

namespace App\Catalog;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Entitlements\EntitlementEvaluationService;
use App\Models\DigitalProductFile;
use App\Models\Feature;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Private digital product files. No public URLs. Tenant-isolated.
 */
final class ProductFileService
{
    public const DISK = 'local';

    public function __construct(
        private readonly ProductCatalogService $catalog,
        private readonly BusinessRuleEngine $rules,
        private readonly EntitlementEvaluationService $entitlements,
    ) {}

    /**
     * @return Collection<int, DigitalProductFile>
     */
    public function listForActor(User $actor, Product $product): Collection
    {
        $product = $this->resolveDigitalProduct($actor, $product);
        $this->authorizeManage($actor, $product);

        return DigitalProductFile::query()
            ->where('store_id', $product->store_id)
            ->where('product_id', $product->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function upload(User $actor, Product $product, UploadedFile $file, ?int $sortOrder = null): DigitalProductFile
    {
        $product = $this->resolveDigitalProduct($actor, $product);
        $this->authorizeManage($actor, $product);
        $this->assertNotArchived($product);
        $this->assertDigitalDeliveryEntitlement($product->store_id);
        $this->assertCanAddFile($product, $file);

        return DB::transaction(function () use ($product, $file, $sortOrder): DigitalProductFile {
            Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            $meta = $this->storePrivateFile($product, $file);

            return DigitalProductFile::query()->create([
                'store_id' => $product->store_id,
                'product_id' => $product->id,
                'original_name' => $meta['original_name'],
                'stored_name' => $meta['stored_name'],
                'storage_path' => $meta['storage_path'],
                'mime_type' => $meta['mime_type'],
                'size_bytes' => $meta['size_bytes'],
                'sort_order' => $sortOrder ?? $this->nextSortOrder($product),
            ]);
        });
    }

    public function replace(User $actor, DigitalProductFile $existing, UploadedFile $file): DigitalProductFile
    {
        $product = $this->resolveDigitalProduct($actor, $existing->product);
        $existing = $this->assertFileInProduct($product, $existing);
        $this->authorizeManage($actor, $product);
        $this->assertNotArchived($product);
        $this->assertDigitalDeliveryEntitlement($product->store_id);
        $this->assertFileValid($product, $file, excludingFileId: $existing->id);

        return DB::transaction(function () use ($product, $existing, $file): DigitalProductFile {
            $locked = DigitalProductFile::query()
                ->where('store_id', $product->store_id)
                ->where('product_id', $product->id)
                ->whereKey($existing->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousPath = $locked->storage_path;
            $meta = $this->storePrivateFile($product, $file);

            $locked->original_name = $meta['original_name'];
            $locked->stored_name = $meta['stored_name'];
            $locked->storage_path = $meta['storage_path'];
            $locked->mime_type = $meta['mime_type'];
            $locked->size_bytes = $meta['size_bytes'];
            $locked->save();

            $this->deleteStoragePathIfOwned($product, $previousPath);

            return $locked->refresh();
        });
    }

    public function delete(User $actor, DigitalProductFile $file): void
    {
        $product = $this->resolveDigitalProduct($actor, $file->product);
        $file = $this->assertFileInProduct($product, $file);
        $this->authorizeManage($actor, $product);

        DB::transaction(function () use ($product, $file): void {
            $locked = DigitalProductFile::query()
                ->where('store_id', $product->store_id)
                ->where('product_id', $product->id)
                ->whereKey($file->id)
                ->lockForUpdate()
                ->firstOrFail();

            $path = $locked->storage_path;
            $locked->delete();
            $this->deleteStoragePathIfOwned($product, $path);
        });
    }

    /**
     * Safe download foundation for future order delivery — authorized actors only, no public URL.
     */
    public function openDownload(User $actor, DigitalProductFile $file): DigitalFileDownload
    {
        $product = $this->resolveDigitalProduct($actor, $file->product);
        $file = $this->assertFileInProduct($product, $file);
        $this->authorizeManage($actor, $product);
        $this->assertDigitalDeliveryEntitlement($product->store_id);

        if (! $this->pathBelongsToProduct($product, $file->storage_path)) {
            throw new RuntimeException('Refusing to open a file outside this product.');
        }

        if (! Storage::disk(self::DISK)->exists($file->storage_path)) {
            throw new RuntimeException('Digital file is missing from storage.');
        }

        $stream = Storage::disk(self::DISK)->readStream($file->storage_path);
        if ($stream === false) {
            throw new RuntimeException('Unable to open digital file stream.');
        }

        return new DigitalFileDownload(
            stream: $stream,
            downloadName: $file->original_name,
            mimeType: $file->mime_type,
            sizeBytes: $file->size_bytes,
        );
    }

    private function resolveDigitalProduct(User $actor, ?Product $product): Product
    {
        if ($product === null) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $resolved = $this->catalog->findForActor($actor, $product->id);

        if ($resolved->product_type !== ProductType::Digital) {
            throw ValidationException::withMessages([
                'product' => 'Files can only be attached to digital products.',
            ]);
        }

        return $resolved->loadMissing('store');
    }

    private function assertFileInProduct(Product $product, DigitalProductFile $file): DigitalProductFile
    {
        if ((int) $file->store_id !== (int) $product->store_id
            || (int) $file->product_id !== (int) $product->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $file;
    }

    private function authorizeManage(User $actor, Product $product): void
    {
        if (! Gate::forUser($actor)->allows('manageFiles', $product)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    private function assertNotArchived(Product $product): void
    {
        if ($product->status === ProductStatus::Archived) {
            throw ValidationException::withMessages([
                'product' => 'Cannot modify files on an archived product.',
            ]);
        }
    }

    private function assertDigitalDeliveryEntitlement(int $storeId): void
    {
        $feature = Feature::query()->where('key', ProductCatalogService::DIGITAL_FEATURE_KEY)->first();
        if ($feature === null) {
            throw ValidationException::withMessages([
                'feature' => 'Digital delivery feature is not configured.',
            ]);
        }

        $store = Store::query()->find($storeId);
        if ($store === null || ! $this->entitlements->isActive($store, ProductCatalogService::DIGITAL_FEATURE_KEY)) {
            throw ValidationException::withMessages([
                'feature' => 'Active digital_delivery entitlement is required. It is not enabled automatically.',
            ]);
        }
    }

    private function assertCanAddFile(Product $product, UploadedFile $file): void
    {
        $count = DigitalProductFile::query()->where('product_id', $product->id)->count();
        $decision = $this->rules->evaluate(
            'file.max_files_per_digital_product',
            new EvaluationContext(storeId: $product->store_id, proposedUsage: $count + 1),
        );
        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'file' => 'Maximum files per digital product reached.',
            ]);
        }

        $this->assertFileValid($product, $file);
        $this->assertTotalStorage($product, $file->getSize() ?: 0);
    }

    private function assertFileValid(Product $product, UploadedFile $file, ?int $excludingFileId = null): void
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages(['file' => 'File upload failed.']);
        }

        $maxMb = $this->rules->effectiveValue(
            'file.max_size_mb',
            new EvaluationContext(storeId: $product->store_id),
        );
        $maxBytes = is_numeric($maxMb) ? (int) $maxMb * 1024 * 1024 : 0;
        if ($maxBytes <= 0 || ($file->getSize() ?: 0) > $maxBytes) {
            throw ValidationException::withMessages([
                'file' => 'File exceeds the maximum allowed size.',
            ]);
        }

        $mime = $file->getMimeType();
        if (! is_string($mime) || $mime === '') {
            throw ValidationException::withMessages(['file' => 'Unable to determine file type.']);
        }

        $decision = $this->rules->evaluate(
            'file.allowed_mime_types',
            new EvaluationContext(storeId: $product->store_id, candidate: $mime),
        );
        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'file' => 'This file type is not allowed.',
            ]);
        }

        if ($excludingFileId !== null) {
            $this->assertTotalStorage($product, $file->getSize() ?: 0, $excludingFileId);
        }
    }

    private function assertTotalStorage(Product $product, int $incomingBytes, ?int $excludingFileId = null): void
    {
        $query = DigitalProductFile::query()->where('store_id', $product->store_id);
        if ($excludingFileId !== null) {
            $query->whereKeyNot($excludingFileId);
        }
        $used = (int) $query->sum('size_bytes');
        $maxMb = $this->rules->effectiveValue(
            'file.max_total_storage_mb',
            new EvaluationContext(storeId: $product->store_id),
        );
        $maxBytes = is_numeric($maxMb) ? (int) $maxMb * 1024 * 1024 : 0;
        if ($maxBytes > 0 && ($used + $incomingBytes) > $maxBytes) {
            throw ValidationException::withMessages([
                'file' => 'Store digital storage limit would be exceeded.',
            ]);
        }
    }

    /**
     * @return array{original_name: string, stored_name: string, storage_path: string, mime_type: string, size_bytes: int}
     */
    private function storePrivateFile(Product $product, UploadedFile $file): array
    {
        $mime = (string) $file->getMimeType();
        $original = $this->sanitizeOriginalName($file->getClientOriginalName() ?: 'file');
        $extension = strtolower($file->guessExtension() ?: pathinfo($original, PATHINFO_EXTENSION) ?: 'bin');
        $storedName = Str::uuid()->toString().'.'.$extension;
        $directory = $this->directory($product);

        $path = $file->storeAs($directory, $storedName, self::DISK);
        if (! is_string($path) || $path === '' || ! $this->pathBelongsToProduct($product, $path)) {
            throw new RuntimeException('Failed to store digital product file privately.');
        }

        return [
            'original_name' => $original,
            'stored_name' => $storedName,
            'storage_path' => $path,
            'mime_type' => $mime,
            'size_bytes' => (int) ($file->getSize() ?: 0),
        ];
    }

    private function deleteStoragePathIfOwned(Product $product, string $path): void
    {
        if (! $this->pathBelongsToProduct($product, $path)) {
            throw new RuntimeException('Refusing to delete a file outside this product.');
        }

        Storage::disk(self::DISK)->delete($path);
    }

    private function pathBelongsToProduct(Product $product, string $path): bool
    {
        $normalized = str_replace('\\', '/', ltrim($path, '/'));
        $prefix = $this->directory($product).'/';

        return str_starts_with($normalized, $prefix)
            && ! str_contains($normalized, '..');
    }

    private function directory(Product $product): string
    {
        return 'stores/'.$product->store_id.'/products/'.$product->id.'/files';
    }

    private function nextSortOrder(Product $product): int
    {
        $max = DigitalProductFile::query()->where('product_id', $product->id)->max('sort_order');

        return is_numeric($max) ? ((int) $max) + 1 : 0;
    }

    private function sanitizeOriginalName(string $name): string
    {
        $name = basename(str_replace(["\0", '\\'], '', $name));
        $name = trim($name);
        if ($name === '' || $name === '.' || $name === '..') {
            return 'file';
        }

        return mb_substr($name, 0, 180);
    }
}
