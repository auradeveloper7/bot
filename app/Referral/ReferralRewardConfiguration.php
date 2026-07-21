<?php

namespace App\Referral;

use App\Enums\CustomerRewardType;
use App\Enums\ReferralRewardAudience;
use App\Enums\ReferralRewardTarget;
use App\Enums\TemplateStatus;
use App\Models\Feature;
use App\Models\Template;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Allow-listed referral reward configuration (schema v1).
 * Store audience → ReferralRewardTarget; customer audience → CustomerRewardType.
 */
final class ReferralRewardConfiguration
{
    public const SCHEMA_VERSION = 1;

    public function __construct(
        public readonly int $schemaVersion,
        public readonly string $target,
        public readonly string $key,
        public readonly ?int $durationDays,
        public readonly ReferralRewardAudience $audience,
    ) {}

    /**
     * @param  array<string, mixed>|null  $raw
     */
    public static function fromArray(
        ?array $raw,
        ReferralRewardAudience $audience,
        ?BusinessRuleEngine $rules = null,
    ): ?self {
        if ($raw === null || $raw === []) {
            return null;
        }

        $normalized = self::validateAndNormalize($raw, $audience, $rules);

        return new self(
            schemaVersion: (int) $normalized['schema_version'],
            target: $normalized['target'],
            key: $normalized['key'],
            durationDays: $normalized['duration_days'],
            audience: $audience,
        );
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function validateAndNormalize(
        array $raw,
        ReferralRewardAudience $audience,
        ?BusinessRuleEngine $rules = null,
    ): array {
        $allowedRoot = ['schema_version', 'target', 'key', 'duration_days'];
        foreach (array_keys($raw) as $key) {
            if (! in_array($key, $allowedRoot, true)) {
                throw ValidationException::withMessages([
                    'reward' => 'Referral reward configuration contains disallowed keys.',
                ]);
            }
        }

        if ((int) ($raw['schema_version'] ?? 0) !== self::SCHEMA_VERSION) {
            throw ValidationException::withMessages([
                'reward' => 'Unsupported referral reward schema version.',
            ]);
        }

        $targetValue = trim((string) ($raw['target'] ?? ''));
        if ($audience === ReferralRewardAudience::Store) {
            $target = ReferralRewardTarget::tryFrom($targetValue);
            if ($target === null) {
                throw ValidationException::withMessages([
                    'reward' => 'Invalid store referral reward target.',
                ]);
            }
        } else {
            $target = CustomerRewardType::tryFrom($targetValue);
            if ($target === null) {
                throw ValidationException::withMessages([
                    'reward' => 'Invalid customer referral reward type.',
                ]);
            }
        }

        $key = trim((string) ($raw['key'] ?? ''));
        if ($key === '' || mb_strlen($key) > 128) {
            throw ValidationException::withMessages([
                'reward' => 'Referral reward key is required.',
            ]);
        }

        $duration = null;
        if (array_key_exists('duration_days', $raw) && $raw['duration_days'] !== null && $raw['duration_days'] !== '') {
            if (! is_int($raw['duration_days']) && ! (is_string($raw['duration_days']) && ctype_digit($raw['duration_days']))) {
                throw ValidationException::withMessages([
                    'reward' => 'duration_days must be a positive integer.',
                ]);
            }
            $duration = (int) $raw['duration_days'];
            if ($duration < 1 || $duration > 3650) {
                throw ValidationException::withMessages([
                    'reward' => 'duration_days must be between 1 and 3650.',
                ]);
            }
        }

        $needsDuration = $audience === ReferralRewardAudience::Store
            ? $target === ReferralRewardTarget::TrialExtensionEntitlement
            : $target === CustomerRewardType::TrialExtension;

        if ($needsDuration && $duration === null) {
            throw ValidationException::withMessages([
                'reward' => 'Trial extension rewards require duration_days.',
            ]);
        }

        if ($audience === ReferralRewardAudience::Store) {
            /** @var ReferralRewardTarget $target */
            self::assertStoreTargetKnown($target, $key, $rules);
        } else {
            /** @var CustomerRewardType $target */
            self::assertCustomerTypeKnown($target, $key, $rules);
        }

        return [
            'schema_version' => self::SCHEMA_VERSION,
            'target' => $target->value,
            'key' => $key,
            'duration_days' => $duration,
        ];
    }

    private static function assertStoreTargetKnown(
        ReferralRewardTarget $target,
        string $key,
        ?BusinessRuleEngine $rules,
    ): void {
        match ($target) {
            ReferralRewardTarget::FeatureEntitlement => (function () use ($key): void {
                if (! Feature::query()->where('key', $key)->exists()) {
                    throw ValidationException::withMessages([
                        'reward' => "Unknown feature key [{$key}].",
                    ]);
                }
            })(),
            ReferralRewardTarget::TemplateEntitlement => (function () use ($key): void {
                $template = Template::query()->where('slug', $key)->first();
                if ($template === null || $template->status !== TemplateStatus::Published) {
                    throw ValidationException::withMessages([
                        'reward' => "Unknown or unpublished template [{$key}].",
                    ]);
                }
            })(),
            ReferralRewardTarget::RuleEntitlement => (function () use ($key, $rules): void {
                if ($rules === null) {
                    return;
                }
                try {
                    $rules->effectiveValue($key, new EvaluationContext);
                } catch (RuntimeException) {
                    throw ValidationException::withMessages([
                        'reward' => "Unknown business rule key [{$key}].",
                    ]);
                }
            })(),
            ReferralRewardTarget::TrialExtensionEntitlement => (function () use ($key): void {
                if ($key !== 'trial.extension') {
                    throw ValidationException::withMessages([
                        'reward' => 'Trial extension key must be trial.extension.',
                    ]);
                }
            })(),
        };
    }

    private static function assertCustomerTypeKnown(
        CustomerRewardType $type,
        string $key,
        ?BusinessRuleEngine $rules,
    ): void {
        match ($type) {
            CustomerRewardType::FeatureAccess => (function () use ($key): void {
                if (! Feature::query()->where('key', $key)->exists()) {
                    throw ValidationException::withMessages([
                        'reward' => "Unknown feature key [{$key}].",
                    ]);
                }
            })(),
            CustomerRewardType::RuleAllowance => (function () use ($key, $rules): void {
                if ($rules === null) {
                    return;
                }
                try {
                    $rules->effectiveValue($key, new EvaluationContext);
                } catch (RuntimeException) {
                    throw ValidationException::withMessages([
                        'reward' => "Unknown business rule key [{$key}].",
                    ]);
                }
            })(),
            CustomerRewardType::TrialExtension => (function () use ($key): void {
                if ($key !== 'trial.extension') {
                    throw ValidationException::withMessages([
                        'reward' => 'Trial extension key must be trial.extension.',
                    ]);
                }
            })(),
            CustomerRewardType::InformationalReward => null,
        };
    }

    public function storeTarget(): ReferralRewardTarget
    {
        if ($this->audience !== ReferralRewardAudience::Store) {
            throw new RuntimeException('Not a store reward configuration.');
        }

        return ReferralRewardTarget::from($this->target);
    }

    public function customerType(): CustomerRewardType
    {
        if ($this->audience !== ReferralRewardAudience::Customer) {
            throw new RuntimeException('Not a customer reward configuration.');
        }

        return CustomerRewardType::from($this->target);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'schema_version' => $this->schemaVersion,
            'target' => $this->target,
            'key' => $this->key,
            'duration_days' => $this->durationDays,
        ];
    }
}
