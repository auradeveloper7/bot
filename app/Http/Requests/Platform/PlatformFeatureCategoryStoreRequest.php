<?php

namespace App\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlatformFeatureCategoryStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'nullable',
                'string',
                'max:120',
                'alpha_dash',
                Rule::unique('feature_categories', 'slug'),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function categoryInput(): array
    {
        $input = [
            'name' => $this->input('name'),
            'description' => $this->input('description'),
            'sort_order' => (int) $this->input('sort_order', 0),
        ];

        if ($this->filled('slug')) {
            $input['slug'] = $this->input('slug');
        }

        return $input;
    }
}
