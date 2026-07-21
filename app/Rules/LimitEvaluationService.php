<?php

namespace App\Rules;

use App\Enums\RuleValueType;
use App\Models\RuleDefinition;

/**
 * Evaluates numeric/duration limits against usage from owning modules.
 */
final class LimitEvaluationService
{
    private RuleUsageProvider $usageProvider;

    public function __construct(?RuleUsageProvider $usageProvider = null)
    {
        $this->usageProvider = $usageProvider ?? new NullRuleUsageProvider;
    }

    public function evaluate(
        RuleDefinition $definition,
        mixed $effectiveLimit,
        EvaluationContext $context,
    ): RuleDecision {
        if (! $definition->is_limit && ! in_array($definition->value_type, [
            RuleValueType::Integer,
            RuleValueType::Decimal,
            RuleValueType::Duration,
        ], true)) {
            return RuleDecision::allow($definition->key, 'rule.not_a_limit', $effectiveLimit);
        }

        if (! is_numeric($effectiveLimit)) {
            return RuleDecision::deny($definition->key, 'rule.invalid_limit', $effectiveLimit);
        }

        $limit = $effectiveLimit + 0;
        $usage = $context->proposedUsage;
        if ($usage === null) {
            $usage = $this->usageProvider->currentUsage($definition->key, $context);
        }

        if ($usage === null) {
            // Owner module not wired yet — allow read of effective limit without usage gate.
            return RuleDecision::allow($definition->key, 'rule.limit_unscoped', $limit, null);
        }

        if ($usage > $limit) {
            return RuleDecision::deny($definition->key, 'rule.limit_exceeded', $limit, $usage);
        }

        return RuleDecision::allow($definition->key, 'rule.limit_ok', $limit, $usage);
    }

    /**
     * Check whether adding `delta` units would exceed the effective limit.
     */
    public function canAllocate(
        RuleDefinition $definition,
        mixed $effectiveLimit,
        EvaluationContext $context,
        float $delta = 1,
    ): RuleDecision {
        $usage = $this->usageProvider->currentUsage($definition->key, $context) ?? 0;

        return $this->evaluate(
            $definition,
            $effectiveLimit,
            $context->withProposedUsage((float) $usage + $delta),
        );
    }
}
