<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Subscription;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Tagihan & Pembayaran')]
class SubscriptionManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function approve(int $subscriptionId): void
    {
        $subscription = Subscription::query()
            ->with(['tenant', 'plan'])
            ->where('status', 'pending')
            ->findOrFail($subscriptionId);

        $tenant = $subscription->tenant;
        $days = $subscription->billing_cycle === 'yearly' ? 365 : 30;
        $baseDate = $tenant->expires_at && $tenant->expires_at->isFuture()
            ? $tenant->expires_at
            : now();
        $newEndsAt = $baseDate->copy()->addDays($days);

        DB::transaction(function () use ($subscription, $tenant, $baseDate, $newEndsAt): void {
            $subscription->update([
                'status' => 'paid',
                'starts_at' => $baseDate,
                'ends_at' => $newEndsAt,
                'paid_at' => now(),
            ]);

            $tenant->update([
                'plan_id' => $subscription->plan_id,
                'status' => 'active',
                'expires_at' => $newEndsAt,
            ]);
        });

        session()->flash('status', "Pembayaran {$subscription->invoice_number} ({$tenant->name}) dikonfirmasi lunas.");
    }

    public function reject(int $subscriptionId): void
    {
        $subscription = Subscription::query()
            ->where('status', 'pending')
            ->findOrFail($subscriptionId);

        $subscription->update(['status' => 'cancelled']);
        session()->flash('status', "Invoice {$subscription->invoice_number} ditolak.");
    }

    public function render(): View
    {
        $subscriptions = Subscription::query()
            ->with(['tenant', 'plan'])
            ->when($this->search !== '', function ($query) {
                $query->where('invoice_number', 'like', "%{$this->search}%")
                    ->orWhereHas('tenant', fn ($q) => $q->where('name', 'like', "%{$this->search}%"));
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest()
            ->paginate(15);

        $counts = [
            'all' => Subscription::query()->count(),
            'pending' => Subscription::query()->where('status', 'pending')->count(),
            'paid' => Subscription::query()->where('status', 'paid')->count(),
            'cancelled' => Subscription::query()->where('status', 'cancelled')->count(),
        ];

        $totalRevenue = (float) Subscription::query()->where('status', 'paid')->sum('amount');

        return view('livewire.super-admin.subscription-manager', compact('subscriptions', 'counts', 'totalRevenue'));
    }
}
