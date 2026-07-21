<?php

namespace App\Enums;

enum TelegramBotConnectionStatus: string
{
    case Pending = 'pending';
    case Connected = 'connected';
    case Invalid = 'invalid';
    case Disconnected = 'disconnected';
}
