<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case AwaitingPayment = 'awaiting_payment';
    case Paid = 'paid';
    case Processing = 'processing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /** Statuses that count toward customer.max_open_orders. */
    public function isOpen(): bool
    {
        return match ($this) {
            self::Completed, self::Cancelled => false,
            default => true,
        };
    }
}
