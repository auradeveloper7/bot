<?php

namespace App\Payments;

/**
 * Immutable charge request built only from trusted Payment row data.
 */
final class PaymentChargeRequest
{
    public function __construct(
        public readonly string $publicReference,
        public readonly int $amountMinor,
        public readonly string $currency,
        public readonly int $storeId,
        public readonly int $paymentId,
    ) {}
}
