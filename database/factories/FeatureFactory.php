<?php

namespace Database\Factories;

use App\Enums\FeatureStatus;
use App\Features\FeatureConfiguration;
use App\Models\Feature;
use App\Models\FeatureCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Feature>
 */
class FeatureFactory extends Factory
{
    protected $model = Feature::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);
        $slug = Str::slug($name).'-'.fake()->unique()->numerify('##');

        return [
            'feature_category_id' => FeatureCategory::factory(),
            'name' => ucfirst($name),
            'slug' => $slug,
            'key' => Str::snake($slug),
            'description' => fake()->sentence(),
            'status' => FeatureStatus::Free,
            'configuration' => FeatureConfiguration::validateAndNormalize([
                'schema_version' => 1,
                'ui' => ['icon' => 'spark', 'badge_label' => 'Demo'],
                'flags' => ['requires_wizard' => false],
                'tags' => ['demo'],
                'default_settings' => ['enabled' => true],
            ]),
            'is_visible' => true,
            'sort_order' => 0,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => ['status' => FeatureStatus::Paid]);
    }
}
