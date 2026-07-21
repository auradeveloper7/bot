<?php

namespace App\Shipping;

use App\Enums\ShippingMethod;
use App\Models\ShippingProfile;

/**
 * Server-side shipping calculation result for checkout.
 */
final class ShippingQuote
{
    /**
     * @param  array<string, string>|null  $address
     */
    public function __construct(
        public readonly bool $required,
        public readonly bool $skipped,
        public readonly ?ShippingMethod $method,
        public readonly int $amountMinor,
        public readonly string $currency,
        public readonly bool $requiresAddress,
        public readonly ?string $description,
        public readonly ?array $address = null,
    ) {}

    public static function skipped(string $currency): self
    {
        return new self(
            required: false,
            skipped: true,
            method: null,
            amountMinor: 0,
            currency: $currency,
            requiresAddress: false,
            description: null,
            address: null,
        );
    }

    public static function fromProfile(
        ShippingProfile $profile,
        int $amountMinor,
        ?array $address,
    ): self {
        return new self(
            required: true,
            skipped: false,
            method: $profile->method,
            amountMinor: $amountMinor,
            currency: (string) $profile->currency,
            requiresAddress: (bool) $profile->requires_customer_address,
            description: $profile->description,
            address: $address,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return [
            'required' => $this->required,
            'skipped' => $this->skipped,
            'method' => $this->method?->value,
            'amount_minor' => $this->amountMinor,
            'currency' => $this->currency,
            'requires_customer_address' => $this->requiresAddress,
            'description' => $this->description,
        ];
    }
}
