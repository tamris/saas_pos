<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'receipt_qr_enabled')) {
                $table->boolean('receipt_qr_enabled')->default(false)->after('receipt_qr_mode');
            }
            if (!Schema::hasColumn('settings', 'receipt_qr_url')) {
                $table->string('receipt_qr_url', 500)->nullable()->after('receipt_qr_enabled');
            }
            if (!Schema::hasColumn('settings', 'receipt_qr_label')) {
                $table->string('receipt_qr_label', 80)->nullable()->after('receipt_qr_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['receipt_qr_enabled', 'receipt_qr_url', 'receipt_qr_label']);
        });
    }
};
