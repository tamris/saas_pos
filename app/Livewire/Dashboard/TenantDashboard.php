<?php

namespace App\Livewire\Dashboard;

use App\Models\CashierShift;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class TenantDashboard extends Component
{
    public function render(): View
    {
        $today = now()->startOfDay();

        $todaySales = (float) Transaction::query()
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $today)
            ->sum('total_amount');

        $todayTransactions = Transaction::query()
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $today)
            ->count();

        $todayProfit = (float) TransactionDetail::query()
            ->whereHas('transaction', fn ($q) => $q->where('payment_status', 'paid')->where('created_at', '>=', $today))
            ->sum('profit');

        $activeProducts = Product::query()->where('is_active', true)->count();

        $activeShift = CashierShift::query()
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $recentTransactions = Transaction::query()
            ->with('user')
            ->latest()
            ->limit(8)
            ->get();

        return view('livewire.dashboard.tenant-dashboard', compact(
            'todaySales',
            'todayTransactions',
            'todayProfit',
            'activeProducts',
            'activeShift',
            'recentTransactions',
        ));
    }
}
