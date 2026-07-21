<?php

namespace App\Models;

use App\Enums\TemplateStatus;
use App\Templates\TemplateAppearanceContract;
use App\Templates\TemplateConfiguration;
use Database\Factories\TemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Template extends Model implements TemplateAppearanceContract
{
    /** @use HasFactory<TemplateFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'preview_image_path',
        'version',
        'configuration',
        'status',
        'is_free',
        'price',
        'currency',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'configuration' => 'array',
            'status' => TemplateStatus::class,
            'is_free' => 'boolean',
            'price' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(StoreTemplateAssignment::class);
    }

    public function appearanceConfiguration(): TemplateConfiguration
    {
        /** @var array<string, mixed> $raw */
        $raw = is_array($this->configuration) ? $this->configuration : [];

        return TemplateConfiguration::fromArray($raw);
    }

    /**
     * @return array<string, mixed>
     */
    public function toRendererProps(): array
    {
        return $this->appearanceConfiguration()->toRendererProps();
    }

    public function isPublished(): bool
    {
        return $this->status === TemplateStatus::Published;
    }

    public function previewImageUrl(): ?string
    {
        if ($this->preview_image_path === null || $this->preview_image_path === '') {
            return null;
        }

        return Storage::disk('public')->url($this->preview_image_path);
    }

    /**
     * Catalog-safe payload (appearance only; no capability grants).
     *
     * @return array<string, mixed>
     */
    public function toCatalogPayload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'preview_image_url' => $this->previewImageUrl(),
            'version' => $this->version,
            'is_free' => $this->is_free,
            'price' => $this->price,
            'currency' => $this->currency,
            'sort_order' => $this->sort_order,
            'status' => $this->status?->value,
            'appearance' => $this->toRendererProps(),
        ];
    }
}
