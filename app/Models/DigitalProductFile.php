<?php

namespace App\Models;

use Database\Factories\DigitalProductFileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalProductFile extends Model
{
    /** @use HasFactory<DigitalProductFileFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'product_id',
        'original_name',
        'stored_name',
        'storage_path',
        'mime_type',
        'size_bytes',
        'sort_order',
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
     * Safe payload — never includes storage_path.
     *
     * @return array<string, mixed>
     */
    public function toSafePayload(): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'original_name' => $this->original_name,
            'stored_name' => $this->stored_name,
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'sort_order' => $this->sort_order,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $array = parent::toArray();
        unset($array['storage_path']);

        return $array;
    }
}
