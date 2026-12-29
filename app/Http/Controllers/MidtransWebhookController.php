<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\InventoryService;
use App\Services\LoyaltyService;
use App\Services\MidtransTenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        MidtransTenantService $midtransService,
        InventoryService $inventoryService,
        LoyaltyService $loyaltyService,
    ): JsonResponse {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');
        $transactionStatus = (string) $request->input('transaction_status', '');

        if (! $midtransService->verifyWebhookSignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $transaction = Transaction::query()
            ->where('invoice_number', $orderId)
            ->first();

        if (! $transaction) {
            return response()->json(['message' => 'Transaction not found.'], 404);
        }

        if (in_array($transactionStatus, ['settlement', 'capture'], true)) {
            $midtransService->handleSettlement($transaction, $inventoryService, $loyaltyService);
        } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
            $transaction->update([
                'payment_status' => 'failed',
                'status' => 'cancelled',
                'cancelled_reason' => "Midtrans: {$transactionStatus}",
                'cancelled_at' => now(),
            ]);
        }

        return response()->json(['message' => 'OK']);
    }
}
