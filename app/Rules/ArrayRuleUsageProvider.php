<?php

namespace App\Rules;

/**
 * Map-backed usage provider for tests and temporary wiring without owning-module tables.
 */
final class ArrayRuleUsageProvider implements RuleUsageProvider
{
    /**
     * @param  array<string, int|float>  $usageByKey
     */
    public function __construct(
        private array $usageByKey = [],
    ) {}

    public function currentUsage(string $ruleKey, EvaluationContext $context): int|float|null
    {
        return $this->usageByKey[$ruleKey] ?? null;
    }

    public function set(string $ruleKey, int|float $usage): void
    {
        $this->usageByKey[$ruleKey] = $usage;
    }
}
