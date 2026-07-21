<?php

namespace App\Http\Requests;

use App\Tenancy\StoreLogoStorage;
use Illuminate\Foundation\Http\FormRequest;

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
            'default_language' => ['sometimes', 'nullable', 'string', 'max:16'],
            'default_currency' => ['sometimes', 'nullable', 'string', 'max:8'],
            'timezone' => ['sometimes', 'nullable', 'timezone:all'],
            'contact_username' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]{0,64}$/'],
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
        return $this->safe()->only([
            'name',
            'slug',
            'description',
            'primary_color',
            'default_language',
            'default_currency',
            'timezone',
            'contact_username',
        ]);
    }
}
