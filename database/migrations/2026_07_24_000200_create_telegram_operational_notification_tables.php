<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 9.1 — schema for Telegram operational notification delivery (links, preferences, delivery log).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_chat_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->bigInteger('telegram_chat_id');
            $table->unsignedBigInteger('telegram_user_id')->nullable();
            $table->timestamp('linked_at')->nullable();
            $table->timestamps();

            $table->unique(['store_id', 'user_id']);
            $table->unique(['store_id', 'telegram_chat_id']);
            $table->index(['store_id', 'telegram_user_id']);
        });

        Schema::create('telegram_notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('order_new')->default(true);
            $table->boolean('order_status')->default(true);
            $table->boolean('payment_outcome')->default(true);
            $table->boolean('billing_warning')->default(true);
            $table->timestamps();

            $table->unique(['store_id', 'user_id']);
        });

        Schema::create('telegram_notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key', 191);
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('telegram_bot_id')->nullable()->constrained('telegram_bots')->nullOnDelete();
            $table->bigInteger('telegram_chat_id')->nullable();
            $table->string('event_type', 64);
            $table->string('reference_type', 64)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('status', 32)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->string('last_error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique('idempotency_key');
            $table->index(['store_id', 'status']);
            $table->index(['store_id', 'user_id']);
            $table->index(['store_id', 'event_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_notification_deliveries');
        Schema::dropIfExists('telegram_notification_preferences');
        Schema::dropIfExists('telegram_chat_links');
    }
};
