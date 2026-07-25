<?php

namespace App\Payments;

use App\Models\PlatformCardToCardSetting;
use App\Models\Store;
use Illuminate\Validation\ValidationException;

/**
 * Card-to-card destination helpers: digit normalize, validate, immutable snapshots.
 */
final class CardToCardDestination
{
    public const SOURCE_STORE = 'store';

    public const SOURCE_PLATFORM = 'platform';

    public static function normalizeDigits(string $value): string
    {
        $map = [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ];

        $converted = strtr($value, $map);

        return preg_replace('/\D+/', '', $converted) ?? '';
    }

    public static function isValidCardNumber(string $normalized): bool
    {
        return (bool) preg_match('/^\d{16}$/', $normalized);
    }

    public static function formatForDisplay(string $normalized): string
    {
        if (! self::isValidCardNumber($normalized)) {
            return $normalized;
        }

        return trim(chunk_split($normalized, 4, ' '));
    }

    public static function lastFour(string $normalized): string
    {
        return self::isValidCardNumber($normalized) ? substr($normalized, -4) : '****';
    }

    /**
     * @return array{card_number: string, card_holder_name: string, instructions: string|null, source: string, snapshotted_at: string}|null
     */
    public static function fromStore(Store $store): ?array
    {
        $number = is_string($store->card_to_card_number) ? $store->card_to_card_number : '';
        $holder = is_string($store->card_to_card_holder_name) ? trim($store->card_to_card_holder_name) : '';
        $instructions = is_string($store->card_to_card_instructions) ? trim($store->card_to_card_instructions) : '';

        if (! self::isValidCardNumber($number) || $holder === '') {
            return null;
        }

        return self::snapshot($number, $holder, $instructions !== '' ? $instructions : null, self::SOURCE_STORE);
    }

    /**
     * @return array{card_number: string, card_holder_name: string, instructions: string|null, source: string, snapshotted_at: string}|null
     */
    public static function fromPlatform(?PlatformCardToCardSetting $setting): ?array
    {
        if ($setting === null) {
            return null;
        }

        $number = is_string($setting->card_number) ? $setting->card_number : '';
        $holder = is_string($setting->card_holder_name) ? trim($setting->card_holder_name) : '';
        $instructions = is_string($setting->instructions) ? trim($setting->instructions) : '';

        if (! self::isValidCardNumber($number) || $holder === '') {
            return null;
        }

        return self::snapshot($number, $holder, $instructions !== '' ? $instructions : null, self::SOURCE_PLATFORM);
    }

    public static function storeIsConfigured(Store $store): bool
    {
        return self::fromStore($store) !== null;
    }

    public static function platformIsConfigured(): bool
    {
        return self::fromPlatform(PlatformCardToCardSetting::current()) !== null;
    }

    /**
     * @return array{card_number: string, card_holder_name: string, instructions: string|null, source: string, snapshotted_at: string}
     */
    public static function snapshot(
        string $cardNumber,
        string $holderName,
        ?string $instructions,
        string $source,
    ): array {
        return [
            'card_number' => $cardNumber,
            'card_holder_name' => $holderName,
            'instructions' => $instructions,
            'source' => $source,
            'snapshotted_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @param  array{card_number?: mixed, card_holder_name?: mixed, instructions?: mixed}|null  $snapshot
     * @return array{card_number: string, card_holder_name: string, instructions: string|null, card_number_display: string}|null
     */
    public static function toPublicPayload(?array $snapshot): ?array
    {
        if ($snapshot === null) {
            return null;
        }

        $number = isset($snapshot['card_number']) && is_string($snapshot['card_number'])
            ? $snapshot['card_number']
            : '';
        $holder = isset($snapshot['card_holder_name']) && is_string($snapshot['card_holder_name'])
            ? $snapshot['card_holder_name']
            : '';
        $instructions = isset($snapshot['instructions']) && is_string($snapshot['instructions'])
            ? $snapshot['instructions']
            : null;

        if (! self::isValidCardNumber($number) || $holder === '') {
            return null;
        }

        return [
            'card_number' => $number,
            'card_number_display' => self::formatForDisplay($number),
            'card_holder_name' => $holder,
            'instructions' => $instructions !== '' ? $instructions : null,
        ];
    }

    /**
     * @return array{card_number: string, card_holder_name: string, instructions: string|null, source: string, snapshotted_at: string}
     */
    public static function requireStoreDestination(Store $store): array
    {
        $destination = self::fromStore($store);
        if ($destination === null) {
            throw ValidationException::withMessages([
                'method' => 'Card-to-card is unavailable until this store configures a valid destination card.',
            ]);
        }

        return $destination;
    }

    /**
     * @return array{card_number: string, card_holder_name: string, instructions: string|null, source: string, snapshotted_at: string}
     */
    public static function requirePlatformDestination(): array
    {
        $destination = self::fromPlatform(PlatformCardToCardSetting::current());
        if ($destination === null) {
            throw ValidationException::withMessages([
                'method' => 'Card-to-card is unavailable until Aura configures a valid destination card.',
            ]);
        }

        return $destination;
    }

    /**
     * Normalize and validate owner/platform card inputs for persistence.
     *
     * @return array{card_number: string, card_holder_name: string, instructions: string|null}
     */
    public static function normalizeWritableInput(
        ?string $rawNumber,
        ?string $rawHolder,
        ?string $rawInstructions,
        bool $required,
    ): array {
        $number = self::normalizeDigits((string) ($rawNumber ?? ''));
        $holder = trim((string) ($rawHolder ?? ''));
        $instructions = trim((string) ($rawInstructions ?? ''));
        $instructions = $instructions !== '' ? mb_substr($instructions, 0, 2000) : null;

        if (! $required && $number === '' && $holder === '' && $instructions === null) {
            return [
                'card_number' => '',
                'card_holder_name' => '',
                'instructions' => null,
            ];
        }

        if ($number === '' || ! self::isValidCardNumber($number)) {
            throw ValidationException::withMessages([
                'card_to_card_number' => 'Card number must be exactly 16 digits.',
            ]);
        }

        if ($holder === '' || mb_strlen($holder) > 120) {
            throw ValidationException::withMessages([
                'card_to_card_holder_name' => 'Card holder name is required (max 120 characters).',
            ]);
        }

        return [
            'card_number' => $number,
            'card_holder_name' => mb_substr($holder, 0, 120),
            'instructions' => $instructions,
        ];
    }
}
