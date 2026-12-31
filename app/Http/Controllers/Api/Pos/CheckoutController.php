<?php

namespace App\Http\Controllers\Api\Pos;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Pos\Concerns\PosApiHelpers;
use App\Models\Addon;
use App\Models\CashierShift;
use App\Models\Category;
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

class CheckoutController extends Controller
{
    use PosApiHelpers;

    /**

     * Checkout Sale Transaction (Dine In / Take Away / Delivery).

     */

    public function checkout(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'order_type' => 'required|in:dine_in,take_away,delivery',
            'table_number' => 'nullable|string|max:50',
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:30',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'redeem_points' => 'nullable|integer|min:0',
            'payment_method' => 'required|in:cash,qris,transfer,debit',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'paid' => 'required|numeric|min:0',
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
            'offline_id' => 'nullable|string|max:64',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data transaksi tidak valid.',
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

        // Cashier shift check (optional for admin, required for cashier)
        $activeShift = CashierShift::where('user_id', $user->id)
            ->where('status', 'open')
            ->latest()
            ->first();

        if (in_array($user->role, ['kasir', 'cashier']) && !$activeShift) {
            return response()->json([
                'success' => false,
                'message' => 'Shift kasir belum dibuka. Silakan buka shift terlebih dahulu.',
                'require_shift' => true,
            ], 403);
        }

        DB::beginTransaction();
        try {
            $orderType = $request->input('order_type', 'dine_in');
            $tableNumber = $orderType === 'dine_in' ? $request->input('table_number') : null;
            $customerName = $request->input('customer_name');
            $rawPhone = $request->input('customer_phone');
            $customerPhone = !empty($rawPhone) ? \App\Services\LoyaltyService::normalizePhone($rawPhone) : null;
            if (!empty($rawPhone) && empty($customerPhone)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Format nomor WhatsApp pelanggan tidak valid (minimal 8 digit angka).',
                ], 422);
            }
            $customerId = $request->input('customer_id');
            $redeemPoints = (int) $request->input('redeem_points', 0);
            $paymentMethod = $request->input('payment_method', 'cash');
            $discountPercent = (float) $request->input('discount_percent', 0);
            $taxPercent = (float) $request->input('tax_percent', 0);
            $paid = (float) $request->input('paid');
            $items = $request->input('items', []);
            $openBillId = $request->input('open_bill_id');

            // Pre-fetch products & addons authoritatively from DB to prevent client-side price tampering
            $productIds = array_values(array_unique(array_column($items, 'id')));
            $productsMap = Product::whereIn('id', $productIds)->get(['id', 'name', 'price', 'harga_beli'])->keyBy('id');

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

            // Calculate authoritative Subtotal & sanitize item prices from DB
            $subtotal = 0;
            $taxConfig = \App\Services\TaxService::getConfig();
            foreach ($items as $idx => $item) {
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

                $baseUnitPrice = (float) $product->price + $addonPriceSum;
                $includeUnitPrice = (float) \App\Services\TaxService::applyDisplayPrice((float) $product->price, $taxConfig) + $addonPriceSum;
                $clientUnitPrice = (float) $item['price'];

                $authoritativeUnitPrice = (($taxConfig['mode'] ?? 'exclude') === 'include' && abs($clientUnitPrice - $includeUnitPrice) < 1.0)
                    ? $includeUnitPrice
                    : $baseUnitPrice;

                $qty = max(1, (int) $item['quantity']);
                $items[$idx]['price'] = $authoritativeUnitPrice;
                $items[$idx]['quantity'] = $qty;
                $items[$idx]['_unit_cost'] = (float) ($product->harga_beli ?? 0) + $addonCostSum;
                $items[$idx]['addons'] = $sanitizedAddons;

                $subtotal += ($authoritativeUnitPrice * $qty);
            }

            // 1. Loyalty & Membership Processing
            $setting = Setting::first();
            $pointEnabled = (bool) ($setting->point_enabled ?? true);
            $exchangeRate = (int) ($setting->point_exchange_rate ?? 1000);
            $minRedeem = (int) ($setting->point_min_redeem ?? 5);

            $customerModel = null;
            if ($customerId) {
                $customerModel = \App\Models\Customer::find($customerId);
                if ($customerModel) {
                    $customerPhone = $customerModel->phone;
                    $customerName = $customerName ?: $customerModel->name;
                }
            } elseif (!empty($customerPhone)) {
                $customerModel = \App\Services\LoyaltyService::findOrCreateCustomer($customerPhone, $customerName);
                $customerId = $customerModel->id;
                $customerName = $customerModel->name;
            }

            // Potongan Tukar Poin
            $discountAmount = ($subtotal * $discountPercent) / 100;
            $netAfterPromo = max(0, (float) $subtotal - $discountAmount);
            $maxRedeemablePoints = (int) floor($netAfterPromo / max(1, $exchangeRate));

            $pointsRedeemed = 0;
            $pointsDiscountAmount = 0;
            if ($pointEnabled && $customerModel && $redeemPoints > 0) {
                if ($redeemPoints < $minRedeem) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Minimal penukaran poin adalah {$minRedeem} poin.",
                    ], 422);
                }

                if ($customerModel->points_balance < $redeemPoints) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Saldo poin member tidak mencukupi (Saldo: {$customerModel->points_balance} poin).",
                    ], 422);
                }

                if ($redeemPoints > $maxRedeemablePoints) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Maksimal penukaran poin untuk tagihan ini adalah {$maxRedeemablePoints} poin.",
                    ], 422);
                }

                $pointsRedeemed = $redeemPoints;
                $pointsDiscountAmount = (float) ($pointsRedeemed * $exchangeRate);
            }

            $taxCalc = \App\Services\TaxService::calculate(
                (float) $subtotal,
                (float) $discountAmount,
                (float) $pointsDiscountAmount,
                $taxConfig
            );
            $taxAmount = (float) $taxCalc['tax_amount'];
            $takeawayFee = strtolower((string) $orderType) === 'take_away'
                ? max(0.0, (float) ($setting->takeaway_fee ?? 0))
                : 0.0;
            $total = (float) $taxCalc['total'] + $takeawayFee;

            if ($paid < $total && $paymentMethod === 'cash') {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Jumlah uang yang dibayarkan kurang dari total tagihan (Rp ' . number_format($total, 0, ',', '.') . ').',
                ], 422);
            }

            $change = $paymentMethod === 'cash' ? max(0, $paid - $total) : 0;
            $shiftId = $activeShift?->id;

            // Hitung poin perolehan & generate claim token jika pembeli non-member
            $pointsEarned = 0;
            $claimToken = null;
            if ($pointEnabled) {
                // Poin dihitung dari nilai uang riil yang dibayar pelanggan (setelah diskon promo & potongan poin)
                $netPayable = max(0, (float) $subtotal - $discountAmount - $pointsDiscountAmount);
                $pointsEarned = 0;
                if ($netPayable > 0) {
                    $pointsEarned = \App\Services\LoyaltyService::calculateEarnedPoints($netPayable, $setting);
                }
                if (empty($customerPhone) && $pointsEarned > 0) {
                    $claimToken = \App\Services\LoyaltyService::generateClaimToken();
                }
            }

            $isFromOpenBill = !empty($openBillId);
            if ($openBillId) {
                // Update existing Open Bill to Completed
                $transaction = Transaction::find($openBillId);
                if (!$transaction || $transaction->status !== 'pending') {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Bill pesanan tidak ditemukan atau sudah selesai dibayar.',
                    ], 404);
                }

                $transaction->update([
                    'user_id' => $user->id,
                    'shift_id' => $shiftId,
                    'subtotal' => $subtotal,
                    'discount' => $discountAmount,
                    'tax' => $taxAmount,
                    'takeaway_fee' => $takeawayFee,
                    'total' => $total,
                    'paid' => $paid,
                    'change' => $change,
                    'payment_method' => $paymentMethod,
                    'order_type' => $orderType,
                    'table_number' => $tableNumber,
                    'customer_id' => $customerId,
                    'customer_name' => $customerName,
                    'customer_phone' => $customerPhone,
                    'points_earned' => $pointsEarned,
                    'points_redeemed' => $pointsRedeemed,
                    'points_discount_amount' => $pointsDiscountAmount,
                    'claim_token' => $claimToken,
                    'status' => 'completed',
                    'payment_status' => 'paid',
                    'created_at' => now(),
                ]);
                $transaction->created_at = now();
                $transaction->save();

                $transaction->details()->delete();
            } else {
                // Create brand new transaction
                $transaction = Transaction::create([
                    'user_id' => $user->id,
                    'shift_id' => $shiftId,
                    'subtotal' => $subtotal,
                    'discount' => $discountAmount,
                    'tax' => $taxAmount,
                    'takeaway_fee' => $takeawayFee,
                    'total' => $total,
                    'paid' => $paid,
                    'change' => $change,
                    'payment_method' => $paymentMethod,
                    'order_type' => $orderType,
                    'table_number' => $tableNumber,
                    'customer_id' => $customerId,
                    'customer_name' => $customerName,
                    'customer_phone' => $customerPhone,
                    'points_earned' => $pointsEarned,
                    'points_redeemed' => $pointsRedeemed,
                    'points_discount_amount' => $pointsDiscountAmount,
                    'claim_token' => $claimToken,
                    'status' => 'completed',
                    'payment_status' => 'paid',
                ]);
            }

            // Insert details & compute profit using authoritative DB prices & costs
            foreach ($items as $item) {
                $itemPrice = (float) $item['price'];
                $itemQty = (int) $item['quantity'];
                $itemSubtotal = $itemPrice * $itemQty;
                $unitCost = (float) ($item['_unit_cost'] ?? 0);
                $itemProfit = ($itemPrice - $unitCost) * $itemQty;

                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['id'],
                    'quantity' => $itemQty,
                    'price' => $itemPrice,
                    'harga_beli' => $unitCost,
                    'subtotal' => $itemSubtotal,
                    'profit' => $itemProfit,
                    'notes' => $item['notes'] ?? null,
                    'addons' => !empty($item['addons']) ? $item['addons'] : null,
                ]);
            }

            // 2. Eksekusi mutasi poin customer member
            if ($customerModel) {
                if ($pointsRedeemed > 0) {
                    \App\Services\LoyaltyService::redeemPoints(
                        $customerModel,
                        $pointsRedeemed,
                        $transaction,
                        "Tukar {$pointsRedeemed} poin di POS Kasir (#{$transaction->invoice_number})"
                    );
                }

                if ($pointsEarned > 0) {
                    \App\Services\LoyaltyService::addPoints(
                        $customerModel,
                        $pointsEarned,
                        $transaction,
                        "Poin transaksi kasir #{$transaction->invoice_number}"
                    );
                }
            }

            DB::commit();

            $freshTransaction = Transaction::with(['details.product', 'user', 'shift'])->find($transaction->id);

            // Defer non-blocking post-checkout tasks so HTTP response returns instantly to cashier
            $shiftIdForDefer = $activeShift?->id;
            $txIdForDefer = $freshTransaction->id;
            app()->terminating(function () use ($shiftIdForDefer, $txIdForDefer, $isFromOpenBill) {
                try {
                    if ($shiftIdForDefer) {
                        CashierShift::find($shiftIdForDefer)?->recalculateTotals();
                    }
                    $tx = Transaction::with(['details.product', 'user', 'shift'])->find($txIdForDefer);
                    if ($tx) {
                        app(\App\Services\IngredientService::class)->deductStockForTransaction($tx);
                        app(\App\Services\TelegramService::class)->sendTransactionNotification($tx, $isFromOpenBill);
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('Post-checkout deferred task failed: ' . $e->getMessage());
                }
            });

            $receiptPayload = $this->buildCustomerReceiptPayload($freshTransaction);

            $claimUrl = null;
            if ($claimToken) {
                $claimUrl = \App\Services\LoyaltyService::getClaimUrl($claimToken);
            }

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil diproses.',
                'data' => [
                    'transaction_id' => $freshTransaction->id,
                    'invoice_number' => $freshTransaction->invoice_number,
                    'subtotal' => (float) $freshTransaction->subtotal,
                    'discount' => (float) $freshTransaction->discount,
                    'tax' => (float) $freshTransaction->tax,
                    'points_discount' => (float) ($freshTransaction->points_discount_amount ?? 0),
                    'total' => (float) $freshTransaction->total,
                    'paid' => (float) $freshTransaction->paid,
                    'change' => (float) $freshTransaction->change,
                    'payment_method' => $freshTransaction->payment_method,
                    'customer' => $customerModel ? [
                        'id' => $customerModel->id,
                        'name' => $customerModel->name,
                        'phone' => $customerModel->phone,
                        'points_balance' => (int) $customerModel->points_balance,
                    ] : null,
                    'loyalty' => [
                        'points_earned' => (int) $pointsEarned,
                        'points_redeemed' => (int) $pointsRedeemed,
                        'points_discount_amount' => (float) $pointsDiscountAmount,
                        'claim_token' => $claimToken,
                        'claim_url' => $claimUrl,
                    ],
                    'created_at' => $freshTransaction->created_at->format('Y-m-d H:i:s'),
                ],
                'receipt_payload' => $receiptPayload,
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([

                'success' => false,

                'message' => config('app.debug')
                    ? 'Gagal memproses transaksi: ' . $e->getMessage()
                    : 'Terjadi kesalahan sistem saat memproses transaksi.',

            ], 500);

        }

    }

    /**

     * Sync Batch Offline Transactions.

     */

    public function syncOffline(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'transactions' => 'required|array|min:1',

            'transactions.*.offline_id' => 'required|string',

            'transactions.*.order_type' => 'required|in:dine_in,take_away,delivery',

            'transactions.*.payment_method' => 'required|in:cash,qris,transfer,debit',

            'transactions.*.paid' => 'required|numeric',

            'transactions.*.created_at' => 'required|string',

            'transactions.*.items' => 'required|array|min:1',

            'transactions.*.open_bill_id' => 'nullable|integer',

            'transactions.*.takeaway_fee' => 'nullable|numeric|min:0',

        ]);

        if ($validator->fails()) {

            return response()->json([

                'success' => false,

                'message' => 'Format data transaksi offline tidak valid.',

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

        $offlineList = $request->input('transactions', []);

        $syncedResults = [];

        $activeShift = CashierShift::where('user_id', $user->id)

            ->where('status', 'open')

            ->latest()

            ->first();

        DB::beginTransaction();

        try {
            $setting = Setting::first();
            $taxConfig = \App\Services\TaxService::getConfig($setting);
            $pointEnabled = (bool) ($setting->point_enabled ?? true);
            $exchangeRate = max(1, (int) ($setting->point_exchange_rate ?? 1000));
            $minRedeem = (int) ($setting->point_min_redeem ?? 5);

            // Batch pre-fetch seluruh produk & addon untuk semua transaksi offline (0 N+1 query)
            $allProductIds = [];
            $allAddonIds = [];
            foreach ($offlineList as $offTx) {
                foreach (($offTx['items'] ?? []) as $item) {
                    if (isset($item['id'])) {
                        $allProductIds[] = (int) $item['id'];
                    }
                    if (!empty($item['addons']) && is_array($item['addons'])) {
                        foreach ($item['addons'] as $a) {
                            if (isset($a['id'])) {
                                $allAddonIds[] = (int) $a['id'];
                            }
                        }
                    }
                }
            }
            $productsMap = !empty($allProductIds)
                ? Product::whereIn('id', array_unique($allProductIds))->get(['id', 'harga_beli'])->keyBy('id')
                : collect();
            $addonsCostMap = !empty($allAddonIds)
                ? Addon::whereIn('id', array_unique($allAddonIds))->pluck('harga_beli', 'id')
                : collect();

            foreach ($offlineList as $offTx) {
                $offlineId = $offTx['offline_id'] ?? null;
                $idempotencyToken = !empty($offTx['client_uuid']) ? (string) $offTx['client_uuid'] : $offlineId;
                if ($idempotencyToken) {
                    $existing = Transaction::where('order_token', $idempotencyToken)->first();
                    if ($existing) {
                        $syncedResults[] = [
                            'offline_id' => $offlineId,
                            'server_id' => $existing->id,
                            'invoice_number' => $existing->invoice_number,
                            'status' => 'already_synced',
                        ];
                        continue;
                    }
                }

                $subtotal = 0;
                foreach ($offTx['items'] as $item) {
                    $subtotal += ((float) $item['price'] * (int) $item['quantity']);
                }

                $discountPercent = (float) ($offTx['discount_percent'] ?? 0);
                $discountAmount = ($subtotal * $discountPercent) / 100;

                // Proses member & poin untuk transaksi offline
                $customerId = $offTx['customer_id'] ?? null;
                $customerName = $offTx['customer_name'] ?? null;
                $rawPhone = $offTx['customer_phone'] ?? null;
                $customerPhone = !empty($rawPhone) ? \App\Services\LoyaltyService::normalizePhone($rawPhone) : null;
                $requestedRedeem = (int) ($offTx['redeem_points'] ?? 0);

                $customerModel = null;
                if ($customerId) {
                    $customerModel = \App\Models\Customer::find($customerId);
                    if ($customerModel) {
                        $customerPhone = $customerModel->phone;
                        $customerName = $customerName ?: $customerModel->name;
                    }
                } elseif (!empty($customerPhone)) {
                    $customerModel = \App\Services\LoyaltyService::findOrCreateCustomer($customerPhone, $customerName);
                    $customerId = $customerModel->id;
                    $customerName = $customerModel->name;
                }

                $pointsRedeemed = 0;
                $pointsDiscountAmount = 0.0;
                if ($pointEnabled && $customerModel && $requestedRedeem >= $minRedeem) {
                    $netAfterPromo = max(0.0, (float) $subtotal - $discountAmount);
                    $maxPts = (int) floor($netAfterPromo / $exchangeRate);
                    $usablePts = min($requestedRedeem, (int) $customerModel->points_balance, $maxPts);
                    if ($usablePts >= $minRedeem) {
                        $pointsRedeemed = $usablePts;
                        $pointsDiscountAmount = (float) ($pointsRedeemed * $exchangeRate);
                    }
                }

                $taxCalc = \App\Services\TaxService::calculate(
                    (float) $subtotal,
                    (float) $discountAmount,
                    (float) $pointsDiscountAmount,
                    $taxConfig
                );
                $taxAmount = (float) $taxCalc['tax_amount'];
                $takeawayFee = strtolower((string) ($offTx['order_type'] ?? 'dine_in')) === 'take_away'
                    ? (array_key_exists('takeaway_fee', $offTx) && $offTx['takeaway_fee'] !== null
                        ? max(0.0, (float) $offTx['takeaway_fee'])
                        : max(0.0, (float) ($setting->takeaway_fee ?? 0)))
                    : 0.0;
                $total = (float) $taxCalc['total'] + $takeawayFee;

                $paid = (float) $offTx['paid'];
                $change = $offTx['payment_method'] === 'cash' ? max(0, $paid - $total) : 0;

                $pointsEarned = 0;
                if ($pointEnabled) {
                    $netPayable = max(0.0, (float) $subtotal - $discountAmount - $pointsDiscountAmount);
                    if ($netPayable > 0) {
                        $pointsEarned = \App\Services\LoyaltyService::calculateEarnedPoints($netPayable, $setting);
                    }
                }

                $realCreatedAt = !empty($offTx['created_at'])
                    ? \Carbon\Carbon::parse($offTx['created_at'])
                    : now();

                $txShiftId = null;
                $requestedShiftId = isset($offTx['shift_id']) ? (int) $offTx['shift_id'] : null;

                if ($requestedShiftId && $requestedShiftId > 0) {
                    $matchedShift = CashierShift::find($requestedShiftId);
                    if ($matchedShift) {
                        $txShiftId = $matchedShift->id;
                    }
                }

                if (!$txShiftId && $activeShift) {
                    $activeStart = $activeShift->start_time ? \Carbon\Carbon::parse($activeShift->start_time) : null;
                    if (!$activeStart || $realCreatedAt->greaterThanOrEqualTo($activeStart->subSeconds(10))) {
                        $txShiftId = $activeShift->id;
                    }
                }

                $openBillId = $offTx['open_bill_id'] ?? null;
                $openBill = ($openBillId && $openBillId > 0) ? Transaction::find($openBillId) : null;

                if ($openBill && $openBill->status === 'pending') {
                    $openBill->update([
                        'user_id' => $user->id,
                        'shift_id' => $txShiftId,
                        'order_token' => $idempotencyToken,
                        'subtotal' => $subtotal,
                        'discount' => $discountAmount,
                        'tax' => $taxAmount,
                        'takeaway_fee' => $takeawayFee,
                        'total' => $total,
                        'paid' => $paid,
                        'change' => $change,
                        'payment_method' => $offTx['payment_method'],
                        'order_type' => $offTx['order_type'],
                        'table_number' => $offTx['table_number'] ?? null,
                        'customer_id' => $customerId,
                        'customer_name' => $customerName,
                        'customer_phone' => $customerPhone,
                        'points_earned' => $pointsEarned,
                        'points_redeemed' => $pointsRedeemed,
                        'points_discount_amount' => $pointsDiscountAmount,
                        'status' => 'completed',
                        'payment_status' => 'paid',
                        'created_at' => $realCreatedAt,
                    ]);
                    $openBill->created_at = $realCreatedAt;
                    $openBill->save();
                    $openBill->details()->delete();
                    $transaction = $openBill;
                } else {
                    $transaction = Transaction::create([
                        'user_id' => $user->id,
                        'shift_id' => $txShiftId,
                        'order_token' => $idempotencyToken,
                        'subtotal' => $subtotal,
                        'discount' => $discountAmount,
                        'tax' => $taxAmount,
                        'takeaway_fee' => $takeawayFee,
                        'total' => $total,
                        'paid' => $paid,
                        'change' => $change,
                        'payment_method' => $offTx['payment_method'],
                        'order_type' => $offTx['order_type'],
                        'table_number' => $offTx['table_number'] ?? null,
                        'customer_id' => $customerId,
                        'customer_name' => $customerName,
                        'customer_phone' => $customerPhone,
                        'points_earned' => $pointsEarned,
                        'points_redeemed' => $pointsRedeemed,
                        'points_discount_amount' => $pointsDiscountAmount,
                        'status' => 'completed',
                        'payment_status' => 'paid',
                        'created_at' => $realCreatedAt,
                    ]);
                    $transaction->created_at = $realCreatedAt;
                    $transaction->save();
                }

                foreach ($offTx['items'] as $item) {
                    $product = $productsMap->get((int) $item['id']);
                    $hargaBeli = $product ? (float) ($product->harga_beli ?? 0) : 0;
                    $itemPrice = (float) $item['price'];
                    $itemQty = (int) $item['quantity'];
                    $totalAddonCost = 0;

                    if (!empty($item['addons'])) {
                        foreach ($item['addons'] as $a) {
                            $totalAddonCost += (float) ($addonsCostMap->get($a['id'] ?? 0) ?? 0);
                        }
                    }

                    $unitCost = $hargaBeli + $totalAddonCost;
                    $detail = TransactionDetail::create([
                        'transaction_id' => $transaction->id,
                        'product_id' => $item['id'],
                        'quantity' => $itemQty,
                        'price' => $itemPrice,
                        'harga_beli' => $unitCost,
                        'subtotal' => $itemPrice * $itemQty,
                        'profit' => ($itemPrice - $unitCost) * $itemQty,
                        'notes' => $item['notes'] ?? null,
                        'addons' => !empty($item['addons']) ? $item['addons'] : null,
                    ]);
                    $detail->created_at = $realCreatedAt;
                    $detail->save();
                }

                if ($customerModel) {
                    if ($pointsRedeemed > 0) {
                        \App\Services\LoyaltyService::redeemPoints(
                            $customerModel,
                            $pointsRedeemed,
                            $transaction,
                            "Tukar {$pointsRedeemed} poin (Sync Offline #{$transaction->invoice_number})"
                        );
                    }
                    if ($pointsEarned > 0) {
                        \App\Services\LoyaltyService::addPoints(
                            $customerModel,
                            $pointsEarned,
                            $transaction,
                            "Poin transaksi kasir (Sync Offline #{$transaction->invoice_number})"
                        );
                    }
                }

                $syncedResults[] = [
                    'offline_id' => $offTx['offline_id'],
                    'server_id' => $transaction->id,
                    'invoice_number' => $transaction->invoice_number,
                    'status' => 'synced',
                ];
            }

            DB::commit();

            // Defer stock deduction, Telegram notifications & shift recalculation agar sync selesai instan
            $resultsForDefer = $syncedResults;
            $shiftIdForDefer = $activeShift?->id;
            app()->terminating(function () use ($resultsForDefer, $shiftIdForDefer) {
                try {
                    foreach ($resultsForDefer as $res) {
                        if (!empty($res['server_id']) && ($res['status'] ?? '') === 'synced') {
                            $tx = Transaction::with(['details.product', 'user', 'shift'])->find($res['server_id']);
                            if ($tx && $tx->status === 'completed') {
                                app(\App\Services\IngredientService::class)->deductStockForTransaction($tx);
                                app(\App\Services\TelegramService::class)->sendTransactionNotification($tx);
                            }
                        }
                    }
                    if ($shiftIdForDefer) {
                        CashierShift::find($shiftIdForDefer)?->recalculateTotals();
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('Offline sync deferred task failed: ' . $e->getMessage());
                }
            });

            return response()->json([

                'success' => true,

                'message' => count($syncedResults) . ' transaksi offline berhasil disinkronisasi ke server.',

                'synced_count' => count($syncedResults),

                'results' => $syncedResults,

            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([

                'success' => false,

                'message' => config('app.debug')
                    ? 'Gagal sinkronisasi transaksi offline: ' . $e->getMessage()
                    : 'Terjadi kesalahan sistem saat sinkronisasi transaksi offline.',

            ], 500);

        }

    }
}
