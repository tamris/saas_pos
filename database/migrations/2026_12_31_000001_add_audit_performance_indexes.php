<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_movements', function (Blueprint $table) {
            $table->index(['tenant_id', 'movement_date'], 'cash_movements_tenant_date_idx');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->index('owner_phone', 'tenants_owner_phone_idx');
        });
    }

    public function down(): void
    {
        Schema::table('cash_movements', function (Blueprint $table) {
            $table->dropIndex('cash_movements_tenant_date_idx');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropIndex('tenants_owner_phone_idx');
        });
    }
};
