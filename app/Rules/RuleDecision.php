<?php

namespace App\Rules;

use App\Enums\RuleDecisionOutcome;

/**
 * Result of a single rule evaluation.
 */
final readonly class RuleDecision
{
    public function __construct(
        public RuleDecisionOutcome $outcome,
        public string $ruleKey,
        public string $reasonCode,
        public mixed $effectiveValue = null,
        public mixed $currentUsage = null,
    ) {}

    public function allowed(): bool
    {
        return $this->outcome === RuleDecisionOutcome::Allow;
    }

    public function denied(): bool
    {
        return $this->outcome === RuleDecisionOutcome::Deny;
    }

    public static function allow(
        string $ruleKey,
        string $reasonCode,
        mixed $effectiveValue = null,
        mixed $currentUsage = null,
    ): self {
        return new self(RuleDecisionOutcome::Allow, $ruleKey, $reasonCode, $effectiveValue, $currentUsage);
    }

    public static function deny(
        string $ruleKey,
        string $reasonCode,
        mixed $effectiveValue = null,
        mixed $currentUsage = null,
    ): self {
        return new self(RuleDecisionOutcome::Deny, $ruleKey, $reasonCode, $effectiveValue, $currentUsage);
    }
}
