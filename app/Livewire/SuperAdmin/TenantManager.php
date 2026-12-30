<?php

namespace App\Livewire\SuperAdmin;

use App\Actions\ProvisionNewTenantAction;
use App\Mail\SubscriptionInvoicePaidMail;
use App\Mail\TenantFollowUpMail;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Kelola Tenant')]
class TenantManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $showCreateModal = false;

    public ?int $detailTenantId = null;

    public string $followUpNote = '';

    public function openDetailModal(int $tenantId): void
    {
        $this->detailTenantId = $tenantId;
        $this->followUpNote = '';
    }

    public function closeDetailModal(): void
    {
        $this->reset(['detailTenantId', 'followUpNote']);
    }

    public function sendFollowUpEmail(int $tenantId): void
    {
        $tenant = Tenant::query()->with('plan')->findOrFail($tenantId);
        $recipientEmail = $tenant->owner_email
            ?: User::query()->where('tenant_id', $tenant->id)->where('role', 'owner')->value('email');

        if (! $recipientEmail) {
            session()->flash('status', "Email owner untuk {$tenant->name} tidak ditemukan.");
            return;
        }

        try {
            Mail::to($recipientEmail)->send(new TenantFollowUpMail($tenant, trim($this->followUpNote)));
            $this->reset(['detailTenantId', 'followUpNote']);
            session()->flash('status', "Email follow-up berhasil dikirim ke {$recipientEmail} ({$tenant->name}).");
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email follow-up tenant', [
                'tenant_id' => $tenant->id,
                'email' => $recipientEmail,
                'error' => $e->getMessage(),
            ]);
            session()->flash('status', "Gagal mengirim email follow-up ke {$recipientEmail}. Cek konfigurasi SMTP.");
        }
    }

    public function buildFollowUpWaUrl(Tenant $tenant, string $customNote = ''): string
    {
        $digits = preg_replace('/\D+/', '', (string) $tenant->owner_phone);
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        $owner = $tenant->owner_name ?: 'Owner';
        $endDate = $tenant->status === 'trial' ? $tenant->trial_ends_at : $tenant->expires_at;
        $daysLeft = $endDate ? (int) now()->startOfDay()->diffInDays($endDate->copy()->startOfDay(), false) : null;

        if ($tenant->status === 'trial') {
            $sisa = ($daysLeft !== null && $daysLeft >= 0) ? " (tersisa {$daysLeft} hari lagi)" : '';
            $msg = "Halo Kak {$owner}, saya dari tim Tak Kasirin. Bagaimana pengalaman mencoba Tak Kasirin untuk {$tenant->name}{$sisa}? Kalau ada kendala setup menu, printer, atau Apps Kasir, boleh kabari ya Kak!";
        } elseif ($tenant->status === 'expired') {
            $msg = "Halo Kak {$owner}, masa aktif langganan {$tenant->name} di Tak Kasirin sudah berakhir. Data outlet tetap aman - kalau mau perpanjang biar bisa lanjut operasional, silakan kabari ya Kak!";
        } else {
            $msg = "Halo Kak {$owner}, salam dari tim Tak Kasirin! Semoga operasional {$tenant->name} lancar terus. Kalau ada kendala atau butuh bantuan, langsung chat di sini ya Kak.";
        }

        if (trim($customNote) !== '') {
            $msg .= "\n\n" . trim($customNote);
        }

        return 'https://wa.me/' . $digits . '?text=' . urlencode($msg);
    }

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
        $tenant = Tenant::query()->with('plan')->findOrFail($tenantId);
        $baseDate = $tenant->expires_at && $tenant->expires_at->isFuture()
            ? $tenant->expires_at
            : now();
        $newEndsAt = $baseDate->copy()->addDays($days);

        DB::transaction(function () use ($tenant, $baseDate, $newEndsAt): void {
            $tenant->update([
                'status' => 'active',
                'expires_at' => $newEndsAt,
            ]);

            if ($tenant->plan_id) {
                Subscription::query()->create([
                    'tenant_id' => $tenant->id,
                    'plan_id' => $tenant->plan_id,
                    'invoice_number' => 'SUB-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                    'amount' => (float) ($tenant->plan?->price_monthly ?? 0),
                    'billing_cycle' => 'monthly',
                    'status' => 'paid',
                    'starts_at' => $baseDate,
                    'ends_at' => $newEndsAt,
                    'paid_at' => now(),
                    'payment_method' => 'bank_transfer',
                ]);
            }
        });

        session()->flash('status', "Masa aktif {$tenant->name} diperpanjang {$days} hari & invoice dicatat lunas.");
    }

    public function approveSubscription(int $subscriptionId): void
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

        $subscription->refresh()->load(['tenant', 'plan']);

        $recipientEmail = $tenant->owner_email
            ?: $tenant->users()->where('role', 'owner')->value('email');

        $mailNotice = '';
        if ($recipientEmail) {
            try {
                Mail::to($recipientEmail)->send(new SubscriptionInvoicePaidMail($subscription));
                $mailNotice = " Invoice lunas telah dikirim ke {$recipientEmail}.";
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim email invoice langganan', [
                    'subscription_id' => $subscription->id,
                    'email' => $recipientEmail,
                    'error' => $e->getMessage(),
                ]);
                $mailNotice = ' (Email invoice gagal dikirim, cek log SMTP).';
            }
        }

        session()->flash('status', "Pembayaran {$subscription->invoice_number} ({$tenant->name}) dikonfirmasi lunas.{$mailNotice}");
    }

    public function rejectSubscription(int $subscriptionId): void
    {
        $subscription = Subscription::query()
            ->where('status', 'pending')
            ->findOrFail($subscriptionId);

        $subscription->update(['status' => 'cancelled']);
        session()->flash('status', "Invoice {$subscription->invoice_number} ditolak.");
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
            'active' => Tenant::query()->where('status', 'active')->count(),
            'trial' => Tenant::query()->where('status', 'trial')->count(),
            'suspended' => Tenant::query()->where('status', 'suspended')->count(),
        ];

        $pendingSubscriptions = Subscription::query()
            ->with(['tenant', 'plan'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        $detailTenant = null;
        $detailStats = ['products' => 0, 'users' => 0];
        if ($this->detailTenantId) {
            $detailTenant = Tenant::query()->with('plan')->find($this->detailTenantId);
            if ($detailTenant) {
                $detailStats = [
                    'products' => Product::withoutGlobalScopes()->where('tenant_id', $detailTenant->id)->count(),
                    'users' => User::query()->where('tenant_id', $detailTenant->id)->count(),
                ];
            }
        }

        return view('livewire.super-admin.tenant-manager', compact('tenants', 'plans', 'stats', 'pendingSubscriptions', 'detailTenant', 'detailStats'));
    }
}
