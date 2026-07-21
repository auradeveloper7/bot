<?php

namespace App\Payments;

/**
 * Test-only fake gateway. No network, no credentials, no real provider.
 * Bound only when app environment is testing (see AppServiceProvider).
 */
final class FakePaymentGateway implements PaymentGateway
{
    public const PROVIDER = 'fake';

    /** @var list<PaymentChargeRequest> */
    public array $charges = [];

    /** @var list<array<string, mixed>> */
    public array $callbacks = [];

    public bool $autoSucceed = true;

    public ?string $forcedFailureReason = null;

    public function charge(PaymentChargeRequest $request): GatewayChargeResult
    {
        $this->charges[] = $request;

        if ($this->forcedFailureReason !== null) {
            return GatewayChargeResult::failed(
                $this->sanitize($this->forcedFailureReason),
                'fake-fail-'.$request->publicReference,
            );
        }

        $ref = 'fake-'.$request->publicReference;

        if ($this->autoSucceed) {
            return GatewayChargeResult::succeeded($ref, [
                'provider' => self::PROVIDER,
                'amount_minor' => $request->amountMinor,
                'currency' => $request->currency,
            ]);
        }

        return GatewayChargeResult::processing($ref, [
            'provider' => self::PROVIDER,
        ]);
    }

    public function verifyCallback(array $payload): GatewayChargeResult
    {
        $this->callbacks[] = $payload;

        $reference = isset($payload['public_reference']) && is_string($payload['public_reference'])
            ? $payload['public_reference']
            : null;
        $gatewayReference = isset($payload['gateway_reference']) && is_string($payload['gateway_reference'])
            ? $payload['gateway_reference']
            : null;
        $amount = isset($payload['amount_minor']) && is_numeric($payload['amount_minor'])
            ? (int) $payload['amount_minor']
            : null;
        $currency = isset($payload['currency']) && is_string($payload['currency'])
            ? strtoupper($payload['currency'])
            : null;
        $status = isset($payload['status']) && is_string($payload['status'])
            ? $payload['status']
            : null;

        if ($reference === null || $gatewayReference === null || $amount === null || $currency === null) {
            return GatewayChargeResult::rejected('Unknown or incomplete gateway callback.');
        }

        if (! str_starts_with($gatewayReference, 'fake-')) {
            return GatewayChargeResult::rejected('Mismatched gateway provider reference.');
        }

        if ($status === 'failed') {
            return GatewayChargeResult::failed(
                $this->sanitize((string) ($payload['failure_reason'] ?? 'Gateway payment failed.')),
                $gatewayReference,
            );
        }

        if ($status !== 'succeeded') {
            return GatewayChargeResult::rejected('Unsupported gateway callback status.');
        }

        return GatewayChargeResult::succeeded($gatewayReference, [
            'provider' => self::PROVIDER,
            'public_reference' => $reference,
            'amount_minor' => $amount,
            'currency' => $currency,
        ]);
    }

    private function sanitize(string $reason): string
    {
        $clean = trim(strip_tags($reason));
        $clean = preg_replace('/\s+/', ' ', $clean) ?? $clean;

        return mb_substr($clean, 0, 255);
    }
}
