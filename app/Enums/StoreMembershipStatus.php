<?php

namespace App\Enums;

enum StoreMembershipStatus: string
{
    case Active = 'active';
    case Revoked = 'revoked';
}
