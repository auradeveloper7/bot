<?php

namespace App\Http\Requests\Owner;

use App\Enums\StockMode;
use App\Enums\VariantStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OwnerProductVariantUpsertRequest extends FormRequest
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
        $updating = $this->route('variant') !== null;

        return [
            'sku' => ['nullable', 'string', 'max:120'],
            'price' => [$updating ? 'sometimes' : 'required', 'integer', 'min:0'],
            'compare_at_price' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', 'string', 'max:8'],
            'stock_mode' => [$updating ? 'sometimes' : 'required', Rule::enum(StockMode::class)],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', Rule::enum(VariantStatus::class)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'option_value_ids' => [$updating ? 'sometimes' : 'required', 'array', 'min:1'],
            'option_value_ids.*' => ['integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function variantInput(): array
    {
        $data = $this->safe()->only([
            'sku',
            'price',
            'compare_at_price',
            'currency',
            'stock_mode',
            'stock_quantity',
            'status',
            'sort_order',
            'option_value_ids',
        ]);

        if (($data['stock_mode'] ?? null) === StockMode::Unlimited->value) {
            $data['stock_quantity'] = null;
        }

        return $data;
    }
}
