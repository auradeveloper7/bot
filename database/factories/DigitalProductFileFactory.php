<?php

namespace Database\Factories;

use App\Models\DigitalProductFile;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DigitalProductFile>
 */
class DigitalProductFileFactory extends Factory
{
    protected $model = DigitalProductFile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $stored = Str::uuid()->toString().'.pdf';

        return [
            'store_id' => Store::factory(),
            'product_id' => Product::factory(),
            'original_name' => 'sample.pdf',
            'stored_name' => $stored,
            'storage_path' => 'stores/0/products/0/files/'.$stored,
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'sort_order' => 0,
        ];
    }
}
