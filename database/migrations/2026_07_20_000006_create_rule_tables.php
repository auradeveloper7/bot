<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rule_groups', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('owner_module', 8);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('rule_definitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rule_group_id')->constrained('rule_groups')->cascadeOnDelete();
            $table->string('key')->unique();
            $table->string('value_type', 32);
            $table->json('default_value')->nullable();
            $table->json('allowed_values')->nullable();
            $table->decimal('min_value', 20, 6)->nullable();
            $table->decimal('max_value', 20, 6)->nullable();
            $table->string('unit', 32)->nullable();
            $table->string('owner_module', 8);
            $table->boolean('allows_shop_override')->default(false);
            $table->boolean('is_hard_constraint')->default(false);
            $table->boolean('is_limit')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('rule_bindings', function (Blueprint $table) {
            $table->id();
            $table->string('rule_key');
            $table->string('layer', 32);
            /** Platform layer uses subject_id = 0 (NULL breaks uniqueness on some drivers). */
            $table->unsignedBigInteger('subject_id')->default(0);
            $table->json('value')->nullable();
            $table->timestamps();

            $table->unique(['rule_key', 'layer', 'subject_id']);
            $table->foreign('rule_key')->references('key')->on('rule_definitions')->cascadeOnDelete();
            $table->index(['layer', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rule_bindings');
        Schema::dropIfExists('rule_definitions');
        Schema::dropIfExists('rule_groups');
    }
};
