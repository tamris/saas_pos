<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('addon_product')) {
            Schema::table('addon_product', function (Blueprint $table) {
                if (! Schema::hasColumn('addon_product', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                }
                if (! Schema::hasColumn('addon_product', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('addon_product')) {
            Schema::table('addon_product', function (Blueprint $table) {
                $cols = array_values(array_filter(
                    ['created_at', 'updated_at'],
                    fn ($col) => Schema::hasColumn('addon_product', $col)
                ));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
