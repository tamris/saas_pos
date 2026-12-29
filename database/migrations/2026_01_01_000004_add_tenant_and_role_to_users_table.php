<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('pin', 20)->nullable()->after('password');
            $table->string('role', 30)->default('owner')->after('pin'); // super_admin, owner, manager, cashier, kitchen
            $table->boolean('is_active')->default(true)->after('role');
            $table->softDeletes();

            $table->index(['tenant_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'role']);
            $table->dropSoftDeletes();
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn(['pin', 'role', 'is_active']);
        });
    }
};
