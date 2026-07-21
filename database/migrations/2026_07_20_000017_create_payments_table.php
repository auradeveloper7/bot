<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('public_reference', 64)->unique();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('payer_user_id')->constrained('users')->restrictOnDelete();
            $table->string('purpose', 32);
            $table->string('payable_type');
            $table->unsignedBigInteger('payable_id');
            $table->string('method', 32);
            $table->string('status', 32);
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency', 8);
            $table->string('idempotency_key', 128)->nullable();
            $table->json('evidence_meta')->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('gateway_provider', 64)->nullable();
            $table->string('gateway_reference', 128)->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('awaiting_review_at')->nullable();
            $table->timestamp('processing_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('succeeded_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamps();

            $table->unique(['store_id', 'idempotency_key']);
            $table->index(['store_id', 'status']);
            $table->index(['purpose', 'status']);
            $table->index(['payable_type', 'payable_id']);
            $table->index(['payer_user_id', 'status']);
            $table->index(['method', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
