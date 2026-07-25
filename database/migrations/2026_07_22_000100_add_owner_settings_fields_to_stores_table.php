<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->string('support_email', 255)->nullable()->after('support_phone');
            $table->string('address', 500)->nullable()->after('support_email');
            $table->string('banner_path')->nullable()->after('logo_path');
            $table->text('customer_notice')->nullable()->after('description');
            $table->json('payment_preferences')->nullable()->after('contact_instagram');
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn([
                'support_email',
                'address',
                'banner_path',
                'customer_notice',
                'payment_preferences',
            ]);
        });
    }
};
