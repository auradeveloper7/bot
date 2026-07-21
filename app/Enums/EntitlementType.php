<?php

namespace App\Enums;

enum EntitlementType: string
{
    case Free = 'free';
    case Trial = 'trial';
    case Paid = 'paid';
    case Subscription = 'subscription';
    case Lifetime = 'lifetime';
    case Gifted = 'gifted';
    case Promotional = 'promotional';
}
