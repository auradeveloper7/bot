<?php

namespace App\Enums;

enum NotificationAudience: string
{
    case PlatformAdmin = 'platform_admin';
    case StoreOwner = 'store_owner';
    case StoreAdmin = 'store_admin';
    case Customer = 'customer';
}
