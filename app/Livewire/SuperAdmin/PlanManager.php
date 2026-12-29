<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Plan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Paket & Harga')]
class PlanManager extends Component
{
    public bool $showEditModal = false;

    public ?int $editingPlanId = null;

    public string $name = '';

    public float $price_monthly = 0;

    public ?float $price_yearly = null;

    public int $max_users = 2;

    public ?int $max_products = null;

    public bool $feature_inventory_hpp = false;

    public bool $feature_loyalty = false;

    public bool $feature_telegram = false;

    public function editPlan(int $planId): void
    {
        $plan = Plan::query()->findOrFail($planId);
        $this->editingPlanId = $plan->id;
        $this->name = $plan->name;
        $this->price_monthly = (float) $plan->price_monthly;
        $this->price_yearly = $plan->price_yearly !== null ? (float) $plan->price_yearly : null;
        $this->max_users = (int) $plan->max_users;
        $this->max_products = $plan->max_products !== null ? (int) $plan->max_products : null;
        $this->feature_inventory_hpp = $plan->hasFeature('inventory_hpp');
        $this->feature_loyalty = $plan->hasFeature('loyalty');
        $this->feature_telegram = $plan->hasFeature('telegram');
        $this->showEditModal = true;
    }

    public function savePlan(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:60'],
            'price_monthly' => ['required', 'numeric', 'min:0'],
            'price_yearly' => ['nullable', 'numeric', 'min:0'],
            'max_users' => ['required', 'integer', 'min:1'],
            'max_products' => ['nullable', 'integer', 'min:1'],
        ]);

        $plan = Plan::query()->findOrFail($this->editingPlanId);
        $features = $plan->features ?? [];
        $features['inventory_hpp'] = $this->feature_inventory_hpp;
        $features['loyalty'] = $this->feature_loyalty;
        $features['telegram'] = $this->feature_telegram;

        $plan->update([
            'name' => $this->name,
            'price_monthly' => $this->price_monthly,
            'price_yearly' => $this->price_yearly ?: null,
            'max_users' => $this->max_users,
            'max_products' => $this->max_products ?: null,
            'features' => $features,
        ]);

        $this->showEditModal = false;
        session()->flash('status', "Paket {$plan->name} berhasil diperbarui.");
    }

    public function render(): View
    {
        $plans = Plan::query()->withCount('tenants')->orderBy('price_monthly')->get();

        return view('livewire.super-admin.plan-manager', compact('plans'));
    }
}
