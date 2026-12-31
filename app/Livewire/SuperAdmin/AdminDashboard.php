<?php

namespace App\Livewire\SuperAdmin;

use App\Models\AppRelease;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Dashboard SaaS')]
class AdminDashboard extends Component
{
    public function render(): View
    {
        $monthRevenue = (float) Subscription::query()
            ->where('status', 'paid')
            ->where('paid_at', '>=', now()->startOfMonth())
            ->sum('amount');

        $totalRevenue = (float) Subscription::query()
            ->where('status', 'paid')
            ->sum('amount');

        $totalTenants = Tenant::query()->count();
        $activeTenants = Tenant::query()->where('status', 'active')->count();
        $trialTenants = Tenant::query()->where('status', 'trial')->count();
        $suspendedTenants = Tenant::query()->where('status', 'suspended')->count();

        $pendingInvoices = Subscription::query()->where('status', 'pending')->count();
        $pendingAmount = (float) Subscription::query()->where('status', 'pending')->sum('amount');
        $totalApkDownloads = (int) AppRelease::query()->sum('download_count');

        // 6-month revenue trend (real paid subscriptions)
        $chartLabels = [];
        $chartValues = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->startOfMonth()->subMonths($i);
            $chartLabels[] = $month->translatedFormat('M Y');
            $chartValues[] = (float) Subscription::query()
                ->where('status', 'paid')
                ->whereBetween('paid_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->sum('amount');
        }

        // Plan distribution
        $plans = Plan::query()->orderBy('price_monthly')->get();
        $planBreakdown = $plans->map(function ($plan) use ($totalTenants) {
            $count = Tenant::query()->where('plan_id', $plan->id)->count();
            $pct = $totalTenants > 0 ? round(($count / $totalTenants) * 100) : 0;

            return [
                'name' => $plan->name,
                'slug' => $plan->slug,
                'count' => $count,
                'pct' => $pct,
            ];
        });

        $expiringSoon = Tenant::query()
            ->with('plan')
            ->whereIn('status', ['active', 'trial'])
            ->where(function ($q) {
                $q->whereBetween('expires_at', [now(), now()->addDays(7)])
                    ->orWhereBetween('trial_ends_at', [now(), now()->addDays(7)]);
            })
            ->orderBy('expires_at')
            ->limit(5)
            ->get();

        $recentInvoices = Subscription::query()
            ->with(['tenant', 'plan'])
            ->latest()
            ->limit(5)
            ->get();

        $recentTenants = Tenant::query()
            ->with('plan')
            ->latest()
            ->limit(5)
            ->get();

        return view('livewire.super-admin.admin-dashboard', compact(
            'monthRevenue',
            'totalRevenue',
            'totalTenants',
            'activeTenants',
            'trialTenants',
            'suspendedTenants',
            'pendingInvoices',
            'pendingAmount',
            'totalApkDownloads',
            'chartLabels',
            'chartValues',
            'planBreakdown',
            'expiringSoon',
            'recentInvoices',
            'recentTenants',
        ));
    }
}
