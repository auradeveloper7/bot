<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->unique()->constrained('stores')->cascadeOnDelete();
            $table->boolean('enabled')->default(false);
            $table->json('reward_referrer')->nullable();
            $table->json('reward_referred_customer')->nullable();
            $table->boolean('allow_self_referral')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('referral_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('customer_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('code', 32);
            $table->timestamps();

            $table->unique(['store_id', 'customer_user_id']);
            $table->unique(['store_id', 'code']);
            $table->index(['store_id', 'code']);
        });

        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('referral_code_id')->constrained('referral_codes')->restrictOnDelete();
            $table->foreignId('referrer_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('referred_user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 32);
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('rewarded_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['store_id', 'referred_user_id']);
            $table->index(['store_id', 'status']);
            $table->index(['store_id', 'referrer_user_id']);
        });

        Schema::create('customer_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reward_key', 128);
            $table->string('reward_type', 64);
            $table->string('status', 32);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->json('metadata')->nullable();
            $table->string('source_type', 64);
            $table->unsignedBigInteger('source_id');
            $table->timestamps();

            $table->unique(['source_type', 'source_id']);
            $table->index(['store_id', 'user_id', 'status']);
        });

        Schema::create('referral_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('referral_id')->constrained('referrals')->cascadeOnDelete();
            $table->foreignId('beneficiary_user_id')->constrained('users')->restrictOnDelete();
            $table->string('side', 16);
            $table->string('target', 64);
            $table->string('target_key', 128);
            $table->unsignedInteger('duration_days')->nullable();
            $table->foreignId('store_entitlement_id')->nullable()->constrained('store_entitlements')->nullOnDelete();
            $table->foreignId('customer_reward_id')->nullable()->constrained('customer_rewards')->nullOnDelete();
            $table->string('status', 32)->default('pending');
            $table->timestamp('granted_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['referral_id', 'side']);
            $table->index(['store_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_rewards');
        Schema::dropIfExists('customer_rewards');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('referral_codes');
        Schema::dropIfExists('referral_programs');
    }
};
