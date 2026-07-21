<?php

namespace Database\Seeders;

use App\Enums\RuleValueType;
use App\Models\RuleDefinition;
use App\Models\RuleGroup;
use App\Rules\RuleCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds V1 M16 rule groups + definitions from RuleCatalog (idempotent).
 */
class RuleCatalogSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $groupIds = [];

            foreach (RuleCatalog::groups() as $group) {
                $model = RuleGroup::query()->updateOrCreate(
                    ['key' => $group['key']],
                    [
                        'name' => $group['name'],
                        'owner_module' => $group['owner_module'],
                        'description' => $group['description'],
                    ],
                );
                $groupIds[$group['key']] = $model->id;
            }

            foreach (RuleCatalog::definitions() as $definition) {
                RuleDefinition::query()->updateOrCreate(
                    ['key' => $definition['key']],
                    [
                        'rule_group_id' => $groupIds[$definition['group']],
                        'value_type' => RuleValueType::from($definition['value_type']),
                        'default_value' => $definition['default_value'],
                        'allowed_values' => $definition['allowed_values'],
                        'min_value' => $definition['min_value'],
                        'max_value' => $definition['max_value'],
                        'unit' => $definition['unit'],
                        'owner_module' => $definition['owner_module'],
                        'allows_shop_override' => $definition['allows_shop_override'],
                        'is_hard_constraint' => $definition['is_hard_constraint'],
                        'is_limit' => $definition['is_limit'],
                        'description' => null,
                    ],
                );
            }
        });
    }
}
