<?php

namespace App\Rules;

use App\Enums\RuleValueType;
use App\Models\RuleDefinition;

/**
 * Evaluates boolean / enum / list / json policy rules.
 */
final class PolicyEvaluationService
{
    public function evaluate(
        RuleDefinition $definition,
        mixed $effectiveValue,
        EvaluationContext $context,
    ): RuleDecision {
        return match ($definition->value_type) {
            RuleValueType::Boolean => $this->boolean($definition->key, $effectiveValue),
            RuleValueType::Enum => $this->enum($definition, $effectiveValue, $context),
            RuleValueType::List => $this->list($definition->key, $effectiveValue, $context),
            RuleValueType::Json => RuleDecision::allow($definition->key, 'rule.policy_value', $effectiveValue),
            default => RuleDecision::allow($definition->key, 'rule.policy_value', $effectiveValue),
        };
    }

    private function boolean(string $key, mixed $effectiveValue): RuleDecision
    {
        if ((bool) $effectiveValue) {
            return RuleDecision::allow($key, 'rule.policy_enabled', true);
        }

        return RuleDecision::deny($key, 'rule.policy_disabled', false);
    }

    private function enum(RuleDefinition $definition, mixed $effectiveValue, EvaluationContext $context): RuleDecision
    {
        if ($context->candidate === null) {
            return RuleDecision::allow($definition->key, 'rule.policy_value', $effectiveValue);
        }

        if ($context->candidate === $effectiveValue) {
            return RuleDecision::allow($definition->key, 'rule.enum_match', $effectiveValue);
        }

        $allowed = is_array($definition->allowed_values) ? $definition->allowed_values : null;
        if ($allowed !== null && ! in_array($context->candidate, $allowed, true)) {
            return RuleDecision::deny($definition->key, 'rule.enum_not_allowed', $effectiveValue);
        }

        if ($context->candidate !== $effectiveValue) {
            return RuleDecision::deny($definition->key, 'rule.enum_mismatch', $effectiveValue);
        }

        return RuleDecision::allow($definition->key, 'rule.enum_match', $effectiveValue);
    }

    private function list(string $key, mixed $effectiveValue, EvaluationContext $context): RuleDecision
    {
        $list = is_array($effectiveValue) ? $effectiveValue : [];

        if ($context->candidate === null) {
            return RuleDecision::allow($key, 'rule.policy_value', $list);
        }

        if (in_array($context->candidate, $list, true)) {
            return RuleDecision::allow($key, 'rule.list_allowed', $list);
        }

        return RuleDecision::deny($key, 'rule.list_denied', $list);
    }
}
