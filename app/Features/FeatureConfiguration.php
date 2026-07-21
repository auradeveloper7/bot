<?php

namespace App\Features;

use Illuminate\Validation\ValidationException;

/**
 * Typed feature configuration schema (v1). Appearance/behavior metadata only — no payments, no HTML/JS.
 */
final class FeatureConfiguration
{
    public const SCHEMA_VERSION = 1;

    /** @var list<string> */
    public const ICONS = ['spark', 'box', 'globe', 'shield', 'truck', 'chart'];

    /**
     * @param  list<string>  $tags
     */
    public function __construct(
        public readonly int $schemaVersion,
        public readonly string $icon,
        public readonly ?string $badgeLabel,
        public readonly bool $requiresWizard,
        public readonly array $tags,
        public readonly array $defaultSettings,
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function fromArray(array $raw): self
    {
        $normalized = self::validateAndNormalize($raw);

        return new self(
            schemaVersion: (int) $normalized['schema_version'],
            icon: $normalized['ui']['icon'],
            badgeLabel: $normalized['ui']['badge_label'],
            requiresWizard: $normalized['flags']['requires_wizard'],
            tags: $normalized['tags'],
            defaultSettings: $normalized['default_settings'],
        );
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function validateAndNormalize(array $raw): array
    {
        $allowedRoot = ['schema_version', 'ui', 'flags', 'tags', 'default_settings'];
        foreach (array_keys($raw) as $key) {
            if (! in_array($key, $allowedRoot, true)) {
                throw ValidationException::withMessages([
                    'configuration' => 'Feature configuration contains disallowed keys.',
                ]);
            }
        }

        if ((int) ($raw['schema_version'] ?? 0) !== self::SCHEMA_VERSION) {
            throw ValidationException::withMessages([
                'configuration' => 'Unsupported feature configuration schema version.',
            ]);
        }

        $ui = is_array($raw['ui'] ?? null) ? $raw['ui'] : [];
        $flags = is_array($raw['flags'] ?? null) ? $raw['flags'] : [];
        $tags = $raw['tags'] ?? [];
        $defaults = $raw['default_settings'] ?? [];

        if (! is_array($tags)) {
            throw ValidationException::withMessages([
                'configuration' => 'Feature tags must be a list.',
            ]);
        }

        $normalizedTags = [];
        foreach ($tags as $tag) {
            if (! is_string($tag) || $tag === '' || strlen($tag) > 32) {
                throw ValidationException::withMessages([
                    'configuration' => 'Invalid feature tag.',
                ]);
            }
            $normalizedTags[] = $tag;
        }

        if (! is_array($defaults)) {
            throw ValidationException::withMessages([
                'configuration' => 'default_settings must be an object.',
            ]);
        }

        foreach ($defaults as $key => $value) {
            if (! is_string($key) || $key === '') {
                throw ValidationException::withMessages([
                    'configuration' => 'Invalid default_settings key.',
                ]);
            }
            if (is_array($value) || is_object($value)) {
                throw ValidationException::withMessages([
                    'configuration' => 'default_settings values must be scalars.',
                ]);
            }
        }

        $icon = $ui['icon'] ?? null;
        if (! is_string($icon) || ! in_array($icon, self::ICONS, true)) {
            throw ValidationException::withMessages([
                'configuration' => 'Invalid feature icon.',
            ]);
        }

        $badge = $ui['badge_label'] ?? null;
        if ($badge !== null && (! is_string($badge) || strlen($badge) > 40)) {
            throw ValidationException::withMessages([
                'configuration' => 'Invalid badge_label.',
            ]);
        }

        return [
            'schema_version' => self::SCHEMA_VERSION,
            'ui' => [
                'icon' => $icon,
                'badge_label' => $badge === '' ? null : $badge,
            ],
            'flags' => [
                'requires_wizard' => (bool) ($flags['requires_wizard'] ?? false),
            ],
            'tags' => array_values(array_unique($normalizedTags)),
            'default_settings' => $defaults,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'schema_version' => $this->schemaVersion,
            'ui' => [
                'icon' => $this->icon,
                'badge_label' => $this->badgeLabel,
            ],
            'flags' => [
                'requires_wizard' => $this->requiresWizard,
            ],
            'tags' => $this->tags,
            'default_settings' => $this->defaultSettings,
        ];
    }
}
