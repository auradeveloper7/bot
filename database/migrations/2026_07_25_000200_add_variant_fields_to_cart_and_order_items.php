<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->foreignId('variant_id')
                ->nullable()
                ->after('product_id')
                ->constrained('product_variants')
                ->restrictOnDelete();
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique(['cart_id', 'product_id']);
        });

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('CREATE UNIQUE INDEX cart_items_simple_unique ON cart_items (cart_id, product_id) WHERE variant_id IS NULL');
            DB::statement('CREATE UNIQUE INDEX cart_items_variant_unique ON cart_items (cart_id, variant_id) WHERE variant_id IS NOT NULL');
        } else {
            // MySQL/MariaDB: UNIQUE allows multiple NULLs for variant_id; simple-line uniqueness is enforced in CartService.
            Schema::table('cart_items', function (Blueprint $table) {
                $table->unique(['cart_id', 'variant_id']);
            });
        }

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('variant_id')
                ->nullable()
                ->after('product_id')
                ->constrained('product_variants')
                ->nullOnDelete();
            $table->string('variant_sku')->nullable()->after('product_sku');
            $table->json('variant_options')->nullable()->after('variant_sku');
        });
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS cart_items_simple_unique');
            DB::statement('DROP INDEX IF EXISTS cart_items_variant_unique');
        } else {
            Schema::table('cart_items', function (Blueprint $table) {
                $table->dropUnique(['cart_id', 'variant_id']);
            });
        }

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_id');
            $table->unique(['cart_id', 'product_id']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_id');
            $table->dropColumn(['variant_sku', 'variant_options']);
        });
    }
};
