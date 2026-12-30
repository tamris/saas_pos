<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Category;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;

#[Layout('components.layouts.app')]
#[Title('Dashboard - POS Cafe')]
class Dashboard extends Component
{
    public string $period = 'today'; // today | 7days | month

    public $totalCategories;
    public $todayTransactions;
    public $todayRevenue;
    public $recentTransactions;
    public $topProducts;
    public $todayProfit;
    public $todayItemsSold;
    public $paymentMethodStats;
    public $itemsSoldGrowth;
    public $transactionsGrowth;
    public $revenueGrowth;
    public $profitGrowth;

    public float $profitMargin = 0;
    public float $avgOrderValue = 0;
    public string $periodTitle = 'Hari Ini';
    public string $periodRangeLabel = '';
    public string $comparisonLabel = 'vs kemarin';
    public string $chartSubtitle = 'Omset 7 hari terakhir';
    public string $paymentSubtitle = 'Proporsi transaksi hari ini';
    public string $topProductsSubtitle = 'Hari ini';

    public function setPeriod(string $period): void
    {
        if (!in_array($period, ['today', '7days', 'month'], true)) {
            return;
        }

        $this->period = $period;
    }

    #[On('transaction-created')]
    public function refreshDashboard()
    {
        $this->loadDashboardData();
    }

    private function applyCompletedScope($query)
    {
        return $query->where('transactions.status', 'completed')
            ->where(function ($q) {
                $q->where('transactions.order_source', '!=', 'self_order')
                  ->orWhere('transactions.payment_status', 'paid');
            });
    }

    private function resolvePeriodWindows(): array
    {
        $now = now();

        if ($this->period === '7days') {
            $currentStart = $now->copy()->subDays(6)->startOfDay();
            $currentEnd = $now->copy()->endOfDay();
            $prevStart = $now->copy()->subDays(13)->startOfDay();
            $prevEnd = $now->copy()->subDays(7)->endOfDay();

            return [
                'currentStart' => $currentStart,
                'currentEnd' => $currentEnd,
                'prevStart' => $prevStart,
                'prevEnd' => $prevEnd,
                'periodTitle' => '7 Hari Terakhir',
                'periodRangeLabel' => $currentStart->translatedFormat('d M') . ' – ' . $currentEnd->translatedFormat('d M Y'),
                'comparisonLabel' => 'vs 7 hari sebelumnya',
                'chartSubtitle' => 'Omset 7 hari terakhir',
                'paymentSubtitle' => 'Proporsi 7 hari terakhir',
                'topProductsSubtitle' => '7 hari terakhir',
            ];
        }

        if ($this->period === 'month') {
            $currentStart = $now->copy()->startOfMonth();
            $monthEnd = $now->copy()->endOfMonth();
            $hasFullMonthData = $this->applyCompletedScope(
                Transaction::whereBetween('transactions.created_at', [$now->copy()->addSecond(), $monthEnd])
            )->exists();

            $currentEnd = $hasFullMonthData ? $monthEnd : $now->copy();
            $prevStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
            $prevEnd = $hasFullMonthData
                ? $now->copy()->subMonthNoOverflow()->endOfMonth()
                : $now->copy()->subMonthNoOverflow();

            return [
                'currentStart' => $currentStart,
                'currentEnd' => $currentEnd,
                'prevStart' => $prevStart,
                'prevEnd' => $prevEnd,
                'hasFullMonthData' => $hasFullMonthData,
                'periodTitle' => 'Bulan Ini',
                'periodRangeLabel' => $currentStart->translatedFormat('d M') . ' – ' . $currentEnd->translatedFormat('d M Y'),
                'comparisonLabel' => $hasFullMonthData
                    ? 'vs bulan lalu'
                    : 'vs bulan lalu (s.d. tgl ' . $prevEnd->format('d') . ')',
                'chartSubtitle' => 'Omset harian ' . $now->translatedFormat('F Y'),
                'paymentSubtitle' => 'Proporsi bulan ' . $now->translatedFormat('F Y'),
                'topProductsSubtitle' => 'Bulan ini',
            ];
        }

        // Default: Hari Ini (pakai full-day jika ada transaksi sesudah jam sekarang, selain itu apple-to-apple s.d. jam sekarang)
        $currentStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();
        $hasLaterTodayData = $this->applyCompletedScope(
            Transaction::whereBetween('transactions.created_at', [$now->copy()->addSecond(), $todayEnd])
        )->exists();

        $currentEnd = $hasLaterTodayData ? $todayEnd : $now->copy();
        $prevStart = $now->copy()->subDay()->startOfDay();
        $prevEnd = $hasLaterTodayData ? $now->copy()->subDay()->endOfDay() : $now->copy()->subDay();

        return [
            'currentStart' => $currentStart,
            'currentEnd' => $currentEnd,
            'prevStart' => $prevStart,
            'prevEnd' => $prevEnd,
            'hasFullMonthData' => false,
            'periodTitle' => 'Hari Ini',
            'periodRangeLabel' => $now->translatedFormat('l, d F Y'),
            'comparisonLabel' => $hasLaterTodayData
                ? 'vs kemarin'
                : 'vs kemarin s.d. ' . $now->format('H:i'),
            'chartSubtitle' => 'Omset 7 hari terakhir',
            'paymentSubtitle' => 'Proporsi transaksi hari ini',
            'topProductsSubtitle' => 'Hari ini',
        ];
    }

    private function aggregateWindow(Carbon $start, Carbon $end): array
    {
        $base = $this->applyCompletedScope(
            Transaction::whereBetween('transactions.created_at', [$start, $end])
        );

        $transactions = (clone $base)->count();
        $revenue = (float) (clone $base)->sum('transactions.total');

        $itemsSold = (int) (clone $base)
            ->join('transaction_details', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->sum('transaction_details.quantity');

        $rawProfit = (float) (clone $base)
            ->join('transaction_details', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->sum('transaction_details.profit');

        $discountImpact = (float) (clone $base)
            ->sum(DB::raw("COALESCE(transactions.discount, 0) + COALESCE(transactions.points_discount_amount, 0)"));

        $profit = max(0, $rawProfit - $discountImpact);

        return [
            'transactions' => $transactions,
            'revenue' => $revenue,
            'itemsSold' => $itemsSold,
            'profit' => $profit,
        ];
    }

    public function loadDashboardData()
    {
        $window = $this->resolvePeriodWindows();

        $this->periodTitle = $window['periodTitle'];
        $this->periodRangeLabel = $window['periodRangeLabel'];
        $this->comparisonLabel = $window['comparisonLabel'];
        $this->chartSubtitle = $window['chartSubtitle'];
        $this->paymentSubtitle = $window['paymentSubtitle'];
        $this->topProductsSubtitle = $window['topProductsSubtitle'];

        $this->totalCategories = Category::count();

        $current = $this->aggregateWindow($window['currentStart'], $window['currentEnd']);
        $previous = $this->aggregateWindow($window['prevStart'], $window['prevEnd']);

        $this->todayTransactions = $current['transactions'];
        $this->todayRevenue = $current['revenue'];
        $this->todayItemsSold = $current['itemsSold'];
        $this->todayProfit = $current['profit'];

        $this->profitMargin = $this->todayRevenue > 0
            ? round(($this->todayProfit / $this->todayRevenue) * 100, 1)
            : 0;

        $this->avgOrderValue = $this->todayTransactions > 0
            ? round($this->todayRevenue / $this->todayTransactions)
            : 0;

        $this->itemsSoldGrowth = $this->calculateGrowth($current['itemsSold'], $previous['itemsSold']);
        $this->transactionsGrowth = $this->calculateGrowth($current['transactions'], $previous['transactions']);
        $this->revenueGrowth = $this->calculateGrowth($current['revenue'], $previous['revenue']);
        $this->profitGrowth = $this->calculateGrowth($current['profit'], $previous['profit']);

        $this->recentTransactions = $this->applyCompletedScope(
            Transaction::with('user')
        )
            ->latest('transactions.created_at')
            ->take(5)
            ->get();

        // Top 5 Produk Terlaris pada periode terpilih (strictly scoped per tenant)
        $tenantId = current_tenant_id();
        $topSoldRows = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->where('transactions.tenant_id', $tenantId)
            ->where('transaction_details.tenant_id', $tenantId)
            ->where('transactions.status', 'completed')
            ->where(function ($q) {
                $q->where('transactions.order_source', '!=', 'self_order')
                  ->orWhere('transactions.payment_status', 'paid');
            })
            ->whereBetween('transactions.created_at', [$window['currentStart'], $window['currentEnd']])
            ->select('transaction_details.product_id', DB::raw('SUM(transaction_details.quantity) as total_sold'))
            ->groupBy('transaction_details.product_id')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        $productIds = $topSoldRows->pluck('product_id')->all();
        $productsMap = Product::with('category')->whereIn('id', $productIds)->get()->keyBy('id');

        $this->topProducts = $topSoldRows->map(function ($row) use ($productsMap) {
            $product = $productsMap->get($row->product_id);
            if (!$product) {
                return null;
            }
            $product->total_sold = (int) $row->total_sold;
            return $product;
        })->filter()->values();

        $this->paymentMethodStats = $this->applyCompletedScope(
            Transaction::whereBetween('transactions.created_at', [$window['currentStart'], $window['currentEnd']])
        )
            ->select('transactions.payment_method', DB::raw('COUNT(*) as count'))
            ->groupBy('transactions.payment_method')
            ->orderByDesc('count')
            ->get()
            ->toArray();
    }

    private function calculateGrowth($current, $previous)
    {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }

    public function render()
    {
        $this->loadDashboardData();

        $chartLabels = [];
        $chartData = [];

        if ($this->period === 'month') {
            $window = $this->resolvePeriodWindows();
            $start = $window['currentStart']->copy()->startOfDay();
            $endDay = $window['currentEnd']->copy()->startOfDay();
            $daysCount = $start->diffInDays($endDay) + 1;

            $dailyTotals = $this->applyCompletedScope(
                Transaction::whereBetween('transactions.created_at', [$window['currentStart'], $window['currentEnd']])
            )
                ->select(DB::raw('DATE(transactions.created_at) as day'), DB::raw('SUM(transactions.total) as total'))
                ->groupBy('day')
                ->pluck('total', 'day');

            for ($d = 0; $d < $daysCount; $d++) {
                $date = $start->copy()->addDays($d);
                $chartLabels[] = $daysCount > 14
                    ? $date->format('d')
                    : $date->translatedFormat('d M');
                $chartData[] = (float) ($dailyTotals[$date->format('Y-m-d')] ?? 0);
            }
        } else {
            $start = now()->subDays(6)->startOfDay();
            $end = now()->endOfDay();
            $dailyTotals = $this->applyCompletedScope(
                Transaction::whereBetween('transactions.created_at', [$start, $end])
            )
                ->select(DB::raw('DATE(transactions.created_at) as day'), DB::raw('SUM(transactions.total) as total'))
                ->groupBy('day')
                ->pluck('total', 'day');

            for ($i = 6; $i >= 0; $i--) {
                $date = now()->subDays($i);
                $chartLabels[] = $date->translatedFormat('D, d M');
                $chartData[] = (float) ($dailyTotals[$date->format('Y-m-d')] ?? 0);
            }
        }

        $onboardingSteps = $this->buildOnboardingSteps();
        $onboardingCompleted = collect($onboardingSteps)->where('done', true)->count();
        $onboardingTotal = count($onboardingSteps);

        return view('livewire.dashboard', [
            'chartLabels' => $chartLabels,
            'chartData' => $chartData,
            'onboardingSteps' => $onboardingSteps,
            'onboardingCompleted' => $onboardingCompleted,
            'onboardingTotal' => $onboardingTotal,
        ]);
    }

    private function buildOnboardingSteps(): array
    {
        $tenant = current_tenant();
        if (! $tenant) {
            return [];
        }

        $setting = Setting::first();
        $hasStoreProfile = filled($setting?->shop_name) && filled($setting?->address) && $setting->address !== '-';
        $hasProduct = Product::query()->exists();
        $hasCashier = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('role', 'cashier')
            ->exists();
        $tenantUserIds = User::query()
            ->where('tenant_id', $tenant->id)
            ->pluck('id');
        $hasLoggedInPosApp = DB::table('personal_access_tokens')
            ->where('tokenable_type', User::class)
            ->whereIn('tokenable_id', $tenantUserIds)
            ->exists();
        $hasTransaction = Transaction::query()->where('status', 'completed')->exists();
        $hasConnectedPosApp = $hasLoggedInPosApp || $hasTransaction;

        $steps = [
            [
                'key' => 'store',
                'title' => 'Lengkapi Identitas & Struk Outlet',
                'desc' => 'Atur nama outlet, alamat, dan logo struk thermal.',
                'done' => $hasStoreProfile,
                'url' => route('settings.index'),
                'cta' => 'Atur Toko',
            ],
            [
                'key' => 'product',
                'title' => 'Tambahkan Menu Pertama',
                'desc' => 'Buat kategori lalu input daftar menu dan harga jual.',
                'done' => $hasProduct,
                'url' => route('products.index'),
                'cta' => 'Tambah Menu',
            ],
            [
                'key' => 'cashier',
                'title' => 'Buat Akun & PIN Kasir',
                'desc' => 'Tambahkan akun staf kasir dan PIN 6 digit untuk login di tablet.',
                'done' => $hasCashier,
                'url' => route('users.index'),
                'cta' => 'Tambah Kasir',
            ],
        ];

        if ($tenant->hasFeature('inventory_hpp')) {
            $hasIngredient = Ingredient::query()->exists();
            $steps[] = [
                'key' => 'hpp',
                'title' => 'Input Bahan Baku & Resep HPP',
                'desc' => 'Input bahan baku & harga beli dulu, lalu hubungkan ke resep di Menu Produk.',
                'done' => $hasIngredient,
                'url' => route('ingredients.index'),
                'cta' => 'Atur Bahan',
            ];
        }

        $steps[] = [
            'key' => 'pos_app',
            'title' => 'Hubungkan Apps Kasir Android',
            'desc' => 'Scan QR APK di Pengaturan Toko, masukkan Kode Outlet, lalu login PIN kasir di tablet.',
            'done' => $hasConnectedPosApp,
            'url' => route('settings.index'),
            'cta' => 'Lihat QR APK',
        ];

        return $steps;
    }
}