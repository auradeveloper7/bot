<?php

namespace App\Payments;

final class GatewayChargeResult
{
    /**
     * @param  array<string, mixed>  $safeMeta  Sanitized, non-secret metadata only
     */
    public function __construct(
        public readonly bool $accepted,
        public readonly bool $succeeded,
        public readonly ?string $gatewayReference,
        public readonly ?string $safeFailureReason = null,
        public readonly array $safeMeta = [],
    ) {}

    public static function processing(string $gatewayReference, array $safeMeta = []): self
    {
        return new self(true, false, $gatewayReference, null, $safeMeta);
    }

    public static function succeeded(string $gatewayReference, array $safeMeta = []): self
    {
        return new self(true, true, $gatewayReference, null, $safeMeta);
    }

    public static function failed(string $safeFailureReason, ?string $gatewayReference = null): self
    {
        return new self(true, false, $gatewayReference, $safeFailureReason);
    }

    public static function rejected(string $safeFailureReason): self
    {
        return new self(false, false, null, $safeFailureReason);
    }
}
