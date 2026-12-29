<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. settings
        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'shop_slogan')) $table->string('shop_slogan')->nullable();
            if (!Schema::hasColumn('settings', 'wifi_name')) $table->string('wifi_name')->nullable();
            if (!Schema::hasColumn('settings', 'footer_note')) $table->text('footer_note')->nullable();
            if (!Schema::hasColumn('settings', 'tax_name')) $table->string('tax_name', 50)->default('PB1');
            if (!Schema::hasColumn('settings', 'tax_mode')) $table->string('tax_mode', 20)->default('exclusive');
            if (!Schema::hasColumn('settings', 'takeaway_fee_enabled')) $table->boolean('takeaway_fee_enabled')->default(false);
            if (!Schema::hasColumn('settings', 'takeaway_fee_amount')) $table->decimal('takeaway_fee_amount', 12, 2)->default(0);
            if (!Schema::hasColumn('settings', 'hpp_overhead_mode')) $table->string('hpp_overhead_mode', 20)->default('percent');
            if (!Schema::hasColumn('settings', 'hpp_overhead_fixed')) $table->decimal('hpp_overhead_fixed', 12, 2)->default(0);
            if (!Schema::hasColumn('settings', 'auto_print_receipt')) $table->boolean('auto_print_receipt')->default(false);
            if (!Schema::hasColumn('settings', 'auto_print_kitchen')) $table->boolean('auto_print_kitchen')->default(false);
            if (!Schema::hasColumn('settings', 'kitchen_print_enabled')) $table->boolean('kitchen_print_enabled')->default(false);
            if (!Schema::hasColumn('settings', 'telegram_enabled')) $table->boolean('telegram_enabled')->default(false);
            if (!Schema::hasColumn('settings', 'telegram_owner_enabled')) $table->boolean('telegram_owner_enabled')->default(false);
            if (!Schema::hasColumn('settings', 'telegram_owner_bot_token')) $table->text('telegram_owner_bot_token')->nullable();
            if (!Schema::hasColumn('settings', 'space_photos')) $table->json('space_photos')->nullable();
            if (!Schema::hasColumn('settings', 'featured_reviews')) $table->json('featured_reviews')->nullable();
            if (!Schema::hasColumn('settings', 'loyalty_enabled')) $table->boolean('loyalty_enabled')->default(false);
            if (!Schema::hasColumn('settings', 'loyalty_points_per_amount')) $table->decimal('loyalty_points_per_amount', 12, 2)->default(10000);
            if (!Schema::hasColumn('settings', 'loyalty_point_value')) $table->decimal('loyalty_point_value', 12, 2)->default(1000);
        });

        // 2. categories
        Schema::table('categories', function (Blueprint $table) {
            if (!Schema::hasColumn('categories', 'description')) $table->text('description')->nullable();
        });

        // 3. products
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'sku')) $table->string('sku', 64)->nullable();
            if (!Schema::hasColumn('products', 'description')) $table->text('description')->nullable();
        });

        // 4. addons
        Schema::table('addons', function (Blueprint $table) {
            if (!Schema::hasColumn('addons', 'harga_beli')) $table->decimal('harga_beli', 12, 2)->default(0);
            if (!Schema::hasColumn('addons', 'ingredient_amount')) $table->decimal('ingredient_amount', 12, 3)->nullable();
            if (!Schema::hasColumn('addons', 'ingredient_unit')) $table->string('ingredient_unit', 30)->nullable();
        });

        // 5. ingredients
        Schema::table('ingredients', function (Blueprint $table) {
            if (!Schema::hasColumn('ingredients', 'category')) $table->string('category', 100)->nullable();
            if (!Schema::hasColumn('ingredients', 'buy_price')) $table->decimal('buy_price', 14, 2)->default(0);
            if (!Schema::hasColumn('ingredients', 'buy_amount')) $table->decimal('buy_amount', 14, 3)->default(1);
            if (!Schema::hasColumn('ingredients', 'buy_unit')) $table->string('buy_unit', 30)->nullable();
            if (!Schema::hasColumn('ingredients', 'is_active')) $table->boolean('is_active')->default(true);
            if (!Schema::hasColumn('ingredients', 'yield_amount')) $table->decimal('yield_amount', 14, 3)->nullable();
        });

        // 6. product_ingredients
        Schema::table('product_ingredients', function (Blueprint $table) {
            if (!Schema::hasColumn('product_ingredients', 'name')) $table->string('name')->nullable();
            if (!Schema::hasColumn('product_ingredients', 'amount')) $table->decimal('amount', 14, 3)->default(0);
            if (!Schema::hasColumn('product_ingredients', 'unit')) $table->string('unit', 30)->nullable();
            if (!Schema::hasColumn('product_ingredients', 'buy_price')) $table->decimal('buy_price', 14, 2)->default(0);
            if (!Schema::hasColumn('product_ingredients', 'buy_amount')) $table->decimal('buy_amount', 14, 3)->default(1);
            if (!Schema::hasColumn('product_ingredients', 'buy_unit')) $table->string('buy_unit', 30)->nullable();
            if (!Schema::hasColumn('product_ingredients', 'subtotal')) $table->decimal('subtotal', 14, 2)->default(0);
        });

        // 7. ingredient_recipes
        Schema::table('ingredient_recipes', function (Blueprint $table) {
            if (!Schema::hasColumn('ingredient_recipes', 'amount')) $table->decimal('amount', 14, 3)->default(0);
            if (!Schema::hasColumn('ingredient_recipes', 'unit')) $table->string('unit', 30)->nullable();
            if (!Schema::hasColumn('ingredient_recipes', 'cost_subtotal')) $table->decimal('cost_subtotal', 14, 2)->default(0);
        });

        // 8. stock_mutations
        Schema::table('stock_mutations', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_mutations', 'amount')) $table->decimal('amount', 14, 3)->default(0);
            if (!Schema::hasColumn('stock_mutations', 'cost')) $table->decimal('cost', 14, 2)->default(0);
            if (!Schema::hasColumn('stock_mutations', 'reference')) $table->string('reference')->nullable();
        });

        // 9. cashier_shifts
        Schema::table('cashier_shifts', function (Blueprint $table) {
            if (!Schema::hasColumn('cashier_shifts', 'start_time')) $table->timestamp('start_time')->nullable();
            if (!Schema::hasColumn('cashier_shifts', 'end_time')) $table->timestamp('end_time')->nullable();
            if (!Schema::hasColumn('cashier_shifts', 'starting_cash')) $table->decimal('starting_cash', 14, 2)->default(0);
            if (!Schema::hasColumn('cashier_shifts', 'cash_sales')) $table->decimal('cash_sales', 14, 2)->default(0);
            if (!Schema::hasColumn('cashier_shifts', 'qris_sales')) $table->decimal('qris_sales', 14, 2)->default(0);
            if (!Schema::hasColumn('cashier_shifts', 'transfer_sales')) $table->decimal('transfer_sales', 14, 2)->default(0);
            if (!Schema::hasColumn('cashier_shifts', 'total_cash_in')) $table->decimal('total_cash_in', 14, 2)->default(0);
            if (!Schema::hasColumn('cashier_shifts', 'total_cash_out')) $table->decimal('total_cash_out', 14, 2)->default(0);
            if (!Schema::hasColumn('cashier_shifts', 'total_sales')) $table->decimal('total_sales', 14, 2)->default(0);
            if (!Schema::hasColumn('cashier_shifts', 'total_transactions')) $table->unsignedInteger('total_transactions')->default(0);
        });

        // 10. expense_categories
        Schema::table('expense_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('expense_categories', 'slug')) $table->string('slug')->nullable();
            if (!Schema::hasColumn('expense_categories', 'description')) $table->text('description')->nullable();
            if (!Schema::hasColumn('expense_categories', 'type')) $table->string('type', 20)->default('out');
            if (!Schema::hasColumn('expense_categories', 'is_default')) $table->boolean('is_default')->default(false);
            if (!Schema::hasColumn('expense_categories', 'is_active')) $table->boolean('is_active')->default(true);
            if (!Schema::hasColumn('expense_categories', 'created_by')) $table->foreignId('created_by')->nullable();
        });

        // 11. cash_movements
        Schema::table('cash_movements', function (Blueprint $table) {
            if (!Schema::hasColumn('cash_movements', 'movement_number')) $table->string('movement_number', 64)->nullable();
            if (!Schema::hasColumn('cash_movements', 'shift_id')) $table->foreignId('shift_id')->nullable();
            if (!Schema::hasColumn('cash_movements', 'category_id')) $table->foreignId('category_id')->nullable();
            if (!Schema::hasColumn('cash_movements', 'category_name')) $table->string('category_name')->nullable();
            if (!Schema::hasColumn('cash_movements', 'source')) $table->string('source', 30)->default('cash_drawer');
            if (!Schema::hasColumn('cash_movements', 'notes')) $table->text('notes')->nullable();
            if (!Schema::hasColumn('cash_movements', 'receipt_image')) $table->string('receipt_image')->nullable();
            if (!Schema::hasColumn('cash_movements', 'movement_date')) $table->date('movement_date')->nullable();
        });

        // 12. transactions
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'shift_id')) $table->foreignId('shift_id')->nullable();
            if (!Schema::hasColumn('transactions', 'discount')) $table->decimal('discount', 14, 2)->default(0);
            if (!Schema::hasColumn('transactions', 'tax')) $table->decimal('tax', 14, 2)->default(0);
            if (!Schema::hasColumn('transactions', 'tax_name')) $table->string('tax_name', 50)->nullable();
            if (!Schema::hasColumn('transactions', 'tax_rate')) $table->decimal('tax_rate', 5, 2)->default(0);
            if (!Schema::hasColumn('transactions', 'tax_mode')) $table->string('tax_mode', 20)->nullable();
            if (!Schema::hasColumn('transactions', 'total')) $table->decimal('total', 14, 2)->default(0);
            if (!Schema::hasColumn('transactions', 'paid')) $table->decimal('paid', 14, 2)->default(0);
            if (!Schema::hasColumn('transactions', 'change')) $table->decimal('change', 14, 2)->default(0);
            if (!Schema::hasColumn('transactions', 'customer_name')) $table->string('customer_name')->nullable();
            if (!Schema::hasColumn('transactions', 'customer_phone')) $table->string('customer_phone', 30)->nullable();
            if (!Schema::hasColumn('transactions', 'order_token')) $table->string('order_token', 64)->nullable();
            if (!Schema::hasColumn('transactions', 'qris_string')) $table->text('qris_string')->nullable();
            if (!Schema::hasColumn('transactions', 'points_earned')) $table->unsignedInteger('points_earned')->default(0);
            if (!Schema::hasColumn('transactions', 'points_redeemed')) $table->unsignedInteger('points_redeemed')->default(0);
            if (!Schema::hasColumn('transactions', 'points_discount_amount')) $table->decimal('points_discount_amount', 14, 2)->default(0);
            if (!Schema::hasColumn('transactions', 'claim_token')) $table->string('claim_token', 64)->nullable();
            if (!Schema::hasColumn('transactions', 'points_claimed_at')) $table->timestamp('points_claimed_at')->nullable();
            if (!Schema::hasColumn('transactions', 'cancelled_by')) $table->foreignId('cancelled_by')->nullable();
        });

        // 13. transaction_details
        Schema::table('transaction_details', function (Blueprint $table) {
            if (!Schema::hasColumn('transaction_details', 'quantity')) $table->unsignedInteger('quantity')->default(1);
            if (!Schema::hasColumn('transaction_details', 'price')) $table->decimal('price', 12, 2)->default(0);
            if (!Schema::hasColumn('transaction_details', 'subtotal')) $table->decimal('subtotal', 14, 2)->default(0);
            if (!Schema::hasColumn('transaction_details', 'harga_beli')) $table->decimal('harga_beli', 12, 2)->default(0);
            if (!Schema::hasColumn('transaction_details', 'addons')) $table->json('addons')->nullable();
        });

        // 14. customers & customer_point_histories
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'notes')) $table->text('notes')->nullable();
            if (!Schema::hasColumn('customers', 'points')) $table->unsignedInteger('points')->default(0);
        });

        Schema::table('customer_point_histories', function (Blueprint $table) {
            if (!Schema::hasColumn('customer_point_histories', 'user_id')) $table->foreignId('user_id')->nullable();
            if (!Schema::hasColumn('customer_point_histories', 'ip_address')) $table->string('ip_address', 45)->nullable();
        });
    }

    public function down(): void
    {
        // Additive alignment migration
    }
};
