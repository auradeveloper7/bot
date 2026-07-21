<?php

namespace App\Catalog;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use App\Models\User;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Trusted gallery management — public media only, never digital private files.
 */
final class ProductImageService
{
    public function __construct(
        private readonly CurrentStoreResolver $stores,
        private readonly ProductImageStorage $storage,
    ) {}

    /**
     * @return Collection<int, ProductImage>
     */
    public function listForActor(User $actor, Product $product): Collection
    {
        $store = $this->resolveStore($actor);
        $product = $this->assertProductInStore($store, $product);

        if (! Gate::forUser($actor)->allows('view', $product)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return ProductImage::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return Collection<int, ProductImage>
     */
    public function uploadMany(User $actor, Product $product, array $files): Collection
    {
        $store = $this->resolveStore($actor);
        $product = $this->assertProductInStore($store, $product);

        if (! Gate::forUser($actor)->allows('manageImages', $product)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($files === []) {
            throw ValidationException::withMessages([
                'images' => 'Select at least one image to upload.',
            ]);
        }

        return DB::transaction(function () use ($store, $product, $files): Collection {
            $existing = ProductImage::query()
                ->where('store_id', $store->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->count();

            if ($existing + count($files) > ProductImageStorage::MAX_PER_PRODUCT) {
                throw ValidationException::withMessages([
                    'images' => 'A product may have at most '.ProductImageStorage::MAX_PER_PRODUCT.' images.',
                ]);
            }

            $maxSort = (int) ProductImage::query()
                ->where('store_id', $store->id)
                ->where('product_id', $product->id)
                ->max('sort_order');

            $hasPrimary = ProductImage::query()
                ->where('store_id', $store->id)
                ->where('product_id', $product->id)
                ->where('is_primary', true)
                ->exists();

            $created = collect();

            foreach ($files as $index => $file) {
                if (! $file instanceof UploadedFile) {
                    throw ValidationException::withMessages([
                        'images' => 'Invalid image upload.',
                    ]);
                }

                $path = $this->storage->store($store, $product, $file);
                $makePrimary = ! $hasPrimary && $index === 0;

                $image = ProductImage::query()->create([
                    'store_id' => $store->id,
                    'product_id' => $product->id,
                    'storage_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => (string) $file->getMimeType(),
                    'size_bytes' => (int) $file->getSize(),
                    'sort_order' => $maxSort + $index + 1,
                    'is_primary' => $makePrimary,
                ]);

                if ($makePrimary) {
                    $hasPrimary = true;
                }

                $created->push($image);
            }

            return $created;
        });
    }

    public function setPrimary(User $actor, Product $product, ProductImage $image): ProductImage
    {
        $store = $this->resolveStore($actor);
        $product = $this->assertProductInStore($store, $product);
        $image = $this->assertImageInProduct($store, $product, $image);

        if (! Gate::forUser($actor)->allows('manageImages', $product)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return DB::transaction(function () use ($store, $product, $image): ProductImage {
            ProductImage::query()
                ->where('store_id', $store->id)
                ->where('product_id', $product->id)
                ->where('is_primary', true)
                ->update(['is_primary' => false]);

            $image->is_primary = true;
            $image->save();

            return $image->fresh();
        });
    }

    /**
     * @param  list<int>  $orderedIds
     */
    public function reorder(User $actor, Product $product, array $orderedIds): void
    {
        $store = $this->resolveStore($actor);
        $product = $this->assertProductInStore($store, $product);

        if (! Gate::forUser($actor)->allows('manageImages', $product)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $orderedIds = array_values(array_unique(array_map('intval', $orderedIds)));

        DB::transaction(function () use ($store, $product, $orderedIds): void {
            $images = ProductImage::query()
                ->where('store_id', $store->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($images->count() !== count($orderedIds)
                || $images->keys()->sort()->values()->all() !== collect($orderedIds)->sort()->values()->all()
            ) {
                throw ValidationException::withMessages([
                    'ordered_ids' => 'Image order must include every image for this product exactly once.',
                ]);
            }

            foreach ($orderedIds as $index => $id) {
                /** @var ProductImage $image */
                $image = $images->get($id);
                $image->sort_order = $index;
                $image->save();
            }
        });
    }

    public function delete(User $actor, Product $product, ProductImage $image): void
    {
        $store = $this->resolveStore($actor);
        $product = $this->assertProductInStore($store, $product);
        $image = $this->assertImageInProduct($store, $product, $image);

        if (! Gate::forUser($actor)->allows('manageImages', $product)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        DB::transaction(function () use ($store, $product, $image): void {
            $path = $image->storage_path;
            $wasPrimary = (bool) $image->is_primary;
            $image->delete();
            $this->storage->deleteIfOwned($store, $product, $path);

            if ($wasPrimary) {
                $next = ProductImage::query()
                    ->where('store_id', $store->id)
                    ->where('product_id', $product->id)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->first();
                if ($next !== null) {
                    $next->is_primary = true;
                    $next->save();
                }
            }
        });
    }

    /**
     * Apply unified create/edit gallery changes in one trusted transaction.
     *
     * @param  list<UploadedFile>  $newFiles
     * @param  list<int>  $removeImageIds
     * @param  list<string>  $imageOrder  Keys: existing:{id} or new:{index}
     */
    public function syncFromForm(
        User $actor,
        Product $product,
        array $newFiles,
        array $removeImageIds,
        array $imageOrder,
        ?string $primaryKey,
    ): void {
        $store = $this->resolveStore($actor);
        $product = $this->assertProductInStore($store, $product);

        if (! Gate::forUser($actor)->allows('manageImages', $product)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $newFiles = array_values($newFiles);
        $removeImageIds = array_values(array_unique(array_map('intval', $removeImageIds)));
        $imageOrder = array_values($imageOrder);

        /** @var list<string> $storedPaths */
        $storedPaths = [];
        $committed = false;

        try {
            DB::transaction(function () use (
                $store,
                $product,
                $newFiles,
                $removeImageIds,
                $imageOrder,
                $primaryKey,
                &$storedPaths,
            ): void {
                $images = ProductImage::query()
                    ->where('store_id', $store->id)
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->keyBy('id');

                foreach ($removeImageIds as $id) {
                    if (! $images->has($id)) {
                        throw ValidationException::withMessages([
                            'remove_image_ids' => 'One or more images do not belong to this product.',
                        ]);
                    }
                }

                $remainingCount = $images->count() - count($removeImageIds);
                if ($remainingCount + count($newFiles) > ProductImageStorage::MAX_PER_PRODUCT) {
                    throw ValidationException::withMessages([
                        'images' => 'A product may have at most '.ProductImageStorage::MAX_PER_PRODUCT.' images.',
                    ]);
                }

                foreach ($removeImageIds as $id) {
                    /** @var ProductImage $image */
                    $image = $images->get($id);
                    $path = $image->storage_path;
                    $image->delete();
                    $this->storage->deleteIfOwned($store, $product, $path);
                    $images->forget($id);
                }

                /** @var array<string, int> $newKeyToId */
                $newKeyToId = [];
                $maxSort = (int) ProductImage::query()
                    ->where('store_id', $store->id)
                    ->where('product_id', $product->id)
                    ->max('sort_order');

                foreach ($newFiles as $index => $file) {
                    if (! $file instanceof UploadedFile) {
                        throw ValidationException::withMessages([
                            'images' => 'Invalid image upload.',
                        ]);
                    }

                    $path = $this->storage->store($store, $product, $file);
                    $storedPaths[] = $path;

                    $image = ProductImage::query()->create([
                        'store_id' => $store->id,
                        'product_id' => $product->id,
                        'storage_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => (string) $file->getMimeType(),
                        'size_bytes' => (int) $file->getSize(),
                        'sort_order' => $maxSort + $index + 1,
                        'is_primary' => false,
                    ]);

                    $newKeyToId['new:'.$index] = $image->id;
                    $images->put($image->id, $image);
                }

                if ($images->isEmpty()) {
                    return;
                }

                $orderedIds = $this->resolveOrderedIds($images, $removeImageIds, $imageOrder, $newKeyToId);

                foreach ($orderedIds as $sortIndex => $id) {
                    /** @var ProductImage $image */
                    $image = $images->get($id);
                    $image->sort_order = $sortIndex;
                    $image->save();
                }

                $primaryId = $this->resolvePrimaryId($primaryKey, $orderedIds, $newKeyToId);

                ProductImage::query()
                    ->where('store_id', $store->id)
                    ->where('product_id', $product->id)
                    ->update(['is_primary' => false]);

                ProductImage::query()
                    ->whereKey($primaryId)
                    ->update(['is_primary' => true]);
            });

            $committed = true;
        } catch (\Throwable $e) {
            if (! $committed) {
                foreach ($storedPaths as $path) {
                    try {
                        $this->storage->deleteIfOwned($store, $product, $path);
                    } catch (\Throwable) {
                        // Best-effort cleanup for orphaned uploads.
                    }
                }
            }

            throw $e;
        }
    }

    /**
     * @param  Collection<int, ProductImage>  $images
     * @param  list<int>  $removeImageIds
     * @param  list<string>  $imageOrder
     * @param  array<string, int>  $newKeyToId
     * @return list<int>
     */
    private function resolveOrderedIds(
        Collection $images,
        array $removeImageIds,
        array $imageOrder,
        array $newKeyToId,
    ): array {
        if ($imageOrder === []) {
            return $images->sortBy('sort_order')->pluck('id')->values()->all();
        }

        $orderedIds = [];

        foreach ($imageOrder as $key) {
            if (str_starts_with($key, 'existing:')) {
                $id = (int) substr($key, 9);
                if (! $images->has($id) || in_array($id, $removeImageIds, true)) {
                    throw ValidationException::withMessages([
                        'image_order' => 'Image order references an invalid existing image.',
                    ]);
                }
                $orderedIds[] = $id;
            } elseif (str_starts_with($key, 'new:')) {
                if (! array_key_exists($key, $newKeyToId)) {
                    throw ValidationException::withMessages([
                        'image_order' => 'Image order references an invalid new upload.',
                    ]);
                }
                $orderedIds[] = $newKeyToId[$key];
            } else {
                throw ValidationException::withMessages([
                    'image_order' => 'Image order contains an invalid entry.',
                ]);
            }
        }

        $expected = $images->keys()->sort()->values()->all();
        $actual = collect($orderedIds)->sort()->values()->all();

        if ($expected !== $actual) {
            throw ValidationException::withMessages([
                'image_order' => 'Image order must include every image for this product exactly once.',
            ]);
        }

        return $orderedIds;
    }

    /**
     * @param  list<int>  $orderedIds
     * @param  array<string, int>  $newKeyToId
     */
    private function resolvePrimaryId(?string $primaryKey, array $orderedIds, array $newKeyToId): int
    {
        if ($primaryKey !== null && $primaryKey !== '') {
            if (str_starts_with($primaryKey, 'existing:')) {
                return (int) substr($primaryKey, 9);
            }

            if (str_starts_with($primaryKey, 'new:') && array_key_exists($primaryKey, $newKeyToId)) {
                return $newKeyToId[$primaryKey];
            }

            throw ValidationException::withMessages([
                'primary_image' => 'Primary image selection is invalid.',
            ]);
        }

        if ($orderedIds === []) {
            throw ValidationException::withMessages([
                'primary_image' => 'Primary image selection is required when images are present.',
            ]);
        }

        return $orderedIds[0];
    }

    private function resolveStore(User $actor): Store
    {
        $store = $this->stores->resolve($actor);

        if ($store === null || ! Gate::forUser($actor)->allows('viewAny', [Product::class, $store])) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    private function assertProductInStore(Store $store, Product $product): Product
    {
        if ((int) $product->store_id !== (int) $store->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $product->loadMissing('store');
    }

    private function assertImageInProduct(Store $store, Product $product, ProductImage $image): ProductImage
    {
        if ((int) $image->store_id !== (int) $store->id
            || (int) $image->product_id !== (int) $product->id
        ) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $image;
    }
}
