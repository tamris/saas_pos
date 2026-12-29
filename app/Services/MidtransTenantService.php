<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Transaction;

class MidtransTenantService
{
    public function getTenantCredentials(): array
    {
        $setting = Setting::query()->first();

        return [
            'is_production' => (bool) ($setting?->midtrans_is_production ?? false),
            'server_key' => $setting?->midtrans_server_key,
            'client_key' => $setting?->midtrans_client_key,
        ];
    }

    public function verifyWebhookSignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $credentials = $this->getTenantCredentials();

        if (empty($credentials['server_key'])) {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$credentials['server_key']);

        return hash_equals($expected, $signatureKey);
    }

    public function handleSettlement(Transaction $transaction, InventoryService $inventoryService, LoyaltyService $loyaltyService): void
    {
        if ($transaction->payment_status === 'paid') {
            return;
        }

        $transaction->update([
            'payment_status' => 'paid',
            'status' => 'processing',
        ]);

        $inventoryService->deductForTransaction($transaction);

        if ($transaction->customer) {
            $loyaltyService->earnForTransaction($transaction->customer, $transaction);
        }
    }
}
