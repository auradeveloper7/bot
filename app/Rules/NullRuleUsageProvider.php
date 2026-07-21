<?php

namespace App\Rules;

/**
 * Default usage provider — returns null (no owner counters wired yet).
 * Tests / later modules may bind a custom implementation.
 */
final class NullRuleUsageProvider implements RuleUsageProvider
{
    public function currentUsage(string $ruleKey, EvaluationContext $context): int|float|null
    {
        return null;
    }
}
