<?php

namespace App\Rules;

use App\Enums\RuleValueType;
use RuntimeException;

/**
 * Single M16 gate for V1 business rule evaluation (ARCHITECTURE §2A.8).
 */
final class BusinessRuleEngine
{
    public function __construct(
        private readonly RuleResolutionService $resolution,
        private readonly LimitEvaluationService $limits,
        private readonly PolicyEvaluationService $policies,
    ) {}

    public function effectiveValue(string $ruleKey, EvaluationContext $context = new EvaluationContext): mixed
    {
        return $this->resolution->effectiveValue($ruleKey, $context);
    }

    public function evaluate(string $ruleKey, EvaluationContext $context = new EvaluationContext): RuleDecision
    {
        try {
            $definition = $this->resolution->definition($ruleKey);
        } catch (RuntimeException) {
            return RuleDecision::deny($ruleKey, 'rule.undefined');
        }

        $effective = $this->resolution->effectiveValue($ruleKey, $context);

        if ($definition->is_hard_constraint) {
            return $this->evaluateHardConstraint($definition->key, $definition->value_type, $effective, $context);
        }

        if ($definition->is_limit) {
            return $this->limits->evaluate($definition, $effective, $context);
        }

        return $this->policies->evaluate($definition, $effective, $context);
    }

    public function assertAllowed(string $ruleKey, EvaluationContext $context = new EvaluationContext): RuleDecision
    {
        $decision = $this->evaluate($ruleKey, $context);
        if ($decision->denied()) {
            throw new RuntimeException("Rule [{$ruleKey}] denied: {$decision->reasonCode}");
        }

        return $decision;
    }

    public function canAllocate(string $ruleKey, EvaluationContext $context, float $delta = 1): RuleDecision
    {
        try {
            $definition = $this->resolution->definition($ruleKey);
        } catch (RuntimeException) {
            return RuleDecision::deny($ruleKey, 'rule.undefined');
        }

        $effective = $this->resolution->effectiveValue($ruleKey, $context);

        return $this->limits->canAllocate($definition, $effective, $context, $delta);
    }

    private function evaluateHardConstraint(
        string $key,
        RuleValueType $type,
        mixed $effective,
        EvaluationContext $context,
    ): RuleDecision {
        if ($context->candidate === null && $context->proposedUsage === null) {
            return RuleDecision::allow($key, 'rule.hard_constraint', $effective);
        }

        if ($type === RuleValueType::Boolean) {
            if ($context->candidate !== null && (bool) $context->candidate !== (bool) $effective) {
                return RuleDecision::deny($key, 'rule.hard_constraint_violation', $effective);
            }

            return (bool) $effective
                ? RuleDecision::allow($key, 'rule.hard_constraint', $effective)
                : RuleDecision::deny($key, 'rule.hard_constraint_violation', $effective);
        }

        if ($type === RuleValueType::Integer || $type === RuleValueType::Decimal) {
            $usage = $context->proposedUsage;
            if ($usage !== null && is_numeric($effective) && $usage > ($effective + 0)) {
                return RuleDecision::deny($key, 'rule.hard_constraint_violation', $effective, $usage);
            }

            if ($context->candidate !== null && $context->candidate != $effective) {
                return RuleDecision::deny($key, 'rule.hard_constraint_violation', $effective);
            }

            return RuleDecision::allow($key, 'rule.hard_constraint', $effective, $usage);
        }

        if ($context->candidate !== null && $context->candidate !== $effective) {
            return RuleDecision::deny($key, 'rule.hard_constraint_violation', $effective);
        }

        return RuleDecision::allow($key, 'rule.hard_constraint', $effective);
    }
}
