<?php

namespace App\Livewire\Billing;

use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Langganan & Tagihan')]
class BillingIndex extends Component
{
    public ?int $selectedPlanId = null;

    public string $billingCycle = 'monthly';

    public function mount(): void
    {
        $tenant = current_tenant();
        $this->selectedPlanId = $tenant?->plan_id ?? Plan::query()->where('slug', 'pro')->value('id');
    }

    public function selectAndCreateInvoice(int $planId): void
    {
        $this->selectedPlanId = $planId;
        $this->createInvoice();
    }

    public function createInvoice(): void
    {
        $tenant = current_tenant();

        $this->validate([
            'selectedPlanId' => ['required', 'exists:plans,id'],
            'billingCycle' => ['required', 'in:monthly,yearly'],
        ]);

        $plan = Plan::query()->findOrFail($this->selectedPlanId);

        $currentPlan = $tenant?->plan;
        if ($tenant && $tenant->isActive() && $currentPlan && (float) $plan->price_monthly < (float) $currentPlan->price_monthly) {
            session()->flash('error', "Tidak dapat downgrade ke paket {$plan->name} selama paket {$currentPlan->name} masih aktif.");
            return;
        }

        $amount = $this->billingCycle === 'yearly' && $plan->price_yearly
            ? (float) $plan->price_yearly
            : (float) $plan->price_monthly;

        $invoiceNumber = 'SUB-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));

        Subscription::query()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'invoice_number' => $invoiceNumber,
            'amount' => $amount,
            'billing_cycle' => $this->billingCycle,
            'status' => 'pending',
            'payment_method' => 'bank_transfer',
        ]);

        session()->flash('status', "Invoice {$invoiceNumber} berhasil dibuat. Silakan lakukan transfer dan konfirmasi ke admin.");
    }

    public function cancelInvoice(int $subscriptionId): void
    {
        $subscription = Subscription::query()
            ->where('tenant_id', current_tenant_id())
            ->where('status', 'pending')
            ->findOrFail($subscriptionId);

        $subscription->update(['status' => 'cancelled']);
        session()->flash('status', "Invoice {$subscription->invoice_number} dibatalkan.");
    }

    public function render(): View
    {
        $tenant = current_tenant()?->load('plan');
        $plans = Plan::query()->where('is_active', true)->orderBy('price_monthly')->get();
        $subscriptions = Subscription::query()
            ->with('plan')
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->get();

        $pendingSubscription = $subscriptions->firstWhere('status', 'pending');
        $supportWhatsapp = PlatformSetting::supportWhatsapp();
        $supportName = PlatformSetting::getValue(PlatformSetting::KEY_SUPPORT_NAME, 'Admin TakKasirin') ?? 'Admin TakKasirin';

        return view('livewire.billing.billing-index', compact(
            'tenant',
            'plans',
            'subscriptions',
            'pendingSubscription',
            'supportWhatsapp',
            'supportName'
        ));
    }
}
