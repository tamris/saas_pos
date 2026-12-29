<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'address')) {
                $table->text('address')->nullable();
            }
            if (! Schema::hasColumn('settings', 'phone')) {
                $table->string('phone', 50)->nullable();
            }
            if (! Schema::hasColumn('settings', 'wifi_name')) {
                $table->string('wifi_name')->nullable();
            }
            if (! Schema::hasColumn('settings', 'tax_name')) {
                $table->string('tax_name', 50)->default('PB1');
            }
            if (! Schema::hasColumn('settings', 'tax_mode')) {
                $table->string('tax_mode', 20)->default('exclude');
            }
            if (! Schema::hasColumn('settings', 'show_tax_receipt')) {
                $table->boolean('show_tax_receipt')->default(true);
            }
            if (! Schema::hasColumn('settings', 'show_logo_receipt')) {
                $table->boolean('show_logo_receipt')->default(true);
            }
            if (! Schema::hasColumn('settings', 'auto_print_receipt')) {
                $table->boolean('auto_print_receipt')->default(false);
            }
            if (! Schema::hasColumn('settings', 'auto_print_kitchen')) {
                $table->boolean('auto_print_kitchen')->default(false);
            }
            if (! Schema::hasColumn('settings', 'point_enabled')) {
                $table->boolean('point_enabled')->default(false);
            }
            if (! Schema::hasColumn('settings', 'point_spend_per_point')) {
                $table->unsignedInteger('point_spend_per_point')->default(10000);
            }
            if (! Schema::hasColumn('settings', 'point_exchange_rate')) {
                $table->unsignedInteger('point_exchange_rate')->default(1000);
            }
            if (! Schema::hasColumn('settings', 'point_min_redeem')) {
                $table->unsignedInteger('point_min_redeem')->default(5);
            }
            if (! Schema::hasColumn('settings', 'space_photos')) {
                $table->json('space_photos')->nullable();
            }
            if (! Schema::hasColumn('settings', 'featured_reviews')) {
                $table->json('featured_reviews')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $cols = array_filter([
                'address', 'phone', 'wifi_name', 'tax_name', 'tax_mode',
                'show_tax_receipt', 'show_logo_receipt', 'auto_print_receipt',
                'auto_print_kitchen', 'point_enabled', 'point_spend_per_point',
                'point_exchange_rate', 'point_min_redeem', 'space_photos', 'featured_reviews',
            ], fn (string $col) => Schema::hasColumn('settings', $col));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
