<?php

namespace App\Http\Requests\Platform;

use App\Enums\FeatureStatus;
use App\Features\FeatureConfiguration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlatformFeatureUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        // Feature key is immutable after create (referenced by plan bindings).
        if ($this->route('feature') !== null) {
            $this->request->remove('key');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $feature = $this->route('feature');
        $featureId = is_object($feature) ? $feature->id : null;
        $isUpdate = $featureId !== null;

        $statusRule = $isUpdate
            ? Rule::enum(FeatureStatus::class)
            : Rule::in(array_values(array_filter(
                array_map(static fn (FeatureStatus $s) => $s->value, FeatureStatus::cases()),
                static fn (string $value) => $value !== FeatureStatus::Disabled->value,
            )));

        $rules = [
            'feature_category_id' => ['required', 'integer', 'exists:feature_categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'nullable',
                'string',
                'max:120',
                'alpha_dash',
                Rule::unique('features', 'slug')->ignore($featureId),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', $statusRule],
            'is_visible' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'icon' => ['required', 'string', Rule::in(FeatureConfiguration::ICONS)],
            'badge_label' => ['nullable', 'string', 'max:40'],
            'requires_wizard' => ['sometimes', 'boolean'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:32'],
        ];

        if (! $isUpdate) {
            $rules['key'] = [
                'required',
                'string',
                'max:128',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('features', 'key'),
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    public function featureInput(): array
    {
        $tags = $this->input('tags', []);
        if (! is_array($tags)) {
            $tags = [];
        }

        $input = [
            'feature_category_id' => (int) $this->input('feature_category_id'),
            'name' => $this->input('name'),
            'description' => $this->input('description'),
            'status' => $this->input('status'),
            'is_visible' => $this->boolean('is_visible', true),
            'configuration' => [
                'schema_version' => FeatureConfiguration::SCHEMA_VERSION,
                'ui' => [
                    'icon' => $this->input('icon'),
                    'badge_label' => $this->input('badge_label'),
                ],
                'flags' => [
                    'requires_wizard' => $this->boolean('requires_wizard'),
                ],
                'tags' => array_values($tags),
                'default_settings' => [],
            ],
        ];

        if ($this->filled('slug')) {
            $input['slug'] = $this->input('slug');
        }

        if ($this->filled('key') && ! $this->route('feature')) {
            $input['key'] = $this->input('key');
        }

        if ($this->exists('sort_order')) {
            $input['sort_order'] = (int) $this->input('sort_order', 0);
        }

        // Preserve existing default_settings on update when form does not edit them.
        $feature = $this->route('feature');
        if (is_object($feature) && is_array($feature->configuration)) {
            $existingDefaults = $feature->configuration['default_settings'] ?? [];
            if (is_array($existingDefaults)) {
                $input['configuration']['default_settings'] = $existingDefaults;
            }
        }

        return $input;
    }
}
