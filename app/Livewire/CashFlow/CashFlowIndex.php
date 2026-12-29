<?php

namespace App\Livewire\CashFlow;

use App\Models\CashMovement;
use App\Models\ExpenseCategory;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Arus Kas - Cemara Sore')]
class CashFlowIndex extends Component
{
    use WithPagination, WithFileUploads;

    // Filters
    public string $period = 'month'; // today | 7days | month | all | custom
    public string $startDate = '';
    public string $endDate = '';
    public string $typeFilter = 'all';     // all | in | out
    public string $sourceFilter = 'all';   // all | drawer | petty_cash | bank
    public string $categoryFilter = '';
    public string $search = '';

    // Add Cash Movement Modal
    public bool $showFormModal = false;
    public string $formType = 'out'; // out | in
    public string $formSource = 'petty_cash'; // petty_cash | bank
    public $formCategoryId = '';
    public string $formAmount = '';
    public string $formDate = '';
    public string $formNotes = '';
    public $formReceipt = null;

    // Manage Categories Modal
    public bool $showCategoryModal = false;
    public string $newCategoryName = '';
    public string $newCategoryType = 'expense'; // expense | cash_in | both

    // Receipt Lightbox
    public ?string $previewReceiptUrl = null;
    public ?string $previewReceiptTitle = null;

    public function mount(): void
    {
        $this->ensureAuthorized();
        $this->applyPeriodDates();
        $this->formDate = now()->format('Y-m-d\TH:i');
    }

    protected function ensureAuthorized(): void
    {
        $role = auth()->user()?->role;
        if (!in_array($role, ['admin', 'owner', 'supervisor'], true)) {
            abort(403, 'Akses ditolak.');
        }
    }

    protected function isAdminOrOwner(): bool
    {
        return in_array(auth()->user()?->role, ['admin', 'owner'], true);
    }

    public function updatedPeriod(): void
    {
        $this->applyPeriodDates();
        $this->resetPage();
    }

    public function updatedTypeFilter(): void { $this->resetPage(); }
    public function updatedSourceFilter(): void { $this->resetPage(); }
    public function updatedCategoryFilter(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStartDate(): void { $this->period = 'custom'; $this->resetPage(); }
    public function updatedEndDate(): void { $this->period = 'custom'; $this->resetPage(); }

    protected function applyPeriodDates(): void
    {
        $today = now();
        if ($this->period === 'today') {
            $this->startDate = $today->toDateString();
            $this->endDate = $today->toDateString();
        } elseif ($this->period === '7days') {
            $this->startDate = $today->copy()->subDays(6)->toDateString();
            $this->endDate = $today->toDateString();
        } elseif ($this->period === 'month') {
            $this->startDate = $today->copy()->startOfMonth()->toDateString();
            $this->endDate = $today->toDateString();
        } elseif ($this->period === 'all') {
            $this->startDate = '';
            $this->endDate = '';
        }
    }

    public function openFormModal(string $defaultType = 'out'): void
    {
        $this->ensureAuthorized();
        $this->resetValidation();
        $this->formType = in_array($defaultType, ['in', 'out'], true) ? $defaultType : 'out';
        $this->formSource = 'petty_cash';
        $this->formCategoryId = '';
        $this->formAmount = '';
        $this->formDate = now()->format('Y-m-d\TH:i');
        $this->formNotes = '';
        $this->formReceipt = null;
        $this->showFormModal = true;
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->formReceipt = null;
    }

    public function saveMovement(): void
    {
        $this->ensureAuthorized();

        $cleanAmount = (float) preg_replace('/[^\d]/', '', $this->formAmount);
        $this->formAmount = $cleanAmount > 0 ? (string) $cleanAmount : '';

        $this->validate([
            'formType' => 'required|in:in,out',
            'formSource' => 'required|in:petty_cash,bank',
            'formCategoryId' => 'nullable|integer|exists:expense_categories,id',
            'formAmount' => 'required|numeric|min:100',
            'formDate' => 'required|date',
            'formNotes' => 'required|string|max:500',
            'formReceipt' => 'nullable|image|max:5120',
        ], [
            'formAmount.required' => 'Nominal wajib diisi.',
            'formAmount.min' => 'Nominal minimal Rp 100.',
            'formNotes.required' => 'Keterangan wajib diisi.',
            'formReceipt.image' => 'Bukti harus berupa gambar (JPG/PNG/WEBP).',
            'formReceipt.max' => 'Ukuran foto bukti maksimal 5MB.',
        ]);

        $category = $this->formCategoryId ? ExpenseCategory::find((int) $this->formCategoryId) : null;
        $receiptPath = null;
        if ($this->formReceipt) {
            $receiptPath = $this->formReceipt->store('cash-receipts', 'public');
        }

        $movement = CashMovement::create([
            'user_id' => auth()->id(),
            'shift_id' => null,
            'category_id' => $category?->id,
            'category_name' => $category?->name ?? ($this->formType === 'in' ? 'Pemasukan Umum' : 'Pengeluaran Umum'),
            'type' => $this->formType,
            'source' => $this->formSource,
            'amount' => $cleanAmount,
            'notes' => trim($this->formNotes),
            'receipt_image' => $receiptPath,
            'movement_date' => Carbon::parse($this->formDate),
        ]);

        Log::info('[CASH_FLOW] Movement created via Web', [
            'movement_id' => $movement->id,
            'user_id' => auth()->id(),
            'type' => $movement->type,
            'amount' => $movement->amount,
        ]);

        $this->closeFormModal();
        session()->flash('success', 'Catatan arus kas berhasil disimpan.');
    }

    public function deleteMovement(int $id): void
    {
        if (!$this->isAdminOrOwner()) {
            session()->flash('error', 'Hanya Admin/Owner yang dapat menghapus catatan arus kas.');
            return;
        }

        DB::transaction(function () use ($id) {
            $movement = CashMovement::with('shift')->find($id);
            if (!$movement) {
                return;
            }
            $shift = $movement->shift;
            $movement->delete();

            if ($shift) {
                $shift->recalculateTotals();
            }

            Log::info('[SECURITY_AUDIT] Cash movement deleted via Web', [
                'movement_id' => $id,
                'deleted_by' => auth()->id(),
            ]);
        });

        session()->flash('success', 'Catatan arus kas berhasil dihapus.');
    }

    public function openCategoryModal(): void
    {
        $this->ensureAuthorized();
        $this->resetValidation();
        $this->newCategoryName = '';
        $this->newCategoryType = 'expense';
        $this->showCategoryModal = true;
    }

    public function addCategory(): void
    {
        $this->ensureAuthorized();
        $this->validate([
            'newCategoryName' => 'required|string|min:2|max:80',
            'newCategoryType' => 'required|in:expense,cash_in,both',
        ], [
            'newCategoryName.required' => 'Nama kategori wajib diisi.',
        ]);

        ExpenseCategory::create([
            'name' => trim($this->newCategoryName),
            'type' => $this->newCategoryType,
            'is_active' => true,
            'is_default' => false,
            'created_by' => auth()->id(),
        ]);

        $this->newCategoryName = '';
        session()->flash('success', 'Kategori arus kas berhasil ditambahkan.');
    }

    public function toggleCategory(int $id): void
    {
        $this->ensureAuthorized();
        $cat = ExpenseCategory::find($id);
        if ($cat) {
            $cat->update(['is_active' => !$cat->is_active]);
        }
    }

    public function deleteCategory(int $id): void
    {
        $this->ensureAuthorized();
        $cat = ExpenseCategory::withCount('cashMovements')->find($id);
        if (!$cat) {
            return;
        }
        if ($cat->cash_movements_count > 0) {
            session()->flash('error', "Kategori '{$cat->name}' sudah digunakan di {$cat->cash_movements_count} catatan, cukup nonaktifkan saja.");
            return;
        }
        $cat->delete();
        session()->flash('success', "Kategori '{$cat->name}' berhasil dihapus.");
    }

    public function openReceiptPreview(string $url, string $title): void
    {
        $this->previewReceiptUrl = $url;
        $this->previewReceiptTitle = $title;
    }

    public function closeReceiptPreview(): void
    {
        $this->previewReceiptUrl = null;
        $this->previewReceiptTitle = null;
    }

    public function render()
    {
        $baseQuery = CashMovement::query()->with(['user:id,name,role', 'category:id,name', 'shift:id,start_time']);

        if ($this->startDate !== '') {
            $baseQuery->where('movement_date', '>=', $this->startDate . ' 00:00:00');
        }
        if ($this->endDate !== '') {
            $baseQuery->where('movement_date', '<=', $this->endDate . ' 23:59:59');
        }
        if ($this->typeFilter !== 'all') {
            $baseQuery->where('type', $this->typeFilter);
        }
        if ($this->sourceFilter !== 'all') {
            $baseQuery->where('source', $this->sourceFilter);
        }
        if ($this->categoryFilter !== '') {
            $baseQuery->where('category_id', (int) $this->categoryFilter);
        }
        if (trim($this->search) !== '') {
            $q = trim($this->search);
            $baseQuery->where(function ($sub) use ($q) {
                $sub->where('notes', 'like', "%{$q}%")
                    ->orWhere('movement_number', 'like', "%{$q}%")
                    ->orWhere('category_name', 'like', "%{$q}%");
            });
        }

        // KPI Summary (SQL aggregate on filtered cash_movements)
        $summary = (clone $baseQuery)->selectRaw("
            COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) as manual_in,
            COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) as total_out,
            COALESCE(SUM(CASE WHEN type = 'out' AND source = 'drawer' THEN amount ELSE 0 END), 0) as drawer_out,
            COALESCE(SUM(CASE WHEN type = 'out' AND source != 'drawer' THEN amount ELSE 0 END), 0) as general_out,
            COUNT(*) as total_count,
            SUM(CASE WHEN source = 'drawer' THEN 1 ELSE 0 END) as drawer_count,
            SUM(CASE WHEN source != 'drawer' THEN 1 ELSE 0 END) as general_count
        ")->first();

        // Omzet Penjualan POS (completed) pada periode tanggal yang sama (memakai composite index status + created_at)
        $posQuery = Transaction::where('status', 'completed');
        if ($this->startDate !== '') {
            $posQuery->where('created_at', '>=', $this->startDate . ' 00:00:00');
        }
        if ($this->endDate !== '') {
            $posQuery->where('created_at', '<=', $this->endDate . ' 23:59:59');
        }
        $posSalesIn = (float) ($posQuery->sum('total') ?? 0);

        $manualCashIn = (float) ($summary->manual_in ?? 0);
        $totalIn = $posSalesIn + $manualCashIn;
        $drawerOut = (float) ($summary->drawer_out ?? 0);
        $generalOut = (float) ($summary->general_out ?? 0);
        $totalOut = (float) ($summary->total_out ?? 0);
        $netCashFlow = $totalIn - $totalOut;

        $movements = $baseQuery->orderByDesc('movement_date')->orderByDesc('id')->paginate(15);
        $categories = ExpenseCategory::orderBy('name')->get();
        $formCategories = $categories->filter(function ($c) {
            if (!$c->is_active) {
                return false;
            }
            return $this->formType === 'in'
                ? in_array($c->type, ['cash_in', 'both'], true)
                : in_array($c->type, ['expense', 'both'], true);
        });

        return view('livewire.cash-flow.cash-flow-index', [
            'movements' => $movements,
            'categories' => $categories,
            'formCategories' => $formCategories,
            'posSalesIn' => $posSalesIn,
            'manualCashIn' => $manualCashIn,
            'totalIn' => $totalIn,
            'drawerOut' => $drawerOut,
            'generalOut' => $generalOut,
            'totalOut' => $totalOut,
            'netCashFlow' => $netCashFlow,
            'totalCount' => (int) ($summary->total_count ?? 0),
            'drawerCount' => (int) ($summary->drawer_count ?? 0),
            'generalCount' => (int) ($summary->general_count ?? 0),
            'canDelete' => $this->isAdminOrOwner(),
        ]);
    }
}
