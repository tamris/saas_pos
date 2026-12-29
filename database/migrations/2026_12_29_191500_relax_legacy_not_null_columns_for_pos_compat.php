<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cash_movements') && Schema::hasColumn('cash_movements', 'cashier_shift_id')) {
            Schema::table('cash_movements', function (Blueprint $table) {
                $table->unsignedBigInteger('cashier_shift_id')->nullable()->change();
            });
        }

        if (Schema::hasTable('ingredient_recipes') && Schema::hasColumn('ingredient_recipes', 'qty')) {
            Schema::table('ingredient_recipes', function (Blueprint $table) {
                $table->decimal('qty', 14, 3)->nullable()->default(0)->change();
            });
        }

        if (Schema::hasTable('product_ingredients') && Schema::hasColumn('product_ingredients', 'qty')) {
            Schema::table('product_ingredients', function (Blueprint $table) {
                $table->decimal('qty', 14, 3)->nullable()->default(0)->change();
            });
        }

        if (Schema::hasTable('stock_mutations') && Schema::hasColumn('stock_mutations', 'qty')) {
            Schema::table('stock_mutations', function (Blueprint $table) {
                $table->decimal('qty', 14, 3)->nullable()->default(0)->change();
            });
        }

        if (Schema::hasTable('transaction_details')) {
            Schema::table('transaction_details', function (Blueprint $table) {
                if (Schema::hasColumn('transaction_details', 'product_name')) {
                    $table->string('product_name')->nullable()->change();
                }
                if (Schema::hasColumn('transaction_details', 'qty')) {
                    $table->unsignedInteger('qty')->nullable()->default(0)->change();
                }
                if (Schema::hasColumn('transaction_details', 'unit_price')) {
                    $table->decimal('unit_price', 12, 2)->nullable()->default(0)->change();
                }
            });
        }

        if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'shop_name')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->string('shop_name')->default('Tak Kasirin')->change();
            });
        }
    }

    public function down(): void
    {
        // Keep relaxed defaults/nullability to avoid breaking existing records
    }
};
