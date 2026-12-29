<?php

namespace App\Livewire\Transactions;

use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Riwayat Transaksi')]
class TransactionIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $transactions = Transaction::query()
            ->with(['user', 'details'])
            ->when($this->search !== '', fn ($q) => $q->where('invoice_number', 'like', "%{$this->search}%"))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('payment_status', $this->statusFilter))
            ->latest()
            ->paginate(15);

        return view('livewire.transactions.transaction-index', compact('transactions'));
    }
}
