<?php

namespace App\Http\Requests\Owner;

use App\Enums\ProductStructure;
use App\Enums\ProductType;
use App\Enums\StockMode;
use App\Http\Requests\Concerns\ValidatesProductGalleryInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OwnerProductUpsertRequest extends FormRequest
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
            'base_price' => ['required', 'integer', 'min:0'],
            'compare_at_price' => ['nullable', 'integer', 'min:0'],
            'sku' => ['nullable', 'string', 'max:64'],
            'stock_mode' => ['required', Rule::enum(StockMode::class)],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'product_type' => ['nullable', Rule::enum(ProductType::class)],
            'product_structure' => ['nullable', Rule::enum(ProductStructure::class)],
            'currency' => ['nullable', 'string', 'size:3'],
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
        $data = $this->safe()->only([
            'name',
            'slug',
            'short_description',
            'description',
            'category_id',
            'base_price',
            'compare_at_price',
            'sku',
            'stock_mode',
            'stock_quantity',
            'product_type',
            'product_structure',
            'currency',
            'sort_order',
            'requires_shipping',
        ]);

        $data['product_type'] = $data['product_type'] ?? ProductType::Physical->value;
        $data['product_structure'] = $data['product_structure'] ?? ProductStructure::Simple->value;
        $data['currency'] = $data['currency'] ?? 'IRR';
        $data['requires_shipping'] = array_key_exists('requires_shipping', $data)
            ? (bool) $data['requires_shipping']
            : ($data['product_type'] === ProductType::Physical->value);

        if (($data['stock_mode'] ?? null) === StockMode::Unlimited->value) {
            $data['stock_quantity'] = null;
        }

        // Blank SKU means leave unchanged (never wipe existing SKU unintentionally).
        if (! array_key_exists('sku', $data) || $data['sku'] === null || $data['sku'] === '') {
            unset($data['sku']);
        }

        return $data;
    }
}
