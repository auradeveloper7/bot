<?php

namespace App\Http\Requests;

use App\Enums\ProductStructure;
use App\Enums\ProductType;
use App\Enums\StockMode;
use App\Http\Requests\Concerns\ValidatesProductGalleryInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:180'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'short_description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'description' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'category_id' => ['sometimes', 'nullable', 'integer'],
            'product_type' => ['sometimes', Rule::enum(ProductType::class)],
            'product_structure' => ['sometimes', Rule::enum(ProductStructure::class)],
            'base_price' => ['sometimes', 'integer', 'min:0'],
            'compare_at_price' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'sku' => ['sometimes', 'nullable', 'string', 'max:64'],
            'stock_mode' => ['sometimes', Rule::enum(StockMode::class)],
            'stock_quantity' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'requires_shipping' => ['sometimes', 'boolean'],
            ...$this->galleryRules(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function productInput(): array
    {
        $data = $this->safe()->only([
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

        // Blank SKU means "leave unchanged" so edit forms that omit/clear the field
        // never wipe an existing store SKU unintentionally.
        if (! array_key_exists('sku', $data) || $data['sku'] === null || $data['sku'] === '') {
            unset($data['sku']);
        }

        return $data;
    }
}
