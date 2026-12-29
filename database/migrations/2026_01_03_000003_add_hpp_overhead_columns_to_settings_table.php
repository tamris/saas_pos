<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'hpp_target_penjualan_bulanan')) {
                $table->unsignedInteger('hpp_target_penjualan_bulanan')->default(3000);
            }
            if (! Schema::hasColumn('settings', 'hpp_biaya_tetap_items')) {
                $table->json('hpp_biaya_tetap_items')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $cols = array_filter(
                ['hpp_target_penjualan_bulanan', 'hpp_biaya_tetap_items'],
                fn (string $col) => Schema::hasColumn('settings', $col)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
