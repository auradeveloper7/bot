<?php

namespace App\Enums;

enum StockMode: string
{
    case Finite = 'finite';
    case Unlimited = 'unlimited';
    case Manual = 'manual';
}
