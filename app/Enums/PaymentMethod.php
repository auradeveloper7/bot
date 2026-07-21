<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case CardToCard = 'card_to_card';
    case OnlineGateway = 'online_gateway';
}
