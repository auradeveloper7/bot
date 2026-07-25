<?php

namespace App\Telegram;

use App\Models\Store;
use App\Models\TelegramNotificationPreference;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Read/write Telegram operational notification preferences (Phase 9.6).
 * Missing row ⇒ all events treated as enabled.
 */
final class TelegramNotificationPreferenceService
{
    /** @var list<string> */
    public const EVENT_KEYS = [
        TelegramOperationalEventType::ORDER_NEW,
        TelegramOperationalEventType::ORDER_STATUS,
        TelegramOperationalEventType::PAYMENT_OUTCOME,
        TelegramOperationalEventType::BILLING_WARNING,
    ];

    /**
     * @return array{
     *     order_new: bool,
     *     order_status: bool,
     *     payment_outcome: bool,
     *     billing_warning: bool
     * }
     */
    public function getFor(Store $store, User $user): array
    {
        $row = TelegramNotificationPreference::query()
            ->where('store_id', $store->id)
            ->where('user_id', $user->id)
            ->first();

        if ($row === null) {
            return $this->defaults();
        }

        return [
            'order_new' => (bool) $row->order_new,
            'order_status' => (bool) $row->order_status,
            'payment_outcome' => (bool) $row->payment_outcome,
            'billing_warning' => (bool) $row->billing_warning,
        ];
    }

    public function isEnabled(Store $store, User $user, string $eventType): bool
    {
        if (! TelegramOperationalEventType::isValid($eventType)) {
            return false;
        }

        $prefs = $this->getFor($store, $user);
        $column = TelegramOperationalEventType::preferenceColumn($eventType);

        return (bool) ($prefs[$column] ?? true);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     order_new: bool,
     *     order_status: bool,
     *     payment_outcome: bool,
     *     billing_warning: bool
     * }
     */
    public function updateFor(Store $store, User $user, array $input): array
    {
        $normalized = $this->normalizeInput($input);

        return DB::transaction(function () use ($store, $user, $normalized): array {
            $row = TelegramNotificationPreference::query()->updateOrCreate(
                [
                    'store_id' => $store->id,
                    'user_id' => $user->id,
                ],
                $normalized,
            );

            return [
                'order_new' => (bool) $row->order_new,
                'order_status' => (bool) $row->order_status,
                'payment_outcome' => (bool) $row->payment_outcome,
                'billing_warning' => (bool) $row->billing_warning,
            ];
        });
    }

    /**
     * @return array{
     *     order_new: bool,
     *     order_status: bool,
     *     payment_outcome: bool,
     *     billing_warning: bool
     * }
     */
    public function defaults(): array
    {
        return [
            'order_new' => true,
            'order_status' => true,
            'payment_outcome' => true,
            'billing_warning' => true,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     order_new: bool,
     *     order_status: bool,
     *     payment_outcome: bool,
     *     billing_warning: bool
     * }
     */
    private function normalizeInput(array $input): array
    {
        $errors = [];
        $out = [];

        foreach (self::EVENT_KEYS as $key) {
            if (! array_key_exists($key, $input)) {
                $errors[$key] = 'The '.$key.' field is required.';

                continue;
            }

            $value = $input[$key];
            if (is_bool($value)) {
                $out[$key] = $value;

                continue;
            }

            if ($value === 1 || $value === 0 || $value === '1' || $value === '0') {
                $out[$key] = (bool) (int) $value;

                continue;
            }

            if ($value === 'true' || $value === 'false') {
                $out[$key] = $value === 'true';

                continue;
            }

            $errors[$key] = 'The '.$key.' field must be true or false.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        /** @var array{order_new: bool, order_status: bool, payment_outcome: bool, billing_warning: bool} $out */
        return $out;
    }
}
