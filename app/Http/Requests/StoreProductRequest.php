<?php

namespace App\Http\Requests;

use App\Enums\ProductStructure;
use App\Enums\ProductType;
use App\Enums\StockMode;
use App\Http\Requests\Concerns\ValidatesProductGalleryInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    use ValidatesProductGalleryInput;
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
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'category_id' => ['nullable', 'integer'],
            'product_type' => ['required', Rule::enum(ProductType::class)],
            'product_structure' => ['required', Rule::enum(ProductStructure::class)],
            'base_price' => ['required', 'integer', 'min:0'],
            'compare_at_price' => ['nullable', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'sku' => ['nullable', 'string', 'max:64'],
            'stock_mode' => ['required', Rule::enum(StockMode::class)],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'requires_shipping' => ['nullable', 'boolean'],
            ...$this->galleryRules(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function productInput(): array
    {
        return $this->safe()->only([
            'name',
            'slug',
            'short_description',
            'description',
            'category_id',
            'product_type',
            'product_structure',
            'base_price',
            'compare_at_price',
            'currency',
            'sku',
            'stock_mode',
            'stock_quantity',
            'sort_order',
            'requires_shipping',
        ]);
    }
}
