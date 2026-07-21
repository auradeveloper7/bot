<?php

namespace App\Shipping;

use App\Enums\ShippingMethod;
use App\Models\Product;
use App\Models\ShippingProfile;
use App\Models\Store;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Trusted shipping foundation: one profile per store, fixed/free/pickup only.
 */
final class ShippingService
{
    public function __construct(
        private readonly CurrentStoreResolver $stores,
        private readonly BusinessRuleEngine $rules,
    ) {}

    public function resolveCurrentStore(User $actor): Store
    {
        $store = $this->stores->resolve($actor);
        if ($store === null || ! Gate::forUser($actor)->allows('viewShipping', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    public function currentForActor(User $actor): ?ShippingProfile
    {
        $store = $this->resolveCurrentStore($actor);

        return $this->profileForStore($store);
    }

    public function profileForStore(Store $store): ?ShippingProfile
    {
        return ShippingProfile::query()->where('store_id', $store->id)->first();
    }

    public function activeProfileForStore(Store $store): ?ShippingProfile
    {
        return ShippingProfile::query()
            ->where('store_id', $store->id)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Create or replace the single shipping profile for the store.
     *
     * @param  array<string, mixed>  $input
     */
    public function upsertForActor(User $actor, array $input): ShippingProfile
    {
        $store = $this->stores->resolve($actor);
        if ($store === null || ! Gate::forUser($actor)->allows('manageShipping', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $this->upsertForStore($store, $input);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function upsertForStore(Store $store, array $input): ShippingProfile
    {
        $payload = $this->normalize($store, $input);

        return DB::transaction(function () use ($store, $payload): ShippingProfile {
            Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();

            $existing = ShippingProfile::query()
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $existing->fill($payload);
                $existing->save();

                return $existing->refresh();
            }

            return ShippingProfile::query()->create(array_merge($payload, [
                'store_id' => $store->id,
            ]));
        });
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  array<string, mixed>|null  $shippingAddress
     */
    public function quoteForProducts(
        Store $store,
        Collection $products,
        string $orderCurrency,
        ?array $shippingAddress = null,
        bool $enforceAddress = true,
    ): ShippingQuote {
        if (! $this->cartRequiresShipping($products)) {
            return ShippingQuote::skipped($orderCurrency);
        }

        $digitalSkip = (bool) $this->rules->effectiveValue(
            'ship.digital_skip',
            new EvaluationContext(storeId: $store->id),
        );
        if ($digitalSkip && $this->isDigitalOnly($products)) {
            return ShippingQuote::skipped($orderCurrency);
        }

        if (! (bool) $this->rules->effectiveValue('ship.enabled', new EvaluationContext(storeId: $store->id))) {
            throw ValidationException::withMessages([
                'shipping' => 'Shipping is disabled for this store.',
            ]);
        }

        $profile = $this->activeProfileForStore($store);
        if ($profile === null) {
            $requirePhysical = (bool) $this->rules->effectiveValue(
                'ship.require_for_physical',
                new EvaluationContext(storeId: $store->id),
            );
            if ($requirePhysical) {
                throw ValidationException::withMessages([
                    'shipping' => 'An active shipping profile is required for this order.',
                ]);
            }

            return ShippingQuote::skipped($orderCurrency);
        }

        $this->assertMethodValid($profile->method);
        $amount = $this->calculateAmount($profile);

        if (strtoupper((string) $profile->currency) !== strtoupper($orderCurrency)) {
            throw ValidationException::withMessages([
                'shipping' => 'Shipping currency must match order currency.',
            ]);
        }

        $normalizedAddress = null;
        if ($profile->requires_customer_address && $enforceAddress) {
            $normalizedAddress = $this->validateAddress($shippingAddress);
        }

        return ShippingQuote::fromProfile($profile, $amount, $normalizedAddress);
    }

    /**
     * @param  Collection<int, Product>  $products
     */
    public function cartRequiresShipping(Collection $products): bool
    {
        foreach ($products as $product) {
            if ($product instanceof Product && $product->requires_shipping) {
                return true;
            }
        }

        return false;
    }

    public function calculateAmount(ShippingProfile $profile): int
    {
        $this->assertMethodValid($profile->method);

        return match ($profile->method) {
            ShippingMethod::FixedPrice => max(0, (int) $profile->fixed_amount_minor),
            ShippingMethod::FreeShipping, ShippingMethod::LocalPickup => 0,
        };
    }

    public function assertMethodValid(ShippingMethod $method): void
    {
        // Enum exhaustiveness is the allow-list for V1.
        if (! in_array($method, ShippingMethod::cases(), true)) {
            throw ValidationException::withMessages([
                'method' => 'Unsupported shipping method.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>|null  $address
     * @return array<string, string>
     */
    public function validateAddress(?array $address): array
    {
        if ($address === null) {
            throw ValidationException::withMessages([
                'shipping_address' => 'A shipping address is required.',
            ]);
        }

        $line1 = trim((string) ($address['line1'] ?? ''));
        $city = trim((string) ($address['city'] ?? ''));
        $postal = trim((string) ($address['postal_code'] ?? ''));
        $country = strtoupper(trim((string) ($address['country'] ?? '')));

        $errors = [];
        if ($line1 === '' || mb_strlen($line1) > 200) {
            $errors['shipping_address.line1'] = 'Address line is required.';
        }
        if ($city === '' || mb_strlen($city) > 100) {
            $errors['shipping_address.city'] = 'City is required.';
        }
        if ($postal === '' || mb_strlen($postal) > 32) {
            $errors['shipping_address.postal_code'] = 'Postal code is required.';
        }
        if ($country === '' || ! preg_match('/^[A-Z]{2}$/', $country)) {
            $errors['shipping_address.country'] = 'Country must be a 2-letter code.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'line1' => $line1,
            'city' => $city,
            'postal_code' => $postal,
            'country' => $country,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function normalize(Store $store, array $input): array
    {
        $method = ShippingMethod::tryFrom((string) ($input['method'] ?? ''));
        if ($method === null) {
            throw ValidationException::withMessages([
                'method' => 'Shipping method must be fixed_price, free_shipping, or local_pickup.',
            ]);
        }

        $currency = strtoupper(trim((string) ($input['currency'] ?? $store->default_currency ?? 'IRR')));
        $decision = $this->rules->evaluate(
            'money.platform_currency_catalog',
            new EvaluationContext(candidate: $currency),
        );
        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'currency' => 'The selected currency is not supported.',
            ]);
        }

        $amount = 0;
        if ($method === ShippingMethod::FixedPrice) {
            $rawAmount = $input['fixed_amount_minor'] ?? null;
            if (is_int($rawAmount)) {
                $amount = $rawAmount;
            } elseif (is_string($rawAmount) && ctype_digit($rawAmount)) {
                $amount = (int) $rawAmount;
            } else {
                throw ValidationException::withMessages([
                    'fixed_amount_minor' => 'Fixed shipping amount must be an integer in minor units.',
                ]);
            }
            if ($amount < 0) {
                throw ValidationException::withMessages([
                    'fixed_amount_minor' => 'Fixed shipping amount cannot be negative.',
                ]);
            }
        }

        $requiresAddress = array_key_exists('requires_customer_address', $input)
            ? (bool) $input['requires_customer_address']
            : $method->defaultRequiresAddress();

        $description = null;
        if (array_key_exists('description', $input)) {
            $raw = $input['description'];
            $description = $raw === null || $raw === '' ? null : mb_substr(trim((string) $raw), 0, 500);
        }

        $isActive = array_key_exists('is_active', $input) ? (bool) $input['is_active'] : true;

        return [
            'method' => $method,
            'fixed_amount_minor' => $amount,
            'currency' => $currency,
            'requires_customer_address' => $requiresAddress,
            'description' => $description,
            'is_active' => $isActive,
        ];
    }

    /**
     * @param  Collection<int, Product>  $products
     */
    private function isDigitalOnly(Collection $products): bool
    {
        if ($products->isEmpty()) {
            return false;
        }

        foreach ($products as $product) {
            if (! $product instanceof Product) {
                return false;
            }
            if ($product->requires_shipping) {
                return false;
            }
        }

        return true;
    }
}
