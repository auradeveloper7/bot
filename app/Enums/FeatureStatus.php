<?php

namespace App\Enums;

/**
 * Feature commercial/availability status (V1 metadata — no payment execution yet).
 */
enum FeatureStatus: string
{
    case Free = 'free';
    case Paid = 'paid';
    case Subscription = 'subscription';
    case Lifetime = 'lifetime';
    case Gifted = 'gifted';
    case Disabled = 'disabled';
}
