<?php

namespace App\Payments;

/**
 * Non-test placeholder: online gateway not integrated in V1.
 */
final class UnavailablePaymentGateway implements PaymentGateway
{
    public function charge(PaymentChargeRequest $request): GatewayChargeResult
    {
        return GatewayChargeResult::failed('Online payment gateway is not available.');
    }

    public function verifyCallback(array $payload): GatewayChargeResult
    {
        return GatewayChargeResult::rejected('Online payment gateway is not available.');
    }
}
