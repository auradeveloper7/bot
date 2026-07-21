<?php

namespace Database\Seeders;

use App\Enums\FeatureStatus;
use App\Features\FeatureConfiguration;
use App\Models\Feature;
use App\Models\FeatureCategory;
use Illuminate\Database\Seeder;

/**
 * Demo feature catalog (configuration data only — independent from templates).
 */
class DemoFeatureSeeder extends Seeder
{
    public function run(): void
    {
        $commerce = FeatureCategory::query()->updateOrCreate(
            ['slug' => 'commerce'],
            [
                'name' => 'Commerce',
                'description' => 'Store commerce capabilities',
                'sort_order' => 1,
            ],
        );

        $support = FeatureCategory::query()->updateOrCreate(
            ['slug' => 'support'],
            [
                'name' => 'Support',
                'description' => 'Owner support capabilities',
                'sort_order' => 2,
            ],
        );

        Feature::query()->updateOrCreate(
            ['slug' => 'digital-delivery'],
            [
                'feature_category_id' => $commerce->id,
                'name' => 'Digital Delivery',
                'key' => 'digital_delivery',
                'description' => 'Deliver digital product files after purchase (activation only; no product module yet).',
                'status' => FeatureStatus::Free,
                'configuration' => FeatureConfiguration::validateAndNormalize([
                    'schema_version' => 1,
                    'ui' => ['icon' => 'box', 'badge_label' => 'Free'],
                    'flags' => ['requires_wizard' => true],
                    'tags' => ['digital', 'delivery'],
                    'default_settings' => ['max_files_hint' => 10],
                ]),
                'is_visible' => true,
                'sort_order' => 1,
            ],
        );

        Feature::query()->updateOrCreate(
            ['slug' => 'order-notes'],
            [
                'feature_category_id' => $commerce->id,
                'name' => 'Order Notes',
                'key' => 'order_notes',
                'description' => 'Allow customers to leave notes on orders (entitlement flag only).',
                'status' => FeatureStatus::Free,
                'configuration' => FeatureConfiguration::validateAndNormalize([
                    'schema_version' => 1,
                    'ui' => ['icon' => 'spark', 'badge_label' => 'Free'],
                    'flags' => ['requires_wizard' => false],
                    'tags' => ['orders'],
                    'default_settings' => ['max_length' => 500],
                ]),
                'is_visible' => true,
                'sort_order' => 2,
            ],
        );

        Feature::query()->updateOrCreate(
            ['slug' => 'priority-support'],
            [
                'feature_category_id' => $support->id,
                'name' => 'Priority Support',
                'key' => 'priority_support',
                'description' => 'Paid support entitlement marker (no payment flow in V1 foundation).',
                'status' => FeatureStatus::Paid,
                'configuration' => FeatureConfiguration::validateAndNormalize([
                    'schema_version' => 1,
                    'ui' => ['icon' => 'shield', 'badge_label' => 'Paid'],
                    'flags' => ['requires_wizard' => false],
                    'tags' => ['support'],
                    'default_settings' => ['sla_hours' => 24],
                ]),
                'is_visible' => true,
                'sort_order' => 3,
            ],
        );
    }
}
