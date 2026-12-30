<?php

namespace App\Livewire\SuperAdmin;

use App\Mail\SubscriptionInvoicePaidMail;
use App\Models\PlatformBankAccount;
use App\Models\Subscription;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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

    // Bank Account CRUD state
    public bool $showBankModal = false;
    public ?int $editingBankId = null;
    public string $bank_name = '';
    public string $account_number = '';
    public string $account_name = '';
    public bool $bank_is_active = true;
    public ?int $deletingBankId = null;
    public string $deletingBankLabel = '';

    public function openCreateBank(): void
    {
        $this->reset(['editingBankId', 'bank_name', 'account_number', 'account_name']);
        $this->bank_is_active = true;
        $this->showBankModal = true;
    }

    public function openEditBank(int $id): void
    {
        $bank = PlatformBankAccount::findOrFail($id);
        $this->editingBankId = $bank->id;
        $this->bank_name = $bank->bank_name;
        $this->account_number = $bank->account_number;
        $this->account_name = $bank->account_name;
        $this->bank_is_active = $bank->is_active;
        $this->showBankModal = true;
    }

    public function saveBank(): void
    {
        $this->validate([
            'bank_name' => 'required|string|max:60',
            'account_number' => 'required|string|max:60',
            'account_name' => 'required|string|max:120',
            'bank_is_active' => 'boolean',
        ], [
            'bank_name.required' => 'Nama bank wajib diisi (contoh: BCA, Mandiri, BRI).',
            'account_number.required' => 'Nomor rekening wajib diisi.',
            'account_name.required' => 'Nama pemilik rekening wajib diisi.',
        ]);

        $bank = $this->editingBankId
            ? PlatformBankAccount::findOrFail($this->editingBankId)
            : new PlatformBankAccount();

        $bank->fill([
            'bank_name' => trim($this->bank_name),
            'account_number' => trim($this->account_number),
            'account_name' => trim($this->account_name),
            'is_active' => $this->bank_is_active,
        ]);
        $bank->save();

        $this->showBankModal = false;
        session()->flash('status', "Rekening {$bank->bank_name} ({$bank->account_number}) berhasil disimpan.");
    }

    public function toggleBankActive(int $id): void
    {
        $bank = PlatformBankAccount::findOrFail($id);
        $bank->update(['is_active' => !$bank->is_active]);
    }

    public function confirmDeleteBank(int $id): void
    {
        $bank = PlatformBankAccount::findOrFail($id);
        $this->deletingBankId = $bank->id;
        $this->deletingBankLabel = "{$bank->bank_name} - {$bank->account_number}";
    }

    public function cancelDeleteBank(): void
    {
        $this->reset(['deletingBankId', 'deletingBankLabel']);
    }

    public function deleteBank(): void
    {
        if (!$this->deletingBankId) {
            return;
        }
        $bank = PlatformBankAccount::findOrFail($this->deletingBankId);
        $label = "{$bank->bank_name} ({$bank->account_number})";
        $bank->delete();
        $this->reset(['deletingBankId', 'deletingBankLabel']);
        session()->flash('status', "Rekening {$label} berhasil dihapus.");
    }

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
        $bankAccounts = PlatformBankAccount::query()->orderBy('sort_order')->orderBy('id')->get();

        return view('livewire.super-admin.subscription-manager', compact('subscriptions', 'counts', 'totalRevenue', 'bankAccounts'));
    }
}
