<?php

use App\Enums\TelegramBotConnectionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_bots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->text('bot_token')->nullable();
            $table->unsignedBigInteger('telegram_bot_id')->nullable();
            $table->string('username')->nullable();
            $table->string('display_name')->nullable();
            $table->string('connection_status', 32)->default(TelegramBotConnectionStatus::Pending->value);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->unique('store_id');
            $table->unique('telegram_bot_id');
            $table->index('connection_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_bots');
    }
};
