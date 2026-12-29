<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('shop_name');
            $table->string('shop_logo')->nullable();
            $table->text('shop_address')->nullable();
            $table->string('shop_phone', 30)->nullable();
            $table->string('wifi_ssid')->nullable();
            $table->string('wifi_password')->nullable();
            $table->text('receipt_footer')->nullable();
            $table->string('receipt_qr_mode', 30)->default('none');
            $table->boolean('tax_enabled')->default(false);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('takeaway_fee', 12, 2)->default(0);
            $table->decimal('hpp_overhead_percent', 5, 2)->default(0);
            $table->boolean('is_online_order_active')->default(false);
            $table->boolean('autoprint_enabled')->default(false);
            $table->boolean('kitchen_printer_enabled')->default(false);
            $table->boolean('midtrans_is_production')->default(false);
            $table->text('midtrans_server_key')->nullable();
            $table->text('midtrans_client_key')->nullable();
            $table->text('telegram_bot_token')->nullable();
            $table->string('telegram_chat_id')->nullable();
            $table->string('telegram_owner_chat_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
