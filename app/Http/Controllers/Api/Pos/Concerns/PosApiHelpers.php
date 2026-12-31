<?php

namespace App\Http\Controllers\Api\Pos\Concerns;

use App\Models\CashierShift;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\ReceiptPrintService;
use Illuminate\Support\Str;

trait PosApiHelpers
{
    /**

     * Helper: Format Shift Data response.

     */

    protected function formatShiftData(CashierShift $shift): array

    {

        return [

            'id' => $shift->id,

            'user_id' => $shift->user_id,

            'status' => $shift->status,

            'start_time' => $shift->start_time?->format('Y-m-d H:i:s'),

            'end_time' => $shift->end_time?->format('Y-m-d H:i:s'),

            'starting_cash' => (float) $shift->starting_cash,

            'cash_sales' => (float) $shift->cash_sales,

            'qris_sales' => (float) $shift->qris_sales,

            'transfer_sales' => (float) $shift->transfer_sales,

            'total_cash_in' => (float) ($shift->total_cash_in ?? 0),

            'total_cash_out' => (float) ($shift->total_cash_out ?? 0),

            'non_cash_sales' => (float) ($shift->qris_sales + $shift->transfer_sales),

            'total_sales' => (float) $shift->total_sales,

            'total_transactions' => (int) $shift->total_transactions,

            'expected_cash' => (float) $shift->expected_cash,

            'actual_cash' => !is_null($shift->actual_cash) ? (float) $shift->actual_cash : null,

            'difference' => !is_null($shift->difference) ? (float) $shift->difference : 0,

            'notes' => $shift->notes ?? '',

        ];

    }

    /**

     * Helper: Build Customer Receipt Payload for 58mm Printer (ESC/POS compatible).

     */

    protected function buildCustomerReceiptPayload(Transaction $transaction): array

    {

        $setting = Setting::first();

        $items = $transaction->details->map(function ($d) {

            return [

                'name' => $d->product?->name ?? 'Menu',

                'quantity' => (int) $d->quantity,

                'price' => (float) $d->price,

                'subtotal' => (float) $d->subtotal,

                'notes' => $d->notes ?? '',

                'addons' => $d->addons ?? [],

            ];

        })->toArray();

        // Native ESC/POS Binary Base64 for Bluetooth Thermal Printers
        $escposRaw = ReceiptPrintService::buildTransactionEscPos($transaction, $setting);
        $escposBase64 = base64_encode($escposRaw);

        $claimUrl = null;
        if (empty($transaction->customer_phone) && !empty($transaction->claim_token) && $transaction->points_earned > 0) {
            $claimUrl = \App\Services\LoyaltyService::getClaimUrl($transaction->claim_token);
        }

        $qrMode = $setting ? $setting->getReceiptQrMode() : Setting::QR_MODE_LOYALTY;
        $receiptQr = [
            'mode' => $qrMode,
            'url' => null,
            'title' => null,
            'subtitle' => null,
        ];
        if ($setting && $setting->receipt_qr_enabled && !empty($setting->receipt_qr_url)) {
            $label = trim((string) ($setting->receipt_qr_label ?? ''));
            $receiptQr['mode'] = 'custom';
            $receiptQr['url'] = $setting->receipt_qr_url;
            $receiptQr['title'] = $label !== '' ? strtoupper($label) : 'SCAN QR CODE';
            $receiptQr['subtitle'] = $label !== '' ? $label : 'Scan QR untuk informasi selengkapnya';
        } elseif ($qrMode === Setting::QR_MODE_FEEDBACK && $transaction->status !== 'pending') {
            $receiptQr['url'] = Setting::getFeedbackUrl();
            $receiptQr['title'] = 'BANTU KAMI JADI LEBIH BAIK!';
            $receiptQr['subtitle'] = 'Scan QR untuk kasih masukan';
        } elseif ($qrMode === Setting::QR_MODE_LOYALTY && !empty($claimUrl)) {
            $receiptQr['url'] = $claimUrl;
            $receiptQr['title'] = 'KLAIM POIN BELANJAAN INI!';
            $receiptQr['subtitle'] = 'Scan QR untuk kumpulkan poin';
        }

        $shopLogoUrl = null;
        if (($setting->show_logo_receipt ?? true) && !empty($setting->shop_logo)) {
            $shopLogoUrl = Str::startsWith($setting->shop_logo, 'http')
                ? $setting->shop_logo
                : asset('storage/' . $setting->shop_logo);
        }

        return [
            'header' => [
                'shop_name' => $setting->shop_name ?? 'TakKasirin',
                'address' => $setting->address ?? '',
                'phone' => $setting->phone ?? '',
                'logo_url' => $shopLogoUrl,
                'shop_logo_url' => $shopLogoUrl,
            ],
            'invoice_number' => $transaction->invoice_number,
            'date' => $transaction->created_at->format('d/m/Y H:i'),
            'cashier_name' => $transaction->user?->name ?? 'Kasir',
            'order_type' => strtoupper(str_replace('_', ' ', $transaction->order_type)),
            'table_number' => $transaction->table_number ? 'Meja ' . $transaction->table_number : null,
            'customer_name' => $transaction->customer_name ?? null,
            'customer_phone' => $transaction->customer_phone ?? null,
            'items' => $items,
            'summary' => [
                'subtotal' => (float) $transaction->subtotal,
                'takeaway_fee' => (float) ($transaction->takeaway_fee ?? 0),
                'discount' => (float) $transaction->discount,
                'tax' => (float) $transaction->tax,
                'points_discount' => (float) ($transaction->points_discount_amount ?? 0),
                'total' => (float) $transaction->total,
                'payment_method' => strtoupper($transaction->payment_method),
                'paid' => (float) $transaction->paid,
                'change' => (float) $transaction->change,
            ],
            'loyalty' => [
                'customer_id' => $transaction->customer_id,
                'customer_name' => $transaction->customer_name,
                'customer_phone' => $transaction->customer_phone,
                'points_earned' => (int) $transaction->points_earned,
                'points_redeemed' => (int) $transaction->points_redeemed,
                'points_balance' => (int) ($transaction->customer?->points_balance ?? 0),
                'points_discount_amount' => (float) $transaction->points_discount_amount,
                'claim_token' => $transaction->claim_token,
                'claim_url' => $claimUrl,
            ],
            'receipt_qr' => $receiptQr,
            'footer' => [
                'message' => $setting->receipt_footer ?? 'Terima Kasih Atas Kunjungannya!',
                'wifi_name' => $setting->wifi_name ?? '',
                'wifi_password' => $setting->wifi_password ?? '',
            'point_enabled' => (bool) ($setting->point_enabled ?? true),
            'point_spend_per_point' => (int) ($setting->point_spend_per_point ?? 10000),
            'point_exchange_rate' => (int) ($setting->point_exchange_rate ?? 1000),
            'point_min_redeem' => (int) ($setting->point_min_redeem ?? 5),
            ],
            'paper_width' => 58,
            'escpos_base64' => $escposBase64,
            'rawbt_base64' => $escposBase64,
        ];
    }

    /**

     * Helper: Build Shift Report Receipt Payload for 58mm Printer.

     */

    protected function buildShiftReportReceipt(CashierShift $shift): array

    {

        $setting = Setting::first();

        return [

            'type' => 'SHIFT_REPORT',

            'header' => [

                'shop_name' => $setting->shop_name ?? 'POS Cafe',

                'title' => 'REKAP TUTUP SHIFT KASIR',

            ],

            'cashier_name' => $shift->user?->name ?? 'Kasir',

            'start_time' => $shift->start_time?->format('d/m/Y H:i'),

            'end_time' => $shift->end_time?->format('d/m/Y H:i'),

            'summary' => [

                'starting_cash' => (float) $shift->starting_cash,

                'cash_sales' => (float) $shift->cash_sales,

                'qris_sales' => (float) $shift->qris_sales,

                'transfer_sales' => (float) $shift->transfer_sales,

                'non_cash_sales' => (float) ($shift->qris_sales + $shift->transfer_sales),

                'total_sales' => (float) $shift->total_sales,

                'total_transactions' => (int) $shift->total_transactions,

                'total_cash_in' => (float) ($shift->total_cash_in ?? 0),

                'total_cash_out' => (float) ($shift->total_cash_out ?? 0),

                'expected_cash' => (float) $shift->expected_cash,

                'actual_cash' => (float) $shift->actual_cash,

                'difference' => (float) $shift->difference,

            ],

            'notes' => $shift->notes ?? '',

            'paper_width' => 58,

        ];

    }

    /**

     * Helper: Format Online Order resource payload.

     */

    protected function formatOnlineOrder(Transaction $tx, bool $isDetail = false): array

    {

        $statusLabels = [

            'pending' => 'Menunggu Diproses',

            'processing' => 'Sedang Disiapkan',

            'ready' => 'Siap Diambil/Diantar',

            'completed' => 'Selesai',

            'cancelled' => 'Dibatalkan',

        ];

        $items = $tx->details->map(function ($d) {

            $product = $d->product;

            $imageUrl = null;

            if ($product && $product->image) {

                $imageUrl = Str::startsWith($product->image, 'http')

                    ? $product->image

                    : asset('storage/' . $product->image);

            }

            return [

                'id' => $d->id,

                'product_id' => $d->product_id,

                'product_name' => $product?->name ?? 'Menu',

                'product_image' => $imageUrl,

                'quantity' => (int) $d->quantity,

                'price' => (float) $d->price,

                'subtotal' => (float) $d->subtotal,

                'notes' => $d->notes ?? '',

                'addons' => $d->addons ?? [],

            ];

        });

        $totalQty = $tx->details->sum('quantity');

        $data = [

            'id' => $tx->id,

            'invoice_number' => $tx->invoice_number,

            'short_order_number' => $tx->short_order_number,

            'order_token' => $tx->order_token,

            'order_source' => $tx->order_source ?? 'self_order',

            'order_type' => $tx->order_type ?? 'dine_in',

            'table_number' => $tx->table_number ?? null,

            'customer_name' => $tx->customer_name ?? 'Pelanggan',

            'customer_phone' => $tx->customer_phone ?? '',

            'status' => $tx->status,

            'status_label' => $statusLabels[$tx->status] ?? $tx->status,

            'payment_status' => $tx->payment_status ?? 'paid',

            'payment_method' => $tx->payment_method ?? 'midtrans',

            'subtotal' => (float) $tx->subtotal,

            'discount' => (float) $tx->discount,

            'tax' => (float) $tx->tax,

            'takeaway_fee' => (float) ($tx->takeaway_fee ?? 0),

            'total' => (float) $tx->total,

            'paid' => (float) $tx->paid,

            'change' => (float) $tx->change,

            'total_qty' => (int) $totalQty,

            'items_count' => $tx->details->count(),

            'items' => $items,

            'cashier_name' => $tx->user?->name ?? null,

            'shift_id' => $tx->shift_id ?? null,

            'cancelled_reason' => $tx->cancelled_reason ?? null,

            'cancelled_at' => $tx->cancelled_at?->format('Y-m-d H:i:s'),

            'created_at' => $tx->created_at->format('Y-m-d H:i:s'),

            'created_at_human' => $tx->created_at->format('d M Y, H:i'),

            'time_ago' => $tx->created_at->diffForHumans(),

        ];

        return $data;

    }
}
