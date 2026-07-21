<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->text('description')->nullable()->after('slug');
            $table->string('logo_path')->nullable()->after('description');
            $table->string('primary_color', 7)->nullable()->after('logo_path');
            $table->string('default_language', 16)->nullable()->after('primary_color');
            $table->string('default_currency', 8)->nullable()->after('default_language');
            $table->string('timezone', 64)->nullable()->after('default_currency');
            $table->string('contact_username', 64)->nullable()->after('timezone');
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn([
                'description',
                'logo_path',
                'primary_color',
                'default_language',
                'default_currency',
                'timezone',
                'contact_username',
            ]);
        });
    }
};
