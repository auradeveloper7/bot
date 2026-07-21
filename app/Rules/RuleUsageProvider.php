<?php

namespace App\Rules;

/**
 * Never Pay Twice: usage counters live in owner modules; M16 only reads via this contract.
 */
interface RuleUsageProvider
{
    /**
     * Current usage for a limit key, or null when the owner module has no reading yet.
     */
    public function currentUsage(string $ruleKey, EvaluationContext $context): int|float|null;
}
