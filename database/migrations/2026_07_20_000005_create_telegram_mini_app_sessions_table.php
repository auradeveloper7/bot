<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_mini_app_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->unsignedBigInteger('telegram_user_id');
            $table->string('telegram_username')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('language_code', 16)->nullable();
            $table->boolean('is_premium')->nullable();
            $table->unsignedBigInteger('auth_date');
            $table->string('query_id')->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('expires_at');
            $table->timestamp('last_seen_at');
            $table->timestamps();

            $table->unique(['store_id', 'telegram_user_id']);
            $table->index(['store_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_mini_app_sessions');
    }
};
