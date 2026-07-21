<?php

namespace App\Billing;

use App\Models\Feature;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Allow-listed plan configuration schema (v1). Feature keys + M16 rule keys only.
 */
final class PlanConfiguration
{
    public const SCHEMA_VERSION = 1;

    /**
     * @param  list<string>  $featureKeys
     * @param  list<string>  $ruleKeys
     */
    public function __construct(
        public readonly int $schemaVersion,
        public readonly array $featureKeys,
        public readonly array $ruleKeys,
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function fromArray(array $raw, ?BusinessRuleEngine $rules = null): self
    {
        $normalized = self::validateAndNormalize($raw, $rules);

        return new self(
            schemaVersion: (int) $normalized['schema_version'],
            featureKeys: $normalized['feature_keys'],
            ruleKeys: $normalized['rule_keys'],
        );
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function validateAndNormalize(array $raw, ?BusinessRuleEngine $rules = null): array
    {
        $allowedRoot = ['schema_version', 'feature_keys', 'rule_keys'];
        foreach (array_keys($raw) as $key) {
            if (! in_array($key, $allowedRoot, true)) {
                throw ValidationException::withMessages([
                    'configuration' => 'Plan configuration contains disallowed keys.',
                ]);
            }
        }

        if ((int) ($raw['schema_version'] ?? 0) !== self::SCHEMA_VERSION) {
            throw ValidationException::withMessages([
                'configuration' => 'Unsupported plan configuration schema version.',
            ]);
        }

        $featureKeys = self::normalizeStringList($raw['feature_keys'] ?? [], 'feature_keys');
        $ruleKeys = self::normalizeStringList($raw['rule_keys'] ?? [], 'rule_keys');

        foreach ($featureKeys as $key) {
            if (! Feature::query()->where('key', $key)->exists()) {
                throw ValidationException::withMessages([
                    'configuration' => "Unknown feature key [{$key}].",
                ]);
            }
        }

        if ($rules !== null) {
            foreach ($ruleKeys as $ruleKey) {
                try {
                    $rules->effectiveValue($ruleKey, new EvaluationContext);
                } catch (RuntimeException) {
                    throw ValidationException::withMessages([
                        'configuration' => "Unknown business rule key [{$ruleKey}].",
                    ]);
                }
            }
        }

        return [
            'schema_version' => self::SCHEMA_VERSION,
            'feature_keys' => $featureKeys,
            'rule_keys' => $ruleKeys,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'schema_version' => $this->schemaVersion,
            'feature_keys' => $this->featureKeys,
            'rule_keys' => $this->ruleKeys,
        ];
    }

    /**
     * @param  mixed  $value
     * @return list<string>
     */
    private static function normalizeStringList(mixed $value, string $field): array
    {
        if (! is_array($value)) {
            throw ValidationException::withMessages([
                'configuration' => "{$field} must be a list.",
            ]);
        }

        $out = [];
        foreach ($value as $item) {
            if (! is_string($item) || trim($item) === '' || strlen($item) > 128) {
                throw ValidationException::withMessages([
                    'configuration' => "Invalid {$field} entry.",
                ]);
            }
            $out[] = trim($item);
        }

        return array_values(array_unique($out));
    }
}
