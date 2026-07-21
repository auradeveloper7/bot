<?php

namespace App\Enums;

enum ReferralStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Rewarded = 'rewarded';
    case Cancelled = 'cancelled';

    public function canTransitionTo(self $to): bool
    {
        return match ($this) {
            self::Pending => in_array($to, [self::Completed, self::Cancelled], true),
            self::Completed => in_array($to, [self::Rewarded, self::Cancelled], true),
            self::Rewarded, self::Cancelled => false,
        };
    }
}
