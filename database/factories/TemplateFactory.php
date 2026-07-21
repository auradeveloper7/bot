<?php

namespace Database\Factories;

use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Templates\TemplateConfiguration;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Template>
 */
class TemplateFactory extends Factory
{
    protected $model = Template::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('##'),
            'description' => fake()->sentence(),
            'preview_image_path' => null,
            'version' => '1.0.0',
            'configuration' => TemplateConfiguration::validateAndNormalize([
                'schema_version' => 1,
                'layout' => 'classic',
                'theme' => [
                    'primary_color' => '#0F766E',
                    'secondary_color' => '#134E4A',
                    'background_color' => '#F8FAFC',
                    'text_color' => '#0F172A',
                    'font_family' => 'sans',
                    'border_radius' => 'md',
                ],
                'header' => [
                    'show_logo' => true,
                    'show_store_name' => true,
                    'style' => 'simple',
                ],
                'product_grid' => [
                    'columns' => 3,
                    'show_price' => true,
                    'card_style' => 'outlined',
                ],
            ]),
            'status' => TemplateStatus::Draft,
            'is_free' => true,
            'price' => 0,
            'currency' => 'IRR',
            'sort_order' => 0,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => TemplateStatus::Published]);
    }
}
