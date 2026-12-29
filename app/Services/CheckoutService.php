<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly LoyaltyService $loyaltyService,
    ) {}

    /**
     * @param  array<int, array{product_id: int, qty: int, addon_ids?: array<int, int>, notes?: string|null}>  $items
     * @param  array{
     *     cashier_shift_id?: int|null,
     *     user_id?: int|null,
     *     customer_id?: int|null,
     *     order_source?: string,
     *     order_type?: string,
     *     table_number?: string|null,
     *     payment_method?: string,
     *     payment_status?: string,
     *     discount_amount?: float
     * }  $meta
     */
    public function checkout(array $items, array $meta = []): Transaction
    {
        return DB::transaction(function () use ($items, $meta): Transaction {
            $setting = Setting::query()->first();
            $orderType = $meta['order_type'] ?? 'dine_in';
            $orderSource = $meta['order_source'] ?? 'pos';
            $paymentMethod = $meta['payment_method'] ?? 'cash';
            $paymentStatus = $meta['payment_status'] ?? ($orderSource === 'self_order' ? 'pending' : 'paid');
            $discountAmount = (float) ($meta['discount_amount'] ?? 0);

            $subtotal = 0.0;
            $preparedDetails = [];

            foreach ($items as $item) {
                $product = Product::query()->findOrFail($item['product_id']);
                $qty = max(1, (int) $item['qty']);

                $addonsData = [];
                $addonsPrice = 0.0;

                if (! empty($item['addon_ids'])) {
                    $addons = Addon::query()->whereIn('id', $item['addon_ids'])->get();
                    foreach ($addons as $addon) {
                        $addonsData[] = [
                            'id' => $addon->id,
                            'name' => $addon->name,
                            'price' => (float) $addon->price,
                        ];
                        $addonsPrice += (float) $addon->price;
                    }
                }

                $unitPrice = (float) $product->price + $addonsPrice;
                $costPrice = (float) $product->harga_beli;
                $lineSubtotal = $unitPrice * $qty;
                $lineProfit = ($unitPrice - $costPrice) * $qty;

                $subtotal += $lineSubtotal;

                $preparedDetails[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'cost_price' => $costPrice,
                    'profit' => round($lineProfit, 2),
                    'addons_json' => $addonsData ?: null,
                    'notes' => $item['notes'] ?? null,
                ];
            }

            $takeawayFee = ($orderType === 'takeaway' && $setting)
                ? (float) $setting->takeaway_fee
                : 0.0;

            $taxableBase = max(0, $subtotal - $discountAmount);
            $taxAmount = ($setting && $setting->tax_enabled)
                ? round($taxableBase * ((float) $setting->tax_rate / 100), 2)
                : 0.0;

            $totalAmount = round($taxableBase + $taxAmount + $takeawayFee, 2);

            $prefix = current_tenant()?->invoicePrefix() ?? 'TK';
            $datePart = now()->format('ymd');
            $todaySeq = Transaction::query()
                ->whereDate('created_at', now()->toDateString())
                ->count() + 1;
            $invoiceNumber = sprintf('%s-%s-%03d', $prefix, $datePart, $todaySeq);

            $transaction = Transaction::query()->create([
                'cashier_shift_id' => $meta['cashier_shift_id'] ?? null,
                'user_id' => $meta['user_id'] ?? null,
                'customer_id' => $meta['customer_id'] ?? null,
                'invoice_number' => $invoiceNumber,
                'order_source' => $orderSource,
                'order_type' => $orderType,
                'table_number' => $meta['table_number'] ?? null,
                'subtotal' => round($subtotal, 2),
                'tax_amount' => $taxAmount,
                'takeaway_fee' => $takeawayFee,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'status' => $paymentStatus === 'paid' ? 'completed' : 'pending',
            ]);

            foreach ($preparedDetails as $detail) {
                TransactionDetail::query()->create([
                    'transaction_id' => $transaction->id,
                    ...$detail,
                ]);
            }

            if ($paymentStatus === 'paid') {
                $this->inventoryService->deductForTransaction($transaction, $meta['user_id'] ?? null);

                if (! empty($meta['customer_id'])) {
                    $customer = Customer::query()->find($meta['customer_id']);
                    if ($customer) {
                        $this->loyaltyService->earnForTransaction($customer, $transaction);
                    }
                }
            }

            return $transaction->load('details');
        });
    }
}
