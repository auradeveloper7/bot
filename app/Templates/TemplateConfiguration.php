<?php

namespace App\Templates;

use Illuminate\Validation\ValidationException;

/**
 * Typed appearance-only template configuration (schema v1).
 * No HTML/JS/executable content; never grants capabilities.
 */
final class TemplateConfiguration
{
    public const SCHEMA_VERSION = 1;

    /** @var list<string> */
    public const LAYOUTS = ['classic', 'compact'];

    /** @var list<string> */
    public const FONTS = ['sans', 'serif', 'display'];

    /** @var list<string> */
    public const RADII = ['none', 'sm', 'md', 'lg'];

    /** @var list<string> */
    public const HEADER_STYLES = ['simple', 'banner'];

    /** @var list<string> */
    public const CARD_STYLES = ['flat', 'outlined'];

    /** @var list<int> */
    public const COLUMNS = [2, 3, 4];

    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly int $schemaVersion,
        public readonly string $layout,
        public readonly string $primaryColor,
        public readonly string $secondaryColor,
        public readonly string $backgroundColor,
        public readonly string $textColor,
        public readonly string $fontFamily,
        public readonly string $borderRadius,
        public readonly bool $showLogo,
        public readonly bool $showStoreName,
        public readonly string $headerStyle,
        public readonly int $gridColumns,
        public readonly bool $showPrice,
        public readonly string $cardStyle,
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function fromArray(array $raw): self
    {
        $normalized = self::validateAndNormalize($raw);

        return new self(
            schemaVersion: (int) $normalized['schema_version'],
            layout: $normalized['layout'],
            primaryColor: $normalized['theme']['primary_color'],
            secondaryColor: $normalized['theme']['secondary_color'],
            backgroundColor: $normalized['theme']['background_color'],
            textColor: $normalized['theme']['text_color'],
            fontFamily: $normalized['theme']['font_family'],
            borderRadius: $normalized['theme']['border_radius'],
            showLogo: $normalized['header']['show_logo'],
            showStoreName: $normalized['header']['show_store_name'],
            headerStyle: $normalized['header']['style'],
            gridColumns: $normalized['product_grid']['columns'],
            showPrice: $normalized['product_grid']['show_price'],
            cardStyle: $normalized['product_grid']['card_style'],
        );
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function validateAndNormalize(array $raw): array
    {
        $version = (int) ($raw['schema_version'] ?? 0);
        if ($version !== self::SCHEMA_VERSION) {
            throw ValidationException::withMessages([
                'configuration' => 'Unsupported template configuration schema version.',
            ]);
        }

        $layout = $raw['layout'] ?? null;
        if (! is_string($layout) || ! in_array($layout, self::LAYOUTS, true)) {
            throw ValidationException::withMessages([
                'configuration' => 'Invalid template layout.',
            ]);
        }

        $theme = is_array($raw['theme'] ?? null) ? $raw['theme'] : [];
        $header = is_array($raw['header'] ?? null) ? $raw['header'] : [];
        $grid = is_array($raw['product_grid'] ?? null) ? $raw['product_grid'] : [];

        // Reject unknown top-level keys (no arbitrary payload / executable slots).
        $allowedRoot = ['schema_version', 'layout', 'theme', 'header', 'product_grid'];
        foreach (array_keys($raw) as $key) {
            if (! in_array($key, $allowedRoot, true)) {
                throw ValidationException::withMessages([
                    'configuration' => 'Template configuration contains disallowed keys.',
                ]);
            }
        }

        $normalized = [
            'schema_version' => self::SCHEMA_VERSION,
            'layout' => $layout,
            'theme' => [
                'primary_color' => self::requireHex($theme['primary_color'] ?? null, 'primary_color'),
                'secondary_color' => self::requireHex($theme['secondary_color'] ?? null, 'secondary_color'),
                'background_color' => self::requireHex($theme['background_color'] ?? null, 'background_color'),
                'text_color' => self::requireHex($theme['text_color'] ?? null, 'text_color'),
                'font_family' => self::requireEnum($theme['font_family'] ?? null, self::FONTS, 'font_family'),
                'border_radius' => self::requireEnum($theme['border_radius'] ?? null, self::RADII, 'border_radius'),
            ],
            'header' => [
                'show_logo' => (bool) ($header['show_logo'] ?? true),
                'show_store_name' => (bool) ($header['show_store_name'] ?? true),
                'style' => self::requireEnum($header['style'] ?? null, self::HEADER_STYLES, 'header.style'),
            ],
            'product_grid' => [
                'columns' => self::requireIntEnum($grid['columns'] ?? null, self::COLUMNS, 'product_grid.columns'),
                'show_price' => (bool) ($grid['show_price'] ?? true),
                'card_style' => self::requireEnum($grid['card_style'] ?? null, self::CARD_STYLES, 'product_grid.card_style'),
            ],
        ];

        return $normalized;
    }

    /**
     * Safe props for the single reusable appearance renderer (no HTML/JS).
     *
     * @return array<string, mixed>
     */
    public function toRendererProps(): array
    {
        return [
            'schema_version' => $this->schemaVersion,
            'layout' => $this->layout,
            'theme' => [
                'primary_color' => $this->primaryColor,
                'secondary_color' => $this->secondaryColor,
                'background_color' => $this->backgroundColor,
                'text_color' => $this->textColor,
                'font_family' => $this->fontFamily,
                'border_radius' => $this->borderRadius,
            ],
            'header' => [
                'show_logo' => $this->showLogo,
                'show_store_name' => $this->showStoreName,
                'style' => $this->headerStyle,
            ],
            'product_grid' => [
                'columns' => $this->gridColumns,
                'show_price' => $this->showPrice,
                'card_style' => $this->cardStyle,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->toRendererProps();
    }

    private static function requireHex(mixed $value, string $field): string
    {
        if (! is_string($value) || ! preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $value)) {
            throw ValidationException::withMessages([
                'configuration' => "Invalid color for {$field}.",
            ]);
        }

        return strtoupper(strlen($value) === 4
            ? sprintf('#%s%s%s%s%s%s', $value[1], $value[1], $value[2], $value[2], $value[3], $value[3])
            : $value);
    }

    /**
     * @param  list<string>  $allowed
     */
    private static function requireEnum(mixed $value, array $allowed, string $field): string
    {
        if (! is_string($value) || ! in_array($value, $allowed, true)) {
            throw ValidationException::withMessages([
                'configuration' => "Invalid value for {$field}.",
            ]);
        }

        return $value;
    }

    /**
     * @param  list<int>  $allowed
     */
    private static function requireIntEnum(mixed $value, array $allowed, string $field): int
    {
        $int = is_numeric($value) ? (int) $value : null;
        if ($int === null || ! in_array($int, $allowed, true)) {
            throw ValidationException::withMessages([
                'configuration' => "Invalid value for {$field}.",
            ]);
        }

        return $int;
    }
}
