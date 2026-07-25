<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Payments\CardToCardDestination;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_reference',
        'store_id',
        'payer_user_id',
        'purpose',
        'payable_type',
        'payable_id',
        'method',
        'status',
        'amount_minor',
        'currency',
        'idempotency_key',
        'evidence_meta',
        'destination_snapshot',
        'receipt_path',
        'gateway_provider',
        'gateway_reference',
        'failure_reason',
        'reviewed_by_user_id',
        'awaiting_review_at',
        'processing_at',
        'reviewed_at',
        'succeeded_at',
        'failed_at',
        'cancelled_at',
        'expired_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purpose' => PaymentPurpose::class,
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'amount_minor' => 'integer',
            'evidence_meta' => 'array',
            'destination_snapshot' => 'array',
            'awaiting_review_at' => 'datetime',
            'processing_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'succeeded_at' => 'datetime',
            'failed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payer_user_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Safe payload — never includes receipt binary or secrets.
     *
     * @return array<string, mixed>
     */
    public function toPayload(bool $includeReceiptMeta = false): array
    {
        $evidence = is_array($this->evidence_meta) ? $this->evidence_meta : null;
        if ($evidence !== null && ! $includeReceiptMeta) {
            unset($evidence['receipt_original_name'], $evidence['receipt_mime']);
        }

        $destination = is_array($this->destination_snapshot) ? $this->destination_snapshot : null;

        return [
            'id' => $this->id,
            'public_reference' => $this->public_reference,
            'store_id' => $this->store_id,
            'payer_user_id' => $this->payer_user_id,
            'purpose' => $this->purpose?->value,
            'payable_type' => $this->payable_type,
            'payable_id' => $this->payable_id,
            'method' => $this->method?->value,
            'status' => $this->status?->value,
            'amount_minor' => $this->amount_minor,
            'currency' => $this->currency,
            'evidence_meta' => $evidence,
            'destination' => CardToCardDestination::toPublicPayload($destination),
            'has_receipt' => $this->receipt_path !== null && $this->receipt_path !== '',
            'gateway_provider' => $this->gateway_provider,
            'gateway_reference' => $this->gateway_reference,
            'failure_reason' => $this->failure_reason,
            'awaiting_review_at' => $this->awaiting_review_at?->toIso8601String(),
            'processing_at' => $this->processing_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'succeeded_at' => $this->succeeded_at?->toIso8601String(),
            'failed_at' => $this->failed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'expired_at' => $this->expired_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
