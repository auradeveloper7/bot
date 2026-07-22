<?php

namespace App\Http\Requests;

use App\Tenancy\StoreLogoStorage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSettingsUpdateRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:120'],
            'slug' => ['sometimes', 'string', 'max:120', 'alpha_dash'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'primary_color' => ['sometimes', 'nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'default_language' => ['sometimes', 'nullable', Rule::in(['fa', 'en'])],
            'price_display_unit' => ['sometimes', 'nullable', Rule::in(['rial', 'toman'])],
            'support_phone' => ['sometimes', 'nullable', 'string', 'max:32', 'regex:/^[0-9+\s()-]{0,32}$/'],
            'contact_telegram' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^@?[A-Za-z0-9_]{0,64}$/'],
            'contact_instagram' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^@?[A-Za-z0-9._]{0,64}$/'],
            'logo' => [
                'sometimes',
                'nullable',
                'file',
                'max:2048',
                'mimetypes:'.implode(',', StoreLogoStorage::ALLOWED_MIMES),
            ],
            'remove_logo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function settingsInput(): array
    {
        $input = $this->safe()->only([
            'name',
            'slug',
            'description',
            'primary_color',
            'default_language',
            'price_display_unit',
            'support_phone',
            'contact_telegram',
            'contact_instagram',
        ]);

        if (array_key_exists('contact_telegram', $input)) {
            $input['contact_username'] = $input['contact_telegram'];
            unset($input['contact_telegram']);
        }

        $input['default_currency'] = 'IRR';

        return $input;
    }
}
