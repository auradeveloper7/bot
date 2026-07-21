<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feature_category_id')->constrained('feature_categories')->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('key')->unique();
            $table->text('description')->nullable();
            $table->string('status', 32)->default('free');
            $table->json('configuration');
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['status', 'is_visible', 'sort_order']);
        });

        Schema::create('store_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained('features')->restrictOnDelete();
            $table->foreignId('assigned_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_status', 32);
            $table->boolean('is_active')->default(true);
            $table->json('configuration_override')->nullable();
            $table->timestamp('activated_at');
            $table->timestamps();

            $table->unique(['store_id', 'feature_id']);
            $table->index(['store_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_features');
        Schema::dropIfExists('features');
        Schema::dropIfExists('feature_categories');
    }
};
