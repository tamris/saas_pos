<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'shop_name',
        'shop_logo',
        'shop_address',
        'shop_phone',
        'wifi_ssid',
        'wifi_password',
        'receipt_footer',
        'receipt_qr_mode',
        'tax_enabled',
        'tax_rate',
        'takeaway_fee',
        'hpp_overhead_percent',
        'is_online_order_active',
        'autoprint_enabled',
        'kitchen_printer_enabled',
        'midtrans_is_production',
        'midtrans_server_key',
        'midtrans_client_key',
        'telegram_bot_token',
        'telegram_chat_id',
        'telegram_owner_chat_id',
    ];

    protected function casts(): array
    {
        return [
            'tax_enabled' => 'boolean',
            'tax_rate' => 'decimal:2',
            'takeaway_fee' => 'decimal:2',
            'hpp_overhead_percent' => 'decimal:2',
            'is_online_order_active' => 'boolean',
            'autoprint_enabled' => 'boolean',
            'kitchen_printer_enabled' => 'boolean',
            'midtrans_is_production' => 'boolean',
            'midtrans_server_key' => 'encrypted',
            'midtrans_client_key' => 'encrypted',
            'telegram_bot_token' => 'encrypted',
        ];
    }
}
