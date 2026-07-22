<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->string('support_phone', 32)->nullable()->after('contact_username');
            $table->string('contact_instagram', 64)->nullable()->after('support_phone');
            $table->string('price_display_unit', 16)->nullable()->after('default_currency');
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn([
                'support_phone',
                'contact_instagram',
                'price_display_unit',
            ]);
        });
    }
};
