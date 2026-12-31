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

class ShiftController extends Controller
{
    use PosApiHelpers;

    /**

     * Get Current Shift details.

     */

    public function currentShift(Request $request)

    {

        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated or session expired.',
            ], 401);
        }

        $shift = null;
        if ($request->filled('shift_id')) {
            $shift = CashierShift::where('user_id', $user->id)
                ->where('id', $request->input('shift_id'))
                ->first();
        }
        if (!$shift) {
            $shift = CashierShift::where('user_id', $user->id)

            ->where('status', 'open')

            ->latest()

            ->first();
        }

        if (!$shift) {

            return response()->json([

                'success' => true,

                'has_active_shift' => false,

                'data' => null,

            ]);

        }

        $shift->recalculateTotals();

        return response()->json([

            'success' => true,

            'has_active_shift' => true,

            'data' => $this->formatShiftData($shift),

        ]);

    }

    /**

     * Start Cashier Shift.

     */

    public function startShift(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'starting_cash' => 'required|numeric|min:0',

            'start_time' => 'nullable|date',

        ]);

        if ($validator->fails()) {

            return response()->json([

                'success' => false,

                'message' => 'Modal awal tidak boleh kosong atau negatif.',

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

        // Check if there is already an open shift

        $existingShift = CashierShift::where('user_id', $user->id)

            ->where('status', 'open')

            ->first();

        if ($existingShift) {

            return response()->json([

                'success' => false,

                'message' => 'Anda masih memiliki shift aktif yang belum ditutup.',

                'data' => $this->formatShiftData($existingShift),

            ], 400);

        }

        $startingCash = (float) $request->input('starting_cash');

        $shift = CashierShift::create([

            'user_id' => $user->id,

            'start_time' => ($request->filled('start_time') ? \Carbon\Carbon::parse($request->input('start_time')) : now()),

            'starting_cash' => $startingCash,

            'expected_cash' => $startingCash,

            'cash_sales' => 0,

            'qris_sales' => 0,

            'transfer_sales' => 0,

            'total_sales' => 0,

            'total_transactions' => 0,

            'status' => 'open',

        ]);

        // Best Practice Handover: otomatis ambil alih Open Bill yang diserahkan dari shift sebelumnya
        $adoptedBillsCount = Transaction::where('status', 'pending')
            ->whereNull('shift_id')
            ->where(function ($q) {
                $q->whereNull('order_source')
                  ->orWhere('order_source', '!=', 'self_order');
            })
            ->update(['shift_id' => $shift->id]);

        $msg = 'Shift kasir berhasil dibuka dengan modal Rp ' . number_format($startingCash, 0, ',', '.');
        if ($adoptedBillsCount > 0) {
            $msg .= " ({$adoptedBillsCount} Open Bill dari shift sebelumnya otomatis dilanjutkan).";
        }

        return response()->json([

            'success' => true,

            'message' => $msg,

            'handed_over_bills_count' => $adoptedBillsCount,

            'data' => $this->formatShiftData($shift),

        ]);

    }

    /**

     * End / Close Cashier Shift.

     */

    public function endShift(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'actual_cash' => 'required|numeric|min:0',

            'notes' => 'nullable|string|max:500',

            'end_time' => 'nullable|date',

        ]);

        if ($validator->fails()) {

            return response()->json([

                'success' => false,

                'message' => 'Uang fisik riil tidak boleh kosong atau negatif.',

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

        $shift = null;
        if ($request->filled('shift_id')) {
            $shift = CashierShift::where('user_id', $user->id)
                ->where('id', $request->input('shift_id'))
                ->first();
        }
        if (!$shift) {
            $shift = CashierShift::where('user_id', $user->id)
                ->where('status', 'open')
                ->latest()
                ->first();
        }

        if (!$shift) {

            return response()->json([

                'success' => false,

                'message' => 'Tidak ditemukan shift aktif untuk ditutup.',

            ], 404);

        }

        // Best Practice Handover: serahkan Open Bill aktif ke shift berikutnya (lepas shift_id secara atomik)
        $actualCash = (float) $request->input('actual_cash');
        $rawNotes = trim((string) $request->input('notes', ''));
        $handedOverCount = 0;

        DB::transaction(function () use ($shift, $request, $actualCash, $rawNotes, &$handedOverCount) {
            $handedOverCount = Transaction::where('status', 'pending')
                ->where('shift_id', $shift->id)
                ->where(function ($q) {
                    $q->whereNull('order_source')
                      ->orWhere('order_source', '!=', 'self_order');
                })
                ->update(['shift_id' => null]);

            $shift->recalculateTotals();

            $expectedCash = (float) $shift->expected_cash;
            $difference = $actualCash - $expectedCash;

            $notes = $rawNotes;
            if ($handedOverCount > 0) {
                $handoverNote = "[Handover: {$handedOverCount} Open Bill diserahkan ke shift berikutnya]";
                $notes = $notes !== '' ? "{$notes} | {$handoverNote}" : $handoverNote;
            }

            $shift->update([
                'end_time' => ($request->filled('end_time') ? \Carbon\Carbon::parse($request->input('end_time')) : now()),
                'actual_cash' => $actualCash,
                'difference' => $difference,
                'notes' => $notes,
                'status' => 'closed',
            ]);
        });

        // Kirim notifikasi tutup shift ke Telegram setelah response dikirim agar tutup shift instan
        $closedShiftId = $shift->id;
        app()->terminating(function () use ($closedShiftId) {
            try {
                $closedShift = CashierShift::find($closedShiftId);
                if ($closedShift) {
                    app(\App\Services\TelegramService::class)->sendShiftClosingNotification($closedShift);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Shift closing Telegram notification failed: ' . $e->getMessage());
            }
        });

        $message = $handedOverCount > 0
            ? "Shift kasir berhasil ditutup. {$handedOverCount} Open Bill diserahkan ke shift berikutnya."
            : 'Shift kasir berhasil ditutup.';

        return response()->json([

            'success' => true,

            'message' => $message,

            'handed_over_bills_count' => $handedOverCount,

            'data' => $this->formatShiftData($shift),

            'receipt_payload' => $this->buildShiftReportReceipt($shift),

        ]);

    }
}
