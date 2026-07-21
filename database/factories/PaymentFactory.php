<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_reference' => 'PAY-'.Str::upper((string) Str::ulid()),
            'store_id' => Store::factory(),
            'payer_user_id' => User::factory()->customer(),
            'purpose' => PaymentPurpose::StoreOrder,
            'payable_type' => Order::class,
            'payable_id' => Order::factory(),
            'method' => PaymentMethod::CardToCard,
            'status' => PaymentStatus::Pending,
            'amount_minor' => 100000,
            'currency' => 'IRR',
            'idempotency_key' => null,
            'evidence_meta' => null,
            'receipt_path' => null,
            'gateway_provider' => null,
            'gateway_reference' => null,
            'failure_reason' => null,
        ];
    }
}
