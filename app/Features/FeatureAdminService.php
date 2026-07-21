<?php

namespace App\Features;

use App\Enums\FeatureStatus;
use App\Models\Feature;
use App\Models\FeatureCategory;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Trusted platform-admin feature + category management. No payments.
 */
final class FeatureAdminService
{
    public function __construct(
        private readonly BusinessRuleEngine $rules,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function createCategory(User $actor, array $input): FeatureCategory
    {
        $this->authorizeManage($actor);

        $name = trim((string) ($input['name'] ?? ''));
        $slug = Str::slug((string) ($input['slug'] ?? $name));
        if ($name === '' || $slug === '') {
            throw ValidationException::withMessages(['name' => 'Category name is required.']);
        }

        return FeatureCategory::query()->create([
            'name' => $name,
            'slug' => $slug,
            'description' => isset($input['description']) ? (string) $input['description'] : null,
            'sort_order' => (int) ($input['sort_order'] ?? 0),
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function createFeature(User $actor, array $input): Feature
    {
        $this->authorizeManage($actor);
        $payload = $this->normalizeFeature($input, requireConfig: true);

        return Feature::query()->create($payload);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateFeature(User $actor, Feature $feature, array $input): Feature
    {
        $this->authorizeManage($actor);
        $payload = $this->normalizeFeature($input, requireConfig: isset($input['configuration']));

        $feature->fill($payload);
        $feature->save();

        return $feature->refresh();
    }

    public function disableFeature(User $actor, Feature $feature): Feature
    {
        $this->authorizeManage($actor);
        $feature->status = FeatureStatus::Disabled;
        $feature->is_visible = false;
        $feature->save();

        return $feature->refresh();
    }

    private function authorizeManage(User $actor): void
    {
        if (! Gate::forUser($actor)->allows('managePlatformFeatures', Feature::class)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function normalizeFeature(array $input, bool $requireConfig): array
    {
        $payload = [];

        if (array_key_exists('feature_category_id', $input)) {
            $payload['feature_category_id'] = (int) $input['feature_category_id'];
            if (! FeatureCategory::query()->whereKey($payload['feature_category_id'])->exists()) {
                throw ValidationException::withMessages([
                    'feature_category_id' => 'Feature category not found.',
                ]);
            }
        }

        foreach (['name', 'description', 'key'] as $field) {
            if (array_key_exists($field, $input)) {
                $payload[$field] = is_string($input[$field]) ? trim($input[$field]) : $input[$field];
            }
        }

        if (array_key_exists('slug', $input)) {
            $payload['slug'] = Str::slug((string) $input['slug']);
        } elseif (isset($payload['name'])) {
            $payload['slug'] = Str::slug((string) $payload['name']);
        }

        if (isset($payload['key']) && is_string($payload['key'])) {
            $payload['key'] = Str::snake($payload['key']);
        }

        if (array_key_exists('status', $input)) {
            $status = FeatureStatus::from((string) $input['status']);
            $this->assertPriceTypeAllowed($status);
            $payload['status'] = $status;
        }

        if (array_key_exists('is_visible', $input)) {
            $payload['is_visible'] = (bool) $input['is_visible'];
        }

        if (array_key_exists('sort_order', $input)) {
            $payload['sort_order'] = (int) $input['sort_order'];
        }

        if ($requireConfig || array_key_exists('configuration', $input)) {
            if (! isset($input['configuration']) || ! is_array($input['configuration'])) {
                throw ValidationException::withMessages([
                    'configuration' => 'Feature configuration is required.',
                ]);
            }
            $payload['configuration'] = FeatureConfiguration::validateAndNormalize($input['configuration']);
        }

        if (isset($payload['name']) && $payload['name'] === '') {
            throw ValidationException::withMessages(['name' => 'Feature name is required.']);
        }

        return $payload;
    }

    private function assertPriceTypeAllowed(FeatureStatus $status): void
    {
        if ($status === FeatureStatus::Disabled) {
            return;
        }

        $map = [
            FeatureStatus::Free->value => 'free',
            FeatureStatus::Paid->value => 'permanent',
            FeatureStatus::Subscription->value => 'monthly',
            FeatureStatus::Lifetime->value => 'permanent',
            FeatureStatus::Gifted->value => 'gift',
        ];

        $priceType = $map[$status->value] ?? null;
        if ($priceType === null) {
            throw new RuntimeException('Unknown feature status.');
        }

        $decision = $this->rules->evaluate(
            'mkt.price_types',
            new EvaluationContext(candidate: $priceType),
        );

        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'status' => 'Feature status is not allowed by marketplace price types.',
            ]);
        }
    }
}
