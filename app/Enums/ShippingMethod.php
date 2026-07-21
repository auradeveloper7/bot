<?php

namespace App\Enums;

enum ShippingMethod: string
{
    case FixedPrice = 'fixed_price';
    case FreeShipping = 'free_shipping';
    case LocalPickup = 'local_pickup';

    public function defaultRequiresAddress(): bool
    {
        return match ($this) {
            self::LocalPickup => false,
            self::FixedPrice, self::FreeShipping => true,
        };
    }
}
