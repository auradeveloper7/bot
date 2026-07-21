<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case AwaitingReview = 'awaiting_review';
    case Processing = 'processing';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Succeeded, self::Failed, self::Cancelled, self::Expired => true,
            default => false,
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return match ($this) {
            self::Pending => in_array($to, [
                self::AwaitingReview,
                self::Processing,
                self::Cancelled,
                self::Expired,
                self::Failed,
            ], true),
            self::AwaitingReview => in_array($to, [
                self::Succeeded,
                self::Failed,
                self::Cancelled,
                self::Expired,
            ], true),
            self::Processing => in_array($to, [
                self::Succeeded,
                self::Failed,
                self::Cancelled,
                self::Expired,
            ], true),
            self::Succeeded, self::Failed, self::Cancelled, self::Expired => false,
        };
    }
}
