<?php

namespace App\Http\Requests\Platform;

use App\Enums\RuleValueType;
use App\Models\RuleDefinition;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use JsonException;

class PlatformRuleBindRequest extends FormRequest
{
    private ?RuleDefinition $resolvedDefinition = null;

    private mixed $decodedValue = null;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rule_key' => ['required', 'string', 'max:191'],
            'value' => ['required', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $ruleKey = (string) $this->input('rule_key');
            $definition = RuleDefinition::query()->where('key', $ruleKey)->first();

            if ($definition === null) {
                $validator->errors()->add('rule_key', 'Unknown rule key.');

                return;
            }

            if ($definition->is_hard_constraint) {
                $validator->errors()->add('rule_key', 'Hard constraints cannot be rebound.');

                return;
            }

            try {
                $this->decodedValue = $this->parseAndValidateValue($definition, (string) $this->input('value'));
            } catch (ValidationException $e) {
                foreach ($e->errors() as $field => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($field, $message);
                    }
                }

                return;
            }

            $this->resolvedDefinition = $definition;
        });
    }

    public function ruleKey(): string
    {
        return (string) $this->input('rule_key');
    }

    public function decodedValue(): mixed
    {
        return $this->decodedValue;
    }

    public function definition(): RuleDefinition
    {
        if ($this->resolvedDefinition === null) {
            throw ValidationException::withMessages([
                'rule_key' => 'Unknown rule key.',
            ]);
        }

        return $this->resolvedDefinition;
    }

    private function parseAndValidateValue(RuleDefinition $definition, string $raw): mixed
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            throw ValidationException::withMessages([
                'value' => 'A value is required.',
            ]);
        }

        $type = $definition->value_type ?? RuleValueType::Json;
        $parsed = $this->decodeRaw($trimmed, $type);

        return match ($type) {
            RuleValueType::Boolean => $this->assertBoolean($parsed),
            RuleValueType::Integer, RuleValueType::Duration => $this->assertInteger($parsed, $definition),
            RuleValueType::Decimal => $this->assertDecimal($parsed, $definition),
            RuleValueType::Enum => $this->assertEnumString($parsed, $definition),
            RuleValueType::List => $this->assertList($parsed),
            RuleValueType::Json => $this->assertJsonValue($parsed),
        };
    }

    private function decodeRaw(string $trimmed, RuleValueType $type): mixed
    {
        if ($type === RuleValueType::Enum) {
            try {
                $decoded = json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
                if (is_string($decoded) || is_int($decoded) || is_float($decoded) || is_bool($decoded)) {
                    return is_string($decoded) ? $decoded : (string) $decoded;
                }
            } catch (JsonException) {
                // plain string enum token
            }

            return $trimmed;
        }

        try {
            return json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            if (in_array($type, [RuleValueType::List, RuleValueType::Json], true)) {
                throw ValidationException::withMessages([
                    'value' => 'Value must be valid JSON for this rule type.',
                ]);
            }

            // Allow unquoted scalars for boolean/integer/decimal (e.g. true, 14).
            if ($type === RuleValueType::Boolean) {
                $lower = strtolower($trimmed);
                if (in_array($lower, ['true', 'false', '1', '0'], true)) {
                    return in_array($lower, ['true', '1'], true);
                }
            }

            if (in_array($type, [RuleValueType::Integer, RuleValueType::Duration, RuleValueType::Decimal], true)
                && is_numeric($trimmed)) {
                return $type === RuleValueType::Decimal ? (float) $trimmed : (int) $trimmed;
            }

            throw ValidationException::withMessages([
                'value' => 'Value is not valid for this rule type.',
            ]);
        }
    }

    private function assertBoolean(mixed $parsed): bool
    {
        if (is_bool($parsed)) {
            return $parsed;
        }

        if ($parsed === 0 || $parsed === 1 || $parsed === '0' || $parsed === '1') {
            return (bool) (int) $parsed;
        }

        throw ValidationException::withMessages([
            'value' => 'Value must be a boolean (true/false).',
        ]);
    }

    private function assertInteger(mixed $parsed, RuleDefinition $definition): int
    {
        if (is_bool($parsed) || ! is_numeric($parsed) || (float) $parsed != (int) $parsed) {
            throw ValidationException::withMessages([
                'value' => 'Value must be an integer.',
            ]);
        }

        $int = (int) $parsed;
        $this->assertNumericBounds($int, $definition);

        return $int;
    }

    private function assertDecimal(mixed $parsed, RuleDefinition $definition): float
    {
        if (is_bool($parsed) || ! is_numeric($parsed)) {
            throw ValidationException::withMessages([
                'value' => 'Value must be a number.',
            ]);
        }

        $float = (float) $parsed;
        $this->assertNumericBounds($float, $definition);

        return $float;
    }

    private function assertEnumString(mixed $parsed, RuleDefinition $definition): string
    {
        if (! is_string($parsed) && ! is_numeric($parsed)) {
            throw ValidationException::withMessages([
                'value' => 'Value must be a string enum token.',
            ]);
        }

        $token = (string) $parsed;
        $allowed = is_array($definition->allowed_values) ? $definition->allowed_values : [];
        if ($allowed !== [] && ! in_array($token, $allowed, true)) {
            throw ValidationException::withMessages([
                'value' => 'Value is not in the allowed set for this rule.',
            ]);
        }

        return $token;
    }

    private function assertList(mixed $parsed): array
    {
        if (! is_array($parsed) || $this->isAssoc($parsed)) {
            throw ValidationException::withMessages([
                'value' => 'Value must be a JSON list (array).',
            ]);
        }

        return array_values($parsed);
    }

    private function assertJsonValue(mixed $parsed): mixed
    {
        if (! is_array($parsed) && ! is_bool($parsed) && ! is_numeric($parsed) && ! is_string($parsed) && $parsed !== null) {
            throw ValidationException::withMessages([
                'value' => 'Value must be valid JSON.',
            ]);
        }

        return $parsed;
    }

    private function assertNumericBounds(int|float $value, RuleDefinition $definition): void
    {
        if ($definition->min_value !== null && $value < (float) $definition->min_value) {
            throw ValidationException::withMessages([
                'value' => 'Value is below the minimum for this rule.',
            ]);
        }

        if ($definition->max_value !== null && $value > (float) $definition->max_value) {
            throw ValidationException::withMessages([
                'value' => 'Value is above the maximum for this rule.',
            ]);
        }
    }

    /**
     * @param  array<mixed>  $value
     */
    private function isAssoc(array $value): bool
    {
        if ($value === []) {
            return false;
        }

        return array_keys($value) !== range(0, count($value) - 1);
    }
}
