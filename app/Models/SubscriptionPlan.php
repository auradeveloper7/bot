<?php

namespace App\Models;

use App\Billing\PlanConfiguration;
use App\Enums\BillingPeriod;
use App\Enums\PlanStatus;
use Database\Factories\SubscriptionPlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    /** @use HasFactory<SubscriptionPlanFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'billing_period',
        'price_minor',
        'currency',
        'trial_days',
        'configuration',
        'status',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'billing_period' => BillingPeriod::class,
            'status' => PlanStatus::class,
            'price_minor' => 'integer',
            'trial_days' => 'integer',
            'sort_order' => 'integer',
            'configuration' => 'array',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(StoreSubscription::class);
    }

    public function trials(): HasMany
    {
        return $this->hasMany(StoreTrial::class);
    }

    public function isSelectable(): bool
    {
        return $this->status === PlanStatus::Published;
    }

    public function planConfiguration(): PlanConfiguration
    {
        /** @var array<string, mixed> $raw */
        $raw = is_array($this->configuration) ? $this->configuration : [];

        return PlanConfiguration::fromArray($raw);
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'billing_period' => $this->billing_period?->value,
            'price_minor' => $this->price_minor,
            'currency' => $this->currency,
            'trial_days' => $this->trial_days,
            'configuration' => $this->configuration,
            'status' => $this->status?->value,
            'sort_order' => $this->sort_order,
        ];
    }
}
