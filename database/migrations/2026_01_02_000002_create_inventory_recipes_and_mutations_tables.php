<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->decimal('qty', 14, 3);
            $table->timestamps();

            $table->unique(['tenant_id', 'product_id', 'ingredient_id']);
        });

        Schema::create('ingredient_recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_ingredient_id')->constrained('ingredients')->cascadeOnDelete();
            $table->foreignId('child_ingredient_id')->constrained('ingredients')->cascadeOnDelete();
            $table->decimal('qty', 14, 3);
            $table->timestamps();

            $table->unique(['tenant_id', 'parent_ingredient_id', 'child_ingredient_id'], 'ing_recipes_tenant_parent_child_unique');
        });

        Schema::create('stock_mutations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20); // in, out, adjustment, sale, prep
            $table->decimal('qty', 14, 3);
            $table->decimal('stock_before', 14, 3);
            $table->decimal('stock_after', 14, 3);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'ingredient_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_mutations');
        Schema::dropIfExists('ingredient_recipes');
        Schema::dropIfExists('product_ingredients');
    }
};
