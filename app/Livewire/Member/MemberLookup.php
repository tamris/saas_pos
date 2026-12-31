<?php

namespace App\Livewire\Member;

use App\Models\Customer;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.marketing')]
class MemberLookup extends Component
{
    #[Locked]
    public int $tenantId;

    public string $phone = '';
    public bool $searched = false;
    public ?int $customerId = null;

    public function mount(): void
    {
        $tenant = current_tenant();
        abort_unless($tenant !== null, 404);
        $this->tenantId = $tenant->id;
    }

    public function hydrate(): void
    {
        if (! current_tenant_id()) {
            $tenant = Tenant::query()->findOrFail($this->tenantId);
            app(TenantContext::class)->set($tenant);
        }
    }

    public function lookup(): void
    {
        $rateKey = 'member-lookup:' . $this->tenantId . ':' . request()->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 15)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->addError('phone', "Terlalu banyak percobaan. Silakan coba lagi dalam {$seconds} detik.");
            return;
        }
        RateLimiter::hit($rateKey, 60);

        $digits = preg_replace('/\D+/', '', $this->phone);

        if (strlen($digits) < 8) {
            $this->addError('phone', 'Masukkan nomor HP / WhatsApp yang valid (minimal 8 angka).');
            return;
        }

        $this->resetErrorBag('phone');
        $this->searched = true;

        // Normalize both 08... and 628... variants
        $variants = [$digits];
        if (str_starts_with($digits, '0')) {
            $variants[] = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '62')) {
            $variants[] = '0' . substr($digits, 2);
        }

        $customer = Customer::query()
            ->where('tenant_id', $this->tenantId)
            ->get(['id', 'phone'])
            ->first(function ($c) use ($variants) {
                $clean = preg_replace('/\D+/', '', (string) $c->phone);
                return in_array($clean, $variants, true);
            });

        $this->customerId = $customer?->id;
    }

    public function render(): View
    {
        $tenant = current_tenant() ?? Tenant::query()->findOrFail($this->tenantId);
        $setting = Setting::query()->where('tenant_id', $this->tenantId)->first();
        $loyaltyAvailable = ($tenant->hasFeature('loyalty')) && (bool) ($setting?->point_enabled ?? false);

        $customer = null;
        $recentTransactions = collect();

        if ($loyaltyAvailable && $this->customerId) {
            $customer = Customer::query()
                ->where('tenant_id', $this->tenantId)
                ->find($this->customerId);
            if ($customer) {
                $recentTransactions = Transaction::query()
                    ->where('tenant_id', $this->tenantId)
                    ->where('customer_id', $customer->id)
                    ->where('status', 'completed')
                    ->latest()
                    ->limit(5)
                    ->get(['id', 'invoice_number', 'total', 'points_earned', 'points_redeemed', 'created_at']);
            }
        }

        $shopName = $setting?->shop_name ?: ($tenant?->name ?: 'Outlet');
        $shopLogo = !empty($setting?->shop_logo) ? asset('storage/' . $setting->shop_logo) : null;
        $exchangeRate = max(1, (int) ($setting?->point_exchange_rate ?? 1000));
        $minRedeem = max(1, (int) ($setting?->point_min_redeem ?? 5));
        $spendPerPoint = max(1, (int) ($setting?->point_spend_per_point ?? 10000));

        return view('livewire.member.member-lookup', compact(
            'tenant',
            'setting',
            'loyaltyAvailable',
            'customer',
            'recentTransactions',
            'shopName',
            'shopLogo',
            'exchangeRate',
            'minRedeem',
            'spendPerPoint',
        ))->title("Cek Poin Member - {$shopName}");
    }
}
