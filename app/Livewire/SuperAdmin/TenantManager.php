<?php

namespace App\Livewire\SuperAdmin;

use App\Actions\ProvisionNewTenantAction;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Super Admin — Kelola Tenant')]
class TenantManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $showCreateModal = false;

    public string $shop_name = '';

    public string $owner_name = '';

    public string $owner_email = '';

    public string $owner_phone = '';

    public string $password = '';

    public ?int $plan_id = null;

    public string $status = 'trial';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->reset(['shop_name', 'owner_name', 'owner_email', 'owner_phone', 'password']);
        $this->plan_id = Plan::query()->where('slug', 'pro')->value('id');
        $this->status = 'trial';
        $this->showCreateModal = true;
    }

    public function createTenant(ProvisionNewTenantAction $provisionAction): void
    {
        $validated = $this->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'owner_phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'status' => ['required', 'in:trial,active'],
        ]);

        $provisionAction->execute($validated);

        $this->showCreateModal = false;
        session()->flash('status', "Tenant {$validated['shop_name']} berhasil dibuat.");
    }

    public function toggleStatus(int $tenantId): void
    {
        $tenant = Tenant::query()->findOrFail($tenantId);

        if ($tenant->status === 'suspended') {
            $tenant->update([
                'status' => 'active',
                'expires_at' => $tenant->expires_at && $tenant->expires_at->isFuture()
                    ? $tenant->expires_at
                    : now()->addMonth(),
            ]);
            session()->flash('status', "Tenant {$tenant->name} diaktifkan kembali.");
        } else {
            $tenant->update(['status' => 'suspended']);
            session()->flash('status', "Tenant {$tenant->name} disuspend.");
        }
    }

    public function extendSubscription(int $tenantId, int $days = 30): void
    {
        $tenant = Tenant::query()->findOrFail($tenantId);
        $baseDate = $tenant->expires_at && $tenant->expires_at->isFuture()
            ? $tenant->expires_at
            : now();

        $tenant->update([
            'status' => 'active',
            'expires_at' => $baseDate->copy()->addDays($days),
        ]);

        session()->flash('status', "Masa aktif {$tenant->name} diperpanjang {$days} hari.");
    }

    public function render(): View
    {
        $tenants = Tenant::query()
            ->with('plan')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                        ->orWhere('slug', 'like', "%{$this->search}%")
                        ->orWhere('owner_email', 'like', "%{$this->search}%");
                });
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest()
            ->paginate(10);

        $plans = Plan::query()->where('is_active', true)->orderBy('price_monthly')->get();

        $stats = [
            'total' => Tenant::query()->count(),
            'active' => Tenant::query()->whereIn('status', ['active', 'trial'])->count(),
            'suspended' => Tenant::query()->where('status', 'suspended')->count(),
        ];

        return view('livewire.super-admin.tenant-manager', compact('tenants', 'plans', 'stats'));
    }
}
