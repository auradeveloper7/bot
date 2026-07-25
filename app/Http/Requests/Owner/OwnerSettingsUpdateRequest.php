<?php

namespace App\Http\Requests\Owner;

use App\Tenancy\StoreLogoStorage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OwnerSettingsUpdateRequest extends FormRequest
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
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'support_phone' => ['sometimes', 'nullable', 'string', 'max:32', 'regex:/^[0-9+\s()-]{0,32}$/'],
            'support_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'primary_color' => ['sometimes', 'nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'logo' => [
                'sometimes',
                'nullable',
                'file',
                'max:2048',
                'mimetypes:'.implode(',', StoreLogoStorage::ALLOWED_MIMES),
            ],
            'remove_logo' => ['sometimes', 'boolean'],
            'banner' => [
                'sometimes',
                'nullable',
                'file',
                'max:2048',
                'mimetypes:'.implode(',', StoreLogoStorage::ALLOWED_MIMES),
            ],
            'remove_banner' => ['sometimes', 'boolean'],
            'store_open' => ['sometimes', 'boolean'],
            'customer_notice' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'shipping_method' => ['sometimes', 'nullable', Rule::in(['fixed_price', 'free_shipping', 'local_pickup'])],
            'shipping_active' => ['sometimes', 'boolean'],
            'shipping_cost_minor' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'payment_card_to_card' => ['sometimes', 'boolean'],
            'payment_online_gateway' => ['sometimes', 'boolean'],
            'card_to_card_number' => ['sometimes', 'nullable', 'string', 'max:32'],
            'card_to_card_holder_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'card_to_card_instructions' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function storeSettingsInput(): array
    {
        return $this->safe()->only([
            'name',
            'description',
            'support_phone',
            'primary_color',
        ]);
    }
}
