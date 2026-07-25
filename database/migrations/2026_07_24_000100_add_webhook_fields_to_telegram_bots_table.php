<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Webhook public id + encrypted secret for Telegram Bot API integration (Phase 8).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telegram_bots', function (Blueprint $table) {
            $table->uuid('webhook_public_id')->nullable()->unique()->after('store_id');
            $table->text('webhook_secret')->nullable()->after('bot_token');
            $table->timestamp('webhook_synced_at')->nullable()->after('last_checked_at');
            $table->timestamp('menu_button_synced_at')->nullable()->after('webhook_synced_at');
        });
    }

    public function down(): void
    {
        Schema::table('telegram_bots', function (Blueprint $table) {
            $table->dropColumn([
                'webhook_public_id',
                'webhook_secret',
                'webhook_synced_at',
                'menu_button_synced_at',
            ]);
        });
    }
};
