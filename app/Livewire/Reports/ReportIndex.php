<?php

namespace App\Livewire\Reports;

use Livewire\Component;
use App\Models\Transaction;
use App\Models\Product; 
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Maatwebsite\Excel\Facades\Excel; 
use App\Exports\SalesReportExport; 
use Carbon\Carbon;

#[Layout('components.layouts.app')]
#[Title('Laporan Ringkasan - POS Cafe')]
class ReportIndex extends Component
{
    use WithPagination;

    public $dateFrom;
    public $dateTo;
    public $activeTab = 'penjualan';
    public $activeQuickDate = 'this_month';

    // Properti summary
    public $totalRevenue = 0;
    public $totalProfit = 0;
    public $totalTransactions = 0;
    public $profitMargin = 0;

    // Growth summary
    public $revenueGrowth = 0;
    public $profitGrowth = 0;
    public $transactionsGrowth = 0;
    public $marginGrowth = 0;

    public function mount()
    {
        $this->dateFrom = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->dateTo = Carbon::now()->endOfMonth()->format('Y-m-d');
        $this->activeQuickDate = 'this_month';
    }

    public function updatedActiveTab()
    {
        $this->resetPage('penjualanPage');
    }

    public function updatedDateFrom()
    {
        $this->checkQuickDateMatch();
        $this->resetPage('penjualanPage');
    }

    public function updatedDateTo()
    {
        $this->checkQuickDateMatch();
        $this->resetPage('penjualanPage');
    }

    public function setQuickDate($range)
    {
        $this->activeQuickDate = $range;

        switch ($range) {
            case 'today':
                $this->dateFrom = Carbon::today()->format('Y-m-d');
                $this->dateTo = Carbon::today()->format('Y-m-d');
                break;
            case 'yesterday':
                $this->dateFrom = Carbon::yesterday()->format('Y-m-d');
                $this->dateTo = Carbon::yesterday()->format('Y-m-d');
                break;
            case 'this_week':
                $this->dateFrom = Carbon::now()->startOfWeek()->format('Y-m-d');
                $this->dateTo = Carbon::now()->endOfWeek()->format('Y-m-d');
                break;
            case 'this_month':
                $this->dateFrom = Carbon::now()->startOfMonth()->format('Y-m-d');
                $this->dateTo = Carbon::now()->endOfMonth()->format('Y-m-d');
                break;
            case 'last_month':
                $this->dateFrom = Carbon::now()->subMonth()->startOfMonth()->format('Y-m-d');
                $this->dateTo = Carbon::now()->subMonth()->endOfMonth()->format('Y-m-d');
                break;
        }
        $this->resetPage('penjualanPage');
    }

    private function checkQuickDateMatch()
    {
        if ($this->dateFrom === Carbon::today()->format('Y-m-d') && $this->dateTo === Carbon::today()->format('Y-m-d')) {
            $this->activeQuickDate = 'today';
        } elseif ($this->dateFrom === Carbon::yesterday()->format('Y-m-d') && $this->dateTo === Carbon::yesterday()->format('Y-m-d')) {
            $this->activeQuickDate = 'yesterday';
        } elseif ($this->dateFrom === Carbon::now()->startOfWeek()->format('Y-m-d') && $this->dateTo === Carbon::now()->endOfWeek()->format('Y-m-d')) {
            $this->activeQuickDate = 'this_week';
        } elseif ($this->dateFrom === Carbon::now()->startOfMonth()->format('Y-m-d') && $this->dateTo === Carbon::now()->endOfMonth()->format('Y-m-d')) {
            $this->activeQuickDate = 'this_month';
        } elseif ($this->dateFrom === Carbon::now()->subMonth()->startOfMonth()->format('Y-m-d') && $this->dateTo === Carbon::now()->subMonth()->endOfMonth()->format('Y-m-d')) {
            $this->activeQuickDate = 'last_month';
        } else {
            $this->activeQuickDate = '';
        }
    }

    public function exportExcel()
    {
        $fileName = 'Laporan_Penjualan_Cafe_' . $this->dateFrom . '_sd_' . $this->dateTo . '.xlsx';
        return Excel::download(new SalesReportExport($this->dateFrom, $this->dateTo), $fileName);
    }

    public function render()
    {
        $dateFrom = $this->dateFrom . ' 00:00:00';
        $dateTo = $this->dateTo . ' 23:59:59';

        $summaryQuery = Transaction::whereBetween('created_at', [$dateFrom, $dateTo])->where('status', 'completed');

        $summaryAgg = (clone $summaryQuery)->selectRaw("
            COUNT(*) as trx_count,
            COALESCE(SUM(total), 0) as rev_sum,
            COALESCE(SUM(takeaway_fee), 0) as ta_sum,
            COALESCE(SUM(discount), 0) as disc_sum,
            COALESCE(SUM(points_discount_amount), 0) as pts_sum,
            COALESCE(SUM(CASE WHEN tax_mode = 'include' THEN tax ELSE 0 END), 0) as inc_tax_sum
        ")->first();

        $this->totalTransactions = (int) ($summaryAgg->trx_count ?? 0);
        $this->totalRevenue = (float) ($summaryAgg->rev_sum ?? 0);

        $rawProfit = (float) Transaction::whereBetween('transactions.created_at', [$dateFrom, $dateTo])
            ->where('transactions.status', 'completed')
            ->join('transaction_details', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->sum('transaction_details.profit');

        $this->totalProfit = max(
            0,
            $rawProfit
            + (float) ($summaryAgg->ta_sum ?? 0)
            - (float) ($summaryAgg->disc_sum ?? 0)
            - (float) ($summaryAgg->pts_sum ?? 0)
            - (float) ($summaryAgg->inc_tax_sum ?? 0)
        );

        $this->profitMargin = $this->totalRevenue > 0 ? round(($this->totalProfit / $this->totalRevenue) * 100, 1) : 0;

        // Komparasi Periode Sebelumnya yang Sama Panjang (Dynamic Previous Period)
        $from = $this->dateFrom ? Carbon::parse($this->dateFrom)->startOfDay() : Carbon::now()->startOfMonth()->startOfDay();
        $to = $this->dateTo ? Carbon::parse($this->dateTo)->endOfDay() : Carbon::now()->endOfMonth()->endOfDay();

        $diffInDays = max(1, $from->diffInDays($to) + 1);
        $prevTo = $from->copy()->subDay()->endOfDay();
        $prevFrom = $prevTo->copy()->subDays($diffInDays - 1)->startOfDay();

        $prevAgg = Transaction::whereBetween('created_at', [$prevFrom, $prevTo])
            ->where('status', 'completed')
            ->selectRaw("
                COUNT(*) as trx_count,
                COALESCE(SUM(total), 0) as rev_sum,
                COALESCE(SUM(takeaway_fee), 0) as ta_sum,
                COALESCE(SUM(discount), 0) as disc_sum,
                COALESCE(SUM(points_discount_amount), 0) as pts_sum,
                COALESCE(SUM(CASE WHEN tax_mode = 'include' THEN tax ELSE 0 END), 0) as inc_tax_sum
            ")->first();

        $prevRevenue = (float) ($prevAgg->rev_sum ?? 0);
        $prevTransactions = (int) ($prevAgg->trx_count ?? 0);
        $prevRawProfit = (float) Transaction::whereBetween('transactions.created_at', [$prevFrom, $prevTo])
            ->where('transactions.status', 'completed')
            ->join('transaction_details', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->sum('transaction_details.profit');
        $prevProfit = max(
            0,
            $prevRawProfit
            + (float) ($prevAgg->ta_sum ?? 0)
            - (float) ($prevAgg->disc_sum ?? 0)
            - (float) ($prevAgg->pts_sum ?? 0)
            - (float) ($prevAgg->inc_tax_sum ?? 0)
        );
        $prevMargin = $prevRevenue > 0 ? round(($prevProfit / $prevRevenue) * 100, 1) : 0;

        $this->revenueGrowth = $this->calculateGrowth($this->totalRevenue, $prevRevenue);
        $this->profitGrowth = $this->calculateGrowth($this->totalProfit, $prevProfit);
        $this->transactionsGrowth = $this->calculateGrowth($this->totalTransactions, $prevTransactions);
        $this->marginGrowth = $this->calculateGrowth($this->profitMargin, $prevMargin);

        $transactions = Transaction::with(['user', 'details'])
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', 'completed')
            ->where(function($q) {
                $q->where('order_source', '!=', 'self_order')
                  ->orWhere('payment_status', 'paid');
            })
            ->latest()
            ->paginate(12, ['*'], 'penjualanPage'); 

        return view('livewire.reports.report-index', [
            'transactions' => $transactions
        ]);
    }

    private function calculateGrowth($current, $previous)
    {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }
        return round((($current - $previous) / $previous) * 100);
    }
}