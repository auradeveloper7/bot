<?php

namespace App\Rules;

use App\Enums\RuleBindingLayer;
use App\Models\RuleBinding;
use App\Models\RuleDefinition;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Trusted rule binding writer (platform/plan/capability/shop). No public controllers.
 */
final class RuleBindingService
{
    public function __construct(
        private readonly RuleResolutionService $resolution,
    ) {}

    public function bindPlatform(string $ruleKey, mixed $value): RuleBinding
    {
        return $this->bind($ruleKey, RuleBindingLayer::Platform, null, $value);
    }

    public function bindPlan(string $ruleKey, int $planId, mixed $value): RuleBinding
    {
        return $this->bind($ruleKey, RuleBindingLayer::Plan, $planId, $value);
    }

    public function bindCapability(string $ruleKey, int $capabilityId, mixed $value): RuleBinding
    {
        return $this->bind($ruleKey, RuleBindingLayer::Capability, $capabilityId, $value);
    }

    public function bindShop(string $ruleKey, int $storeId, mixed $value): RuleBinding
    {
        $definition = $this->resolution->definition($ruleKey);
        if (! $definition->allows_shop_override) {
            throw new RuntimeException("Shop override is not allowed for [{$ruleKey}].");
        }

        return $this->bind($ruleKey, RuleBindingLayer::Shop, $storeId, $value);
    }

    public function clear(string $ruleKey, RuleBindingLayer $layer, ?int $subjectId = null): void
    {
        RuleBinding::query()
            ->where('rule_key', $ruleKey)
            ->where('layer', $layer->value)
            ->where('subject_id', $subjectId ?? 0)
            ->delete();
    }

    private function bind(string $ruleKey, RuleBindingLayer $layer, ?int $subjectId, mixed $value): RuleBinding
    {
        $definition = $this->resolution->definition($ruleKey);

        if ($definition->is_hard_constraint) {
            throw new RuntimeException("Hard constraint [{$ruleKey}] cannot be rebound.");
        }

        $this->assertValueShape($definition, $value);
        $resolvedSubjectId = $subjectId ?? 0;

        return DB::transaction(function () use ($ruleKey, $layer, $resolvedSubjectId, $value): RuleBinding {
            $binding = RuleBinding::query()
                ->where('rule_key', $ruleKey)
                ->where('layer', $layer->value)
                ->where('subject_id', $resolvedSubjectId)
                ->lockForUpdate()
                ->first();

            if ($binding === null) {
                $binding = new RuleBinding([
                    'rule_key' => $ruleKey,
                    'layer' => $layer,
                    'subject_id' => $resolvedSubjectId,
                ]);
            }

            $binding->value = $value;
            $binding->save();

            return $binding->refresh();
        });
    }

    private function assertValueShape(RuleDefinition $definition, mixed $value): void
    {
        if ($definition->min_value !== null && is_numeric($value) && ($value + 0) < (float) $definition->min_value) {
            throw new InvalidArgumentException("Value below minimum for [{$definition->key}].");
        }

        if ($definition->max_value !== null && is_numeric($value) && ($value + 0) > (float) $definition->max_value) {
            throw new InvalidArgumentException("Value above maximum for [{$definition->key}].");
        }

        if (is_array($definition->allowed_values) && $definition->allowed_values !== [] && ! is_array($value)) {
            if (! in_array($value, $definition->allowed_values, true)) {
                throw new InvalidArgumentException("Value not in allowed set for [{$definition->key}].");
            }
        }
    }
}
