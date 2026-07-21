<?php

namespace App\Models;

use App\Enums\FeatureStatus;
use App\Features\FeatureConfiguration;
use Database\Factories\FeatureFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Feature extends Model
{
    /** @use HasFactory<FeatureFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'feature_category_id',
        'name',
        'slug',
        'key',
        'description',
        'status',
        'configuration',
        'is_visible',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => FeatureStatus::class,
            'configuration' => 'array',
            'is_visible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FeatureCategory::class, 'feature_category_id');
    }

    public function storeFeatures(): HasMany
    {
        return $this->hasMany(StoreFeature::class);
    }

    public function storeEntitlements(): HasMany
    {
        return $this->hasMany(StoreEntitlement::class);
    }

    public function appearanceConfiguration(): FeatureConfiguration
    {
        /** @var array<string, mixed> $raw */
        $raw = is_array($this->configuration) ? $this->configuration : [];

        return FeatureConfiguration::fromArray($raw);
    }

    public function isDisabled(): bool
    {
        return $this->status === FeatureStatus::Disabled;
    }

    public function isOwnerActivatable(): bool
    {
        return $this->status === FeatureStatus::Free
            && $this->is_visible
            && ! $this->isDisabled();
    }

    public function isCatalogVisible(): bool
    {
        return $this->is_visible && ! $this->isDisabled();
    }

    /**
     * @return array<string, mixed>
     */
    public function toCatalogPayload(?StoreFeature $assignment = null): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'key' => $this->key,
            'description' => $this->description,
            'status' => $this->status?->value,
            'is_visible' => $this->is_visible,
            'sort_order' => $this->sort_order,
            'owner_activatable' => $this->isOwnerActivatable(),
            'category' => $this->category?->toCatalogPayload(),
            'configuration' => $this->appearanceConfiguration()->toArray(),
            'assignment' => $assignment === null ? null : [
                'is_active' => $assignment->is_active,
                'source_status' => $assignment->source_status,
                'activated_at' => $assignment->activated_at?->toIso8601String(),
            ],
        ];
    }
}
