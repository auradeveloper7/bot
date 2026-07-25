<?php

namespace App\Telegram;

/**
 * Allow-listed Telegram operational event types (Phase 9.4).
 */
final class TelegramOperationalEventType
{
    public const ORDER_NEW = 'order_new';

    public const ORDER_STATUS = 'order_status';

    public const PAYMENT_OUTCOME = 'payment_outcome';

    public const BILLING_WARNING = 'billing_warning';

    /** @var list<string> */
    public const ALL = [
        self::ORDER_NEW,
        self::ORDER_STATUS,
        self::PAYMENT_OUTCOME,
        self::BILLING_WARNING,
    ];

    public static function isValid(string $eventType): bool
    {
        return in_array($eventType, self::ALL, true);
    }

    /**
     * Column on telegram_notification_preferences for this event.
     */
    public static function preferenceColumn(string $eventType): string
    {
        return match ($eventType) {
            self::ORDER_NEW => 'order_new',
            self::ORDER_STATUS => 'order_status',
            self::PAYMENT_OUTCOME => 'payment_outcome',
            self::BILLING_WARNING => 'billing_warning',
            default => throw new \InvalidArgumentException('Invalid Telegram operational event type.'),
        };
    }
}
