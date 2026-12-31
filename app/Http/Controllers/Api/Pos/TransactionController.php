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

class TransactionController extends Controller
{
    use PosApiHelpers;

    /**

     * Today's Transactions History for Current Cashier.

     */

    public function todayTransactions(Request $request)

    {

        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated or session expired.',
            ], 401);
        }

        $search = $request->input('search');

        $status = $request->input('status', 'completed'); // 'completed', 'pending', 'cancelled', 'all'

        // 1. Stats Counter untuk filter tabs riwayat transaksi hari ini

        $todayStart = today()->startOfDay();
        $todayEnd = today()->endOfDay();
        $baseTodayQuery = Transaction::whereBetween('created_at', [$todayStart, $todayEnd]);

        if ($user && in_array($user->role, ['kasir', 'cashier'])) {

            $baseTodayQuery->where('user_id', $user->id);

        }

        $statsCompleted = (clone $baseTodayQuery)->where('status', 'completed')->count();

        $statsPending = (clone $baseTodayQuery)->where('status', 'pending')->count();

        $statsCancelled = (clone $baseTodayQuery)->where('status', 'cancelled')->count();

        $statsAll = (clone $baseTodayQuery)->count();

        $query = Transaction::with(['details.product', 'user'])

            ->whereBetween('created_at', [$todayStart, $todayEnd])

            ->orderBy('created_at', 'desc');

        if ($user && in_array($user->role, ['kasir', 'cashier'])) {

            $query->where('user_id', $user->id);

        }

        if ($status !== 'all') {

            $query->where('status', $status);

        }

        if ($search) {

            $query->where(function ($q) use ($search) {

                $q->where('invoice_number', 'like', "%{$search}%")

                  ->orWhere('customer_name', 'like', "%{$search}%")

                  ->orWhere('table_number', 'like', "%{$search}%");

            });

        }

        $transactions = $query->paginate(20)->through(function ($t) {

            return [

                'id' => $t->id,

                'invoice_number' => $t->invoice_number,

                'status' => $t->status,

                'order_type' => $t->order_type,

                'table_number' => $t->table_number,

                'customer_name' => $t->customer_name,

                'payment_method' => $t->payment_method,

                'subtotal' => (float) $t->subtotal,

                'discount' => (float) $t->discount,

                'tax' => (float) $t->tax,

                'takeaway_fee' => (float) ($t->takeaway_fee ?? 0),

                'points_discount_amount' => (float) ($t->points_discount_amount ?? 0),

                'points_redeemed' => (int) ($t->points_redeemed ?? 0),

                'total' => (float) $t->total,

                'paid' => (float) $t->paid,

                'change' => (float) $t->change,

                'items_count' => $t->details->sum('quantity'),

                'time' => $t->created_at->format('H:i:s'),

                'date' => $t->created_at->format('d M Y'),

                'details' => $t->details->map(function ($d) {

                    return [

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

            'stats' => [

                'all' => $statsAll,

                'completed' => $statsCompleted,

                'pending' => $statsPending,

                'cancelled' => $statsCancelled,

            ],

            'data' => $transactions,

        ]);

    }

    /**

     * Get Receipt Data formatted for 58mm Thermal Printer.

     */

    /**
     * Update Payment Method for Completed Transaction.
     * Allows switching between Cash, QRIS, Transfer, Debit when shift is still open.
     */
    public function updatePaymentMethod(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'payment_method' => 'required|in:cash,qris,transfer,debit',
            'paid' => 'nullable|numeric|min:0',
        ], [
            'payment_method.required' => 'Metode pembayaran baru wajib dipilih.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $transaction = Transaction::with('shift')->find($id);

        if (!$transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        $user = $request->user();
        if ($user && in_array($user->role, ['kasir', 'cashier'], true) && $transaction->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berwenang mengubah transaksi milik kasir lain.',
            ], 403);
        }

        if ($transaction->status !== 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya transaksi yang sudah lunas/selesai (completed) yang dapat diubah metode pembayarannya.',
            ], 422);
        }

        if ($transaction->shift && $transaction->shift->status !== 'open') {
            return response()->json([
                'success' => false,
                'message' => 'Metode pembayaran tidak dapat diubah karena shift kasir sudah ditutup.',
            ], 422);
        }

        $newMethod = strtolower($request->input('payment_method'));
        $oldMethod = strtolower($transaction->payment_method ?? 'cash');

        if ($newMethod === $oldMethod) {
            return response()->json([
                'success' => false,
                'message' => 'Metode pembayaran yang dipilih sama dengan metode saat ini (' . strtoupper($oldMethod) . ').',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $grandTotal = (float) $transaction->total;

            if ($newMethod === 'cash') {
                $paid = (float) $request->input('paid', $grandTotal);
                if ($paid < $grandTotal) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Uang tunai yang diterima (' . number_format($paid, 0, ',', '.') . ') kurang dari total tagihan (' . number_format($grandTotal, 0, ',', '.') . ').',
                    ], 422);
                }
                $change = max(0.0, $paid - $grandTotal);
            } else {
                $paid = $grandTotal;
                $change = 0.0;
            }

            $transaction->update([
                'payment_method' => $newMethod,
                'paid' => $paid,
                'change' => $change,
            ]);

            // Otomatis kalkulasi ulang saldo kas masuk/keluar dan expected cash di shift kasir aktif
            if ($transaction->shift) {
                $transaction->shift->recalculateTotals();
            }

            DB::commit();

            $freshTx = $transaction->fresh(['details.product', 'user', 'shift']);

            return response()->json([
                'success' => true,
                'message' => 'Metode pembayaran berhasil diubah dari ' . strtoupper($oldMethod) . ' menjadi ' . strtoupper($newMethod) . '.',
                'data' => [
                    'id' => $freshTx->id,
                    'invoice_number' => $freshTx->invoice_number,
                    'payment_method' => $freshTx->payment_method,
                    'total' => (float) $freshTx->total,
                    'paid' => (float) $freshTx->paid,
                    'change' => (float) $freshTx->change,
                ],
                'shift' => $freshTx->shift ? $this->formatShiftData($freshTx->shift) : null,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => config('app.debug')
                    ? 'Gagal mengubah metode pembayaran: ' . $e->getMessage()
                    : 'Terjadi kesalahan sistem saat mengubah metode pembayaran.',
            ], 500);
        }
    }

    public function getReceiptData($id)

    {

        $transaction = Transaction::with(['details.product', 'user', 'shift'])->find($id);

        if (!$transaction) {

            return response()->json([

                'success' => false,

                'message' => 'Transaksi tidak ditemukan.',

            ], 404);

        }

        return response()->json([

            'success' => true,

            'data' => $this->buildCustomerReceiptPayload($transaction),

        ]);

    }
}
