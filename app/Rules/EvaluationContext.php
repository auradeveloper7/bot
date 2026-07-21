<?php

namespace App\Rules;

/**
 * Evaluation inputs. Usage must come from owning modules via RuleUsageProvider (Never Pay Twice).
 */
final readonly class EvaluationContext
{
    /**
     * @param  list<int>  $capabilityIds
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public ?int $storeId = null,
        public ?int $planId = null,
        public array $capabilityIds = [],
        public ?int $customerId = null,
        public ?float $proposedUsage = null,
        public mixed $candidate = null,
        public array $attributes = [],
    ) {}

    public function withProposedUsage(float $usage): self
    {
        return new self(
            storeId: $this->storeId,
            planId: $this->planId,
            capabilityIds: $this->capabilityIds,
            customerId: $this->customerId,
            proposedUsage: $usage,
            candidate: $this->candidate,
            attributes: $this->attributes,
        );
    }
}
