<?php

namespace App\Payments;

/**
 * Generic online payment gateway contract. V1 ships FakePaymentGateway for tests only.
 */
interface PaymentGateway
{
    /**
     * Initiate a charge for an already-persisted payment (amount/currency from payment row).
     */
    public function charge(PaymentChargeRequest $request): GatewayChargeResult;

    /**
     * Verify a provider callback payload. Must reject unknown/mismatched references.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyCallback(array $payload): GatewayChargeResult;
}
