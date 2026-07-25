<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->string('card_to_card_number', 16)->nullable()->after('payment_preferences');
            $table->string('card_to_card_holder_name', 120)->nullable()->after('card_to_card_number');
            $table->text('card_to_card_instructions')->nullable()->after('card_to_card_holder_name');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->json('destination_snapshot')->nullable()->after('evidence_meta');
        });

        Schema::create('platform_card_to_card_settings', function (Blueprint $table) {
            $table->id();
            $table->string('card_number', 16);
            $table->string('card_holder_name', 120);
            $table->text('instructions')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_card_to_card_settings');

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('destination_snapshot');
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn([
                'card_to_card_number',
                'card_to_card_holder_name',
                'card_to_card_instructions',
            ]);
        });
    }
};
