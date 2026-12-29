<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerPointHistory;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class LoyaltyService
{
    public const POINT_PER_RUPIAH = 10000;

    public function earnForTransaction(Customer $customer, Transaction $transaction): ?CustomerPointHistory
    {
        $points = (int) floor(((float) $transaction->total_amount) / self::POINT_PER_RUPIAH);

        if ($points <= 0) {
            return null;
        }

        return DB::transaction(function () use ($customer, $transaction, $points): CustomerPointHistory {
            $locked = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $newBalance = $locked->points_balance + $points;

            $locked->update(['points_balance' => $newBalance]);

            return CustomerPointHistory::query()->create([
                'customer_id' => $locked->id,
                'transaction_id' => $transaction->id,
                'type' => 'earn',
                'points' => $points,
                'balance_after' => $newBalance,
                'description' => "Poin dari transaksi {$transaction->invoice_number}",
            ]);
        });
    }
}
