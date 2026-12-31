<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use BelongsToTenant;
    use HasFactory;

    public const QR_MODE_LOYALTY = 'loyalty';
    public const QR_MODE_FEEDBACK = 'feedback';
    public const QR_MODE_NONE = 'none';
    
    protected $guarded = ['id', 'tenant_id'];

    protected $hidden = [
        'midtrans_server_key',
        'telegram_bot_token',
        'wifi_password',
    ];

    protected $casts = [
        'tax_enabled' => 'boolean',
        'tax_rate' => 'decimal:2',
        'takeaway_fee' => 'decimal:2',
        'show_tax_receipt' => 'boolean',
        'receipt_qr_enabled' => 'boolean',
        'space_photos' => 'array',
        'featured_reviews' => 'array',
        'hpp_target_penjualan_bulanan' => 'integer',
        'hpp_biaya_tetap_items' => 'array',
    ];

    public function getReceiptQrMode(): string
    {
        $mode = (string) ($this->receipt_qr_mode ?? self::QR_MODE_LOYALTY);

        return in_array($mode, [self::QR_MODE_LOYALTY, self::QR_MODE_FEEDBACK, self::QR_MODE_NONE], true)
            ? $mode
            : self::QR_MODE_LOYALTY;
    }

    public static function getFeedbackUrl(): string
    {
        $baseUrl = rtrim((string) (config('app.customer_url') ?: config('app.url')), '/');

        return $baseUrl . '/feedback';
    }
}
