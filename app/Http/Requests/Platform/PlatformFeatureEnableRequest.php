<?php

namespace App\Http\Requests\Platform;

use App\Enums\FeatureStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlatformFeatureEnableRequest extends FormRequest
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
        $allowed = array_values(array_filter(
            array_map(static fn (FeatureStatus $s) => $s->value, FeatureStatus::cases()),
            static fn (string $value) => $value !== FeatureStatus::Disabled->value,
        ));

        return [
            'status' => ['required', Rule::in($allowed)],
            'is_visible' => ['sometimes', 'boolean'],
        ];
    }
}
