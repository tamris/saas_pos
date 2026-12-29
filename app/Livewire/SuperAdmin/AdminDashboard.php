<?php

namespace App\Livewire\SuperAdmin;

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

        $activeTenants = Tenant::query()->where('status', 'active')->count();
        $trialTenants = Tenant::query()->where('status', 'trial')->count();
        $pendingInvoices = Subscription::query()->where('status', 'pending')->count();

        $expiringSoon = Tenant::query()
            ->with('plan')
            ->whereIn('status', ['active', 'trial'])
            ->where(function ($q) {
                $q->whereBetween('expires_at', [now(), now()->addDays(7)])
                    ->orWhereBetween('trial_ends_at', [now(), now()->addDays(7)]);
            })
            ->orderBy('expires_at')
            ->limit(6)
            ->get();

        $recentTenants = Tenant::query()
            ->with('plan')
            ->latest()
            ->limit(6)
            ->get();

        return view('livewire.super-admin.admin-dashboard', compact(
            'monthRevenue',
            'activeTenants',
            'trialTenants',
            'pendingInvoices',
            'expiringSoon',
            'recentTenants',
        ));
    }
}
