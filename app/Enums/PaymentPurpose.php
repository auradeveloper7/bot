<?php

namespace App\Enums;

enum PaymentPurpose: string
{
    case StoreOrder = 'store_order';
    case PlatformSubscription = 'platform_subscription';
}
