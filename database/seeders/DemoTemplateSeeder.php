<?php

namespace Database\Seeders;

use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Templates\TemplateConfiguration;
use Illuminate\Database\Seeder;

/**
 * Seeds two complete demo templates (configuration data only — no duplicated app logic).
 */
class DemoTemplateSeeder extends Seeder
{
    public function run(): void
    {
        Template::query()->updateOrCreate(
            ['slug' => 'aura-classic'],
            [
                'name' => 'Aura Classic',
                'description' => 'Clean classic storefront appearance for Aura V1 demos.',
                'version' => '1.0.0',
                'configuration' => TemplateConfiguration::validateAndNormalize([
                    'schema_version' => 1,
                    'layout' => 'classic',
                    'theme' => [
                        'primary_color' => '#0F766E',
                        'secondary_color' => '#115E59',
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
                'status' => TemplateStatus::Published,
                'is_free' => true,
                'price' => 0,
                'currency' => 'IRR',
                'sort_order' => 1,
            ],
        );

        Template::query()->updateOrCreate(
            ['slug' => 'aura-bazaar'],
            [
                'name' => 'Aura Bazaar',
                'description' => 'Compact bazaar-style appearance for denser product browsing demos.',
                'version' => '1.0.0',
                'configuration' => TemplateConfiguration::validateAndNormalize([
                    'schema_version' => 1,
                    'layout' => 'compact',
                    'theme' => [
                        'primary_color' => '#B45309',
                        'secondary_color' => '#92400E',
                        'background_color' => '#FFFBEB',
                        'text_color' => '#1C1917',
                        'font_family' => 'display',
                        'border_radius' => 'sm',
                    ],
                    'header' => [
                        'show_logo' => true,
                        'show_store_name' => true,
                        'style' => 'banner',
                    ],
                    'product_grid' => [
                        'columns' => 4,
                        'show_price' => true,
                        'card_style' => 'flat',
                    ],
                ]),
                'status' => TemplateStatus::Published,
                'is_free' => true,
                'price' => 0,
                'currency' => 'IRR',
                'sort_order' => 2,
            ],
        );
    }
}
