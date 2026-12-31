<?php

namespace App\Http\Controllers\Api\Pos;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Pos\Concerns\PosApiHelpers;
use App\Models\Addon;
use App\Models\CashierShift;
use App\Models\Category;
use App\Models\Customer;
use App\Services\LoyaltyService;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\HppCalculationService;
use App\Services\ReceiptPrintService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class OpenBillController extends Controller
{
    use PosApiHelpers;

    /**

     * Get Open Bills list.

     */

    public function getOpenBills(Request $request)

    {

        $search = $request->input('search');

        $setting = LoyaltyService::getSetting();

        $query = Transaction::with(['details.product', 'user', 'customer'])

            ->where('status', 'pending')

            ->where(function ($q) {

                $q->whereNull('order_source')

                  ->orWhere('order_source', '!=', 'self_order');

            })

            ->orderBy('created_at', 'desc');

        if ($search) {

            $query->where(function ($q) use ($search) {

                $q->where('invoice_number', 'like', "%{$search}%")

                  ->orWhere('table_number', 'like', "%{$search}%")

                  ->orWhere('customer_name', 'like', "%{$search}%");

            });

        }

        $openBills = $query->get()->map(function ($bill) use ($setting) {

            return [

                'id' => $bill->id,

                'invoice_number' => $bill->invoice_number,

                'table_number' => $bill->table_number,

                'customer_id' => $bill->customer_id,

                'customer_name' => $bill->customer_name,

                'customer_phone' => $bill->customer_phone,

                'customer' => $this->formatCustomerForOpenBill($bill->customer, $setting),

                'total' => (float) $bill->total,

                'subtotal' => (float) $bill->subtotal,

                'discount' => (float) $bill->discount,

                'tax' => (float) $bill->tax,

                'takeaway_fee' => (float) ($bill->takeaway_fee ?? 0),

                'order_type' => $bill->order_type ?? 'dine_in',

                'items_count' => $bill->details->sum('quantity'),

                'created_at' => $bill->created_at->format('Y-m-d H:i:s'),

                'time' => $bill->created_at->format('H:i'),

                'date' => $bill->created_at->format('d M Y'),

                'time_ago' => $bill->created_at->diffForHumans(),

                'details' => $bill->details->map(function ($d) {

                    return [

                        'id' => $d->id,

                        'product_id' => $d->product_id,

                        'name' => $d->product?->name ?? 'Menu',

                        'quantity' => (int) $d->quantity,

                        'price' => (float) $d->price,

                        'subtotal' => (float) $d->subtotal,

                        'notes' => $d->notes,

                        'addons' => $d->addons ?? [],

                    ];

                }),

            ];

        });

        return response()->json([

            'success' => true,

            'data' => $openBills,

        ]);

    }

    /**

     * Save / Hold Current Order as Open Bill.

     */

    public function saveOpenBill(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'order_type' => 'required|in:dine_in,take_away',

            'table_number' => 'nullable|string|max:50',

            'customer_name' => 'nullable|string|max:100',

            'customer_id' => 'nullable|integer|exists:customers,id',

            'customer_phone' => 'nullable|string|max:30',

            'discount_percent' => 'nullable|numeric|min:0|max:100',

            'tax_percent' => 'nullable|numeric|min:0|max:100',

            'items' => 'required|array|min:1',

            'items.*.id' => 'required|integer|exists:products,id',

            'items.*.quantity' => 'required|integer|min:1',

            'items.*.price' => 'required|numeric|min:0',

            'items.*.notes' => 'nullable|string|max:255',

            'items.*.addons' => 'nullable|array',

            'items.*.addons.*.id' => 'required_with:items.*.addons|integer',

            'items.*.addons.*.name' => 'required_with:items.*.addons|string|max:100',

            'items.*.addons.*.price' => 'required_with:items.*.addons|numeric|min:0',

            'open_bill_id' => 'nullable|integer|exists:transactions,id',

        ]);

        if ($validator->fails()) {

            return response()->json([

                'success' => false,

                'message' => 'Data Open Bill tidak valid.',

                'errors' => $validator->errors(),

            ], 422);

        }

        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated or session expired.',
            ], 401);
        }

        $tableNumber = $request->input('table_number');

        $customerName = $request->input('customer_name');
        $customerId = $request->input('customer_id');
        $rawPhone = $request->input('customer_phone');
        $customerPhone = !empty($rawPhone) ? LoyaltyService::normalizePhone($rawPhone) : null;
        if ($customerId) {
            $customerModel = Customer::find($customerId);
            if ($customerModel) {
                $customerPhone = $customerModel->phone;
                $customerName = $customerName ?: $customerModel->name;
            }
        }

        if (empty($tableNumber) && empty($customerName)) {

            return response()->json([

                'success' => false,

                'message' => 'Silakan pilih Nomor Meja atau isi Nama Pelanggan untuk Simpan Bill.',

            ], 422);

        }

        $activeShift = CashierShift::where('user_id', $user->id)

            ->where('status', 'open')

            ->latest()

            ->first();

        DB::beginTransaction();

        try {

            $discountPercent = (float) $request->input('discount_percent', 0);

            $taxPercent = (float) $request->input('tax_percent', 0);

            $items = $request->input('items', []);

            $openBillId = $request->input('open_bill_id');

            // Pre-fetch products & addons authoritatively from DB to prevent client-side price tampering
            $productIds = array_values(array_unique(array_column($items, 'id')));
            $productsMap = Product::whereIn('id', $productIds)->get(['id', 'price', 'harga_beli'])->keyBy('id');

            $allAddonIds = [];
            foreach ($items as $item) {
                if (!empty($item['addons'])) {
                    foreach ($item['addons'] as $a) {
                        if (isset($a['id'])) {
                            $allAddonIds[] = (int) $a['id'];
                        }
                    }
                }
            }
            $addonsMap = !empty($allAddonIds)
                ? Addon::whereIn('id', array_unique($allAddonIds))->get(['id', 'name', 'price', 'harga_beli'])->keyBy('id')
                : collect();

            $taxConfig = \App\Services\TaxService::getConfig();
            $subtotal = 0;
            $sanitizedItems = [];

            foreach ($items as $item) {
                $product = $productsMap->get($item['id']);
                if (!$product) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Produk tidak ditemukan di database.',
                    ], 422);
                }

                $addonPriceSum = 0.0;
                $addonCostSum = 0.0;
                $sanitizedAddons = [];
                if (!empty($item['addons'])) {
                    foreach ($item['addons'] as $a) {
                        $dbAddon = $addonsMap->get((int) ($a['id'] ?? 0));
                        if ($dbAddon) {
                            $addonPriceSum += (float) $dbAddon->price;
                            $addonCostSum += (float) ($dbAddon->harga_beli ?? 0);
                            $sanitizedAddons[] = [
                                'id' => $dbAddon->id,
                                'name' => $dbAddon->name,
                                'price' => (float) $dbAddon->price,
                            ];
                        }
                    }
                }

                $unitPrice = \App\Services\TaxService::getDisplayPrice((float) $product->price, $taxConfig) + $addonPriceSum;
                $unitCost = (float) ($product->harga_beli ?? 0) + $addonCostSum;
                $itemQty = (int) $item['quantity'];
                $subtotal += ($unitPrice * $itemQty);

                $sanitizedItems[] = [
                    'product_id' => $product->id,
                    'quantity' => $itemQty,
                    'price' => $unitPrice,
                    'harga_beli' => $unitCost,
                    'subtotal' => $unitPrice * $itemQty,
                    'profit' => ($unitPrice - $unitCost) * $itemQty,
                    'notes' => $item['notes'] ?? null,
                    'addons' => !empty($sanitizedAddons) ? $sanitizedAddons : null,
                ];
            }

            $discountAmount = ($subtotal * $discountPercent) / 100;

            $taxCalc = \App\Services\TaxService::calculate(
                (float) $subtotal,
                (float) $discountAmount,
                0.0,
                $taxConfig
            );

            $taxAmount = (float) $taxCalc['tax_amount'];

            $orderType = $request->input('order_type', 'dine_in');
            $takeawayFee = ($orderType === 'take_away')
                ? max(0.0, (float) (Setting::first()?->takeaway_fee ?? 0))
                : 0.0;

            $total = (float) $taxCalc['total'] + $takeawayFee;

            $shiftId = $activeShift?->id;

            if ($openBillId) {

                $transaction = Transaction::find($openBillId);

                if (!$transaction || $transaction->status !== 'pending') {

                    DB::rollBack();

                    return response()->json([

                        'success' => false,

                        'message' => 'Bill tidak ditemukan atau sudah selesai.',

                    ], 404);

                }

                $transaction->update([

                    'subtotal' => $subtotal,

                    'discount' => $discountAmount,

                    'tax' => $taxAmount,

                    'takeaway_fee' => $takeawayFee,

                    'total' => $total,

                    'order_type' => $orderType,

                    'table_number' => $tableNumber,

                    'customer_id' => $customerId,

                    'customer_name' => $customerName,

                    'customer_phone' => $customerPhone,

                    'status' => 'pending',

                    'payment_status' => 'unpaid',

                ]);

                $transaction->details()->delete();

            } else {

                $transaction = Transaction::create([

                    'user_id' => $user->id,

                    'shift_id' => $shiftId,

                    'subtotal' => $subtotal,

                    'discount' => $discountAmount,

                    'tax' => $taxAmount,

                    'takeaway_fee' => $takeawayFee,

                    'total' => $total,

                    'paid' => 0,

                    'change' => 0,

                    'payment_method' => 'cash',

                    'order_type' => $orderType,

                    'table_number' => $tableNumber,

                    'customer_id' => $customerId,

                    'customer_name' => $customerName,

                    'customer_phone' => $customerPhone,

                    'status' => 'pending',

                    'payment_status' => 'unpaid',

                ]);

            }

            foreach ($sanitizedItems as $detail) {
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    ...$detail,
                ]);
            }

            DB::commit();

            $identifier = $transaction->table_number ? 'Meja ' . $transaction->table_number : ($transaction->customer_name ?: $transaction->invoice_number);

            return response()->json([

                'success' => true,

                'message' => "Pesanan {$identifier} berhasil disimpan (Open Bill).",

                'data' => [

                    'id' => $transaction->id,

                    'invoice_number' => $transaction->invoice_number,

                    'table_number' => $transaction->table_number,

                    'customer_id' => $transaction->customer_id,

                'customer_name' => $transaction->customer_name,

                'customer_phone' => $transaction->customer_phone,

                'customer' => $this->formatCustomerForOpenBill($transaction->customer, LoyaltyService::getSetting()),

                    'total' => (float) $transaction->total,

                ],

            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([

                'success' => false,

                'message' => config('app.debug')
                    ? 'Gagal menyimpan Open Bill: ' . $e->getMessage()
                    : 'Terjadi kesalahan sistem saat menyimpan Open Bill.',

            ], 500);

        }

    }

    /**

     * Get specific Open Bill detail for resuming into cart.

     */

    public function getOpenBillDetail($id)

    {

        $transaction = Transaction::with(['details.product', 'customer'])->find($id);

        if (!$transaction || $transaction->status !== 'pending') {

            return response()->json([

                'success' => false,

                'message' => 'Open Bill tidak ditemukan atau sudah selesai dibayar.',

            ], 404);

        }

        $items = $transaction->details->map(function ($d) {

            return [

                'id' => $d->id,

                'product_id' => $d->product_id,

                'name' => $d->product?->name ?? 'Menu',

                'price' => (float) $d->price,

                'harga_beli' => (float) $d->harga_beli,

                'quantity' => (int) $d->quantity,

                'subtotal' => (float) $d->subtotal,

                'notes' => $d->notes ?? '',

                'addons' => $d->addons ?? [],

            ];

        });

        return response()->json([

            'success' => true,

            'data' => [

                'id' => $transaction->id,

                'invoice_number' => $transaction->invoice_number,

                'order_type' => $transaction->order_type,

                'table_number' => $transaction->table_number,

                'customer_id' => $transaction->customer_id,

                'customer_name' => $transaction->customer_name,

                'customer_phone' => $transaction->customer_phone,

                'customer' => $this->formatCustomerForOpenBill($transaction->customer, LoyaltyService::getSetting()),

                'subtotal' => (float) $transaction->subtotal,

                'discount' => (float) $transaction->discount,

                'tax' => (float) $transaction->tax,

                'takeaway_fee' => (float) ($transaction->takeaway_fee ?? 0),

                'total' => (float) $transaction->total,

                'items' => $items,

            ],

        ]);

    }

    /**

     * Cancel / Void Open Bill.

     */

    public function cancelOpenBill(Request $request, $id)

    {

        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated or session expired.',
            ], 401);
        }

        $transaction = Transaction::find($id);

        if (!$transaction || $transaction->status !== 'pending') {

            return response()->json([

                'success' => false,

                'message' => 'Open Bill tidak ditemukan.',

            ], 404);

        }

        $transaction->update([
            'status' => 'cancelled',
            'payment_status' => 'failed',
            'cancelled_reason' => 'Dibatalkan Kasir via Mobile POS (Void Open Bill)',
            'cancelled_by' => $user->id,
            'cancelled_at' => now(),
        ]);

        $shiftIdForDefer = $transaction->shift_id;
        $txIdForDefer = $transaction->id;
        app()->terminating(function () use ($shiftIdForDefer, $txIdForDefer) {
            try {
                if ($shiftIdForDefer) {
                    CashierShift::find($shiftIdForDefer)?->recalculateTotals();
                }
                $freshTx = Transaction::with(['details.product', 'user', 'shift', 'cancelledBy'])->find($txIdForDefer);
                if ($freshTx) {
                    app(\App\Services\TelegramService::class)->sendVoidNotification($freshTx);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Cancel Open Bill deferred task failed: ' . $e->getMessage());
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Bill {$transaction->invoice_number} berhasil dibatalkan.",
        ]);

    }

    private function formatCustomerForOpenBill(?Customer $customer, Setting $setting): ?array
    {
        if (!$customer) {
            return null;
        }

        $points = (int) $customer->points_balance;
        $pointValue = LoyaltyService::calculatePointValue($points, $setting);
        $minRedeem = (int) ($setting->point_min_redeem ?? 5);

        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'points_balance' => $points,
            'points_rupiah_value' => $pointValue,
            'points_rupiah_formatted' => 'Rp ' . number_format($pointValue, 0, ',', '.'),
            'can_redeem' => $points >= $minRedeem,
            'min_redeem' => $minRedeem,
            'exchange_rate' => (int) ($setting->point_exchange_rate ?? 1000),
            'created_at' => $customer->created_at?->format('d/m/Y H:i'),
        ];
    }
}
