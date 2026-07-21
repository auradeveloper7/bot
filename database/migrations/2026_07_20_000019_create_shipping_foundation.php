<?php

use App\Enums\ProductType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->unique()->constrained('stores')->cascadeOnDelete();
            $table->string('method', 32);
            $table->unsignedBigInteger('fixed_amount_minor')->default(0);
            $table->string('currency', 8);
            $table->boolean('requires_customer_address')->default(true);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['store_id', 'is_active']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->boolean('requires_shipping')->default(true)->after('stock_quantity');
        });

        DB::table('products')
            ->where('product_type', ProductType::Digital->value)
            ->update(['requires_shipping' => false]);

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('shipping_amount_minor')->default(0)->after('subtotal_amount');
            $table->string('shipping_method', 32)->nullable()->after('shipping_amount_minor');
            $table->string('shipping_currency', 8)->nullable()->after('shipping_method');
            $table->string('shipping_description')->nullable()->after('shipping_currency');
            $table->boolean('shipping_required')->default(false)->after('shipping_description');
            $table->json('shipping_address')->nullable()->after('shipping_required');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->boolean('requires_shipping')->default(false)->after('product_type');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('requires_shipping');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'shipping_amount_minor',
                'shipping_method',
                'shipping_currency',
                'shipping_description',
                'shipping_required',
                'shipping_address',
            ]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('requires_shipping');
        });

        Schema::dropIfExists('shipping_profiles');
    }
};
