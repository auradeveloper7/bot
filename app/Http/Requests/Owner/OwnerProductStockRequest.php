<?php

namespace App\Http\Requests\Owner;

use App\Enums\StockMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OwnerProductStockRequest extends FormRequest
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
            'stock_mode' => ['required', Rule::enum(StockMode::class)],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function productInput(): array
    {
        $data = $this->safe()->only([
            'stock_mode',
            'stock_quantity',
        ]);

        if (($data['stock_mode'] ?? null) === StockMode::Unlimited->value) {
            $data['stock_quantity'] = null;
        }

        return $data;
    }
}
