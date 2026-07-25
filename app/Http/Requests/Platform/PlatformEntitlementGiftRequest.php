<?php

namespace App\Http\Requests\Platform;

use App\Models\Feature;
use App\Models\Store;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlatformEntitlementGiftRequest extends FormRequest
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
            'store_id' => ['required', 'integer', Rule::exists('stores', 'id')],
            'feature_id' => ['required', 'integer', Rule::exists('features', 'id')],
        ];
    }

    public function store(): Store
    {
        return Store::query()->findOrFail((int) $this->validated('store_id'));
    }

    public function feature(): Feature
    {
        return Feature::query()->findOrFail((int) $this->validated('feature_id'));
    }
}
