<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cashier_shifts') && Schema::hasColumn('cashier_shifts', 'opened_at')) {
            Schema::table('cashier_shifts', function (Blueprint $table) {
                $table->timestamp('opened_at')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Keep nullable to avoid breaking existing rows
    }
};
