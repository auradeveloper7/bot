<?php

namespace App\Rules;

use App\Enums\RuleBindingLayer;
use App\Enums\RuleValueType;
use App\Models\RuleBinding;
use App\Models\RuleDefinition;
use RuntimeException;

/**
 * Resolves effective rule values: hard → platform → plan → capabilities → shop override.
 */
final class RuleResolutionService
{
    public function definition(string $ruleKey): RuleDefinition
    {
        $definition = RuleDefinition::query()->where('key', $ruleKey)->first();
        if ($definition === null) {
            throw new RuntimeException("Unknown rule key [{$ruleKey}].");
        }

        return $definition;
    }

    public function effectiveValue(string $ruleKey, EvaluationContext $context): mixed
    {
        $definition = $this->definition($ruleKey);

        if ($definition->is_hard_constraint) {
            return $definition->default_value;
        }

        $value = $definition->default_value;
        $value = $this->overlay($value, $this->bindingValue($ruleKey, RuleBindingLayer::Platform, null));

        if ($context->planId !== null) {
            $value = $this->overlay($value, $this->bindingValue($ruleKey, RuleBindingLayer::Plan, $context->planId));
        }

        $capabilityValues = [];
        foreach ($context->capabilityIds as $capabilityId) {
            $cap = $this->bindingValue($ruleKey, RuleBindingLayer::Capability, $capabilityId);
            if ($cap !== null) {
                $capabilityValues[] = $cap;
            }
        }

        if ($capabilityValues !== []) {
            $stacking = $this->stackingPolicy($context);
            $mergedCaps = $this->mergeValues($capabilityValues, $definition->value_type, $stacking);
            $value = $this->mergeValues([$value, $mergedCaps], $definition->value_type, $stacking);
        }

        if ($definition->allows_shop_override && $context->storeId !== null) {
            $value = $this->overlay($value, $this->bindingValue($ruleKey, RuleBindingLayer::Shop, $context->storeId));
        }

        return $value;
    }

    private function stackingPolicy(EvaluationContext $context): string
    {
        // Resolve stacking without capability recursion on the stacking key itself.
        $lean = new EvaluationContext(
            storeId: $context->storeId,
            planId: $context->planId,
            capabilityIds: [],
            customerId: $context->customerId,
        );

        $policy = $this->effectiveValueWithoutStacking('mkt.stacking_policy', $lean);

        return is_string($policy) && in_array($policy, ['min', 'max', 'sum'], true)
            ? $policy
            : 'min';
    }

    private function effectiveValueWithoutStacking(string $ruleKey, EvaluationContext $context): mixed
    {
        $definition = $this->definition($ruleKey);
        $value = $definition->default_value;
        $value = $this->overlay($value, $this->bindingValue($ruleKey, RuleBindingLayer::Platform, null));

        if ($context->planId !== null) {
            $value = $this->overlay($value, $this->bindingValue($ruleKey, RuleBindingLayer::Plan, $context->planId));
        }

        if ($definition->allows_shop_override && $context->storeId !== null) {
            $value = $this->overlay($value, $this->bindingValue($ruleKey, RuleBindingLayer::Shop, $context->storeId));
        }

        return $value;
    }

    private function bindingValue(string $ruleKey, RuleBindingLayer $layer, ?int $subjectId): mixed
    {
        $binding = RuleBinding::query()
            ->where('rule_key', $ruleKey)
            ->where('layer', $layer->value)
            ->where('subject_id', $subjectId ?? 0)
            ->first();

        return $binding?->value;
    }

    private function overlay(mixed $current, mixed $incoming): mixed
    {
        return $incoming === null ? $current : $incoming;
    }

    /**
     * @param  list<mixed>  $values
     */
    private function mergeValues(array $values, RuleValueType $type, string $stacking): mixed
    {
        $values = array_values(array_filter($values, static fn ($v) => $v !== null));
        if ($values === []) {
            return null;
        }

        return match ($type) {
            RuleValueType::Integer, RuleValueType::Decimal, RuleValueType::Duration => $this->mergeNumeric($values, $stacking),
            RuleValueType::Boolean => ! in_array(false, array_map(static fn ($v) => (bool) $v, $values), true),
            RuleValueType::List => $this->mergeLists($values, $stacking),
            RuleValueType::Enum, RuleValueType::Json => $values[array_key_last($values)],
        };
    }

    /**
     * @param  list<mixed>  $values
     */
    private function mergeNumeric(array $values, string $stacking): int|float
    {
        $nums = array_map(static fn ($v) => is_numeric($v) ? $v + 0 : 0, $values);

        return match ($stacking) {
            'max' => max($nums),
            'sum' => array_sum($nums),
            default => min($nums),
        };
    }

    /**
     * @param  list<mixed>  $values
     * @return list<mixed>
     */
    private function mergeLists(array $values, string $stacking): array
    {
        $lists = [];
        foreach ($values as $value) {
            $lists[] = is_array($value) ? array_values($value) : [$value];
        }

        if ($stacking === 'sum') {
            $merged = [];
            foreach ($lists as $list) {
                foreach ($list as $item) {
                    $merged[] = $item;
                }
            }

            return array_values(array_unique($merged, SORT_REGULAR));
        }

        if ($stacking === 'max') {
            return $lists[array_key_last($lists)];
        }

        // min = intersection (most restrictive allow-list)
        $intersection = $lists[0];
        foreach (array_slice($lists, 1) as $list) {
            $intersection = array_values(array_intersect($intersection, $list));
        }

        return $intersection;
    }
}
