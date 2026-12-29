<?php

namespace App\Services;

use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class ShiftService
{
    public function openShift(int $userId, float $openingCash, ?string $notes = null): CashierShift
    {
        return CashierShift::query()->create([
            'user_id' => $userId,
            'opened_at' => now(),
            'opening_cash' => $openingCash,
            'expected_cash' => $openingCash,
            'status' => 'open',
            'notes' => $notes,
        ]);
    }

    public function recordMovement(
        CashierShift $shift,
        int $userId,
        string $type,
        float $amount,
        ?string $description = null,
        ?int $expenseCategoryId = null,
    ): CashMovement {
        return DB::transaction(function () use ($shift, $userId, $type, $amount, $description, $expenseCategoryId): CashMovement {
            $movement = CashMovement::query()->create([
                'cashier_shift_id' => $shift->id,
                'expense_category_id' => $expenseCategoryId,
                'user_id' => $userId,
                'type' => $type,
                'amount' => $amount,
                'description' => $description,
            ]);

            if ($type === 'in') {
                $shift->increment('cash_in_total', $amount);
            } else {
                $shift->increment('cash_out_total', $amount);
            }

            return $movement;
        });
    }

    public function closeShift(CashierShift $shift, float $actualCash, ?string $notes = null): CashierShift
    {
        return DB::transaction(function () use ($shift, $actualCash, $notes): CashierShift {
            $cashSales = (float) Transaction::query()
                ->where('cashier_shift_id', $shift->id)
                ->where('payment_method', 'cash')
                ->where('payment_status', 'paid')
                ->sum('total_amount');

            $expectedCash = round(
                (float) $shift->opening_cash + $cashSales + (float) $shift->cash_in_total - (float) $shift->cash_out_total,
                2
            );

            $difference = round($actualCash - $expectedCash, 2);

            $shift->update([
                'closed_at' => now(),
                'expected_cash' => $expectedCash,
                'actual_cash' => $actualCash,
                'difference' => $difference,
                'status' => 'closed',
                'notes' => $notes ?? $shift->notes,
            ]);

            return $shift->refresh();
        });
    }
}
