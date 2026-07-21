<?php

namespace App\Enums;

enum NotificationCategory: string
{
    case Order = 'order';
    case Payment = 'payment';
    case Subscription = 'subscription';
    case Trial = 'trial';
    case Referral = 'referral';
    case DigitalDelivery = 'digital_delivery';
    case System = 'system';
}
