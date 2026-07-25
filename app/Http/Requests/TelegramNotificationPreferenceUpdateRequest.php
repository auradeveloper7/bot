<?php

namespace App\Http\Requests;

use App\Telegram\TelegramNotificationPreferenceService;
use Illuminate\Foundation\Http\FormRequest;

class TelegramNotificationPreferenceUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [];
        foreach (TelegramNotificationPreferenceService::EVENT_KEYS as $key) {
            $rules[$key] = ['required', 'boolean'];
        }

        return $rules;
    }

    /**
     * @return array{order_new: bool, order_status: bool, payment_outcome: bool, billing_warning: bool}
     */
    public function preferences(): array
    {
        /** @var array{order_new: bool, order_status: bool, payment_outcome: bool, billing_warning: bool} */
        return [
            'order_new' => $this->boolean('order_new'),
            'order_status' => $this->boolean('order_status'),
            'payment_outcome' => $this->boolean('payment_outcome'),
            'billing_warning' => $this->boolean('billing_warning'),
        ];
    }
}
