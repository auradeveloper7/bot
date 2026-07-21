<?php

namespace App\Models;

use App\Catalog\ProductImageStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'product_id',
        'storage_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'sort_order',
        'is_primary',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'storage_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'sort_order' => 'integer',
            'is_primary' => 'boolean',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Safe payload — public URL only, never storage_path.
     *
     * @return array<string, mixed>
     */
    public function toSafePayload(): array
    {
        return [
            'id' => $this->id,
            'url' => app(ProductImageStorage::class)->publicUrl($this->storage_path),
            'is_primary' => (bool) $this->is_primary,
            'sort_order' => $this->sort_order,
            'mime_type' => $this->mime_type,
            'original_name' => $this->original_name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->toSafePayload();
    }
}
