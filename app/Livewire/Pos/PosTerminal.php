<?php

namespace App\Livewire\Pos;

use App\Models\CashierShift;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Services\CheckoutService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Kasir POS')]
class PosTerminal extends Component
{
    public string $selectedCategory = '';

    public string $search = '';

    /** @var array<int, array{product_id: int, name: string, price: float, qty: int}> */
    public array $cart = [];

    public string $orderType = 'dine_in';

    public string $paymentMethod = 'cash';

    public ?string $tableNumber = null;

    public float $discount = 0;

    public function selectCategory(string $categoryId): void
    {
        $this->selectedCategory = $categoryId;
    }

    public function clearSearch(): void
    {
        $this->search = '';
    }

    public function getCartQuantity(int $productId): int
    {
        return $this->cart[$productId]['qty'] ?? 0;
    }

    public function addToCart(int $productId): void
    {
        $product = Product::query()->where('is_active', true)->find($productId);
        if (! $product) {
            return;
        }

        if (isset($this->cart[$product->id])) {
            $this->cart[$product->id]['qty']++;
        } else {
            $this->cart[$product->id] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => (float) $product->price,
                'qty' => 1,
            ];
        }
    }

    public function updateQty(int $productId, int $delta): void
    {
        if (! isset($this->cart[$productId])) {
            return;
        }

        $this->cart[$productId]['qty'] += $delta;

        if ($this->cart[$productId]['qty'] <= 0) {
            unset($this->cart[$productId]);
        }
    }

    public function removeFromCart(int $productId): void
    {
        unset($this->cart[$productId]);
    }

    public function resetCart(): void
    {
        $this->cart = [];
        $this->discount = 0;
        $this->tableNumber = null;
    }

    public function checkout(CheckoutService $checkoutService): void
    {
        if (empty($this->cart)) {
            return;
        }

        $subtotal = collect($this->cart)->sum(fn ($item) => $item['price'] * $item['qty']);
        $discountAmount = round($subtotal * (min(100, max(0, $this->discount)) / 100), 2);

        $openShift = CashierShift::query()
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $transaction = $checkoutService->checkout(
            items: array_values($this->cart),
            meta: [
                'cashier_shift_id' => $openShift?->id,
                'user_id' => auth()->id(),
                'order_source' => 'pos',
                'order_type' => $this->orderType,
                'table_number' => $this->tableNumber,
                'payment_method' => $this->paymentMethod,
                'payment_status' => 'paid',
                'discount_amount' => $discountAmount,
            ],
        );

        $this->resetCart();
        session()->flash('status', "Transaksi {$transaction->invoice_number} berhasil (Rp ".number_format((float) $transaction->total_amount, 0, ',', '.').').');
    }

    public function render(): View
    {
        $activeShift = CashierShift::query()
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $setting = Setting::query()->first();

        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->when($this->selectedCategory !== '', fn ($q) => $q->where('category_id', $this->selectedCategory))
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $subtotal = collect($this->cart)->sum(fn ($item) => $item['price'] * $item['qty']);
        $discountPercent = min(100, max(0, (float) $this->discount));
        $discountAmount = round($subtotal * ($discountPercent / 100), 2);
        $taxableBase = max(0, $subtotal - $discountAmount);
        $taxRate = ($setting && $setting->tax_enabled) ? (float) $setting->tax_rate : 0.0;
        $taxAmount = $taxRate > 0 ? round($taxableBase * ($taxRate / 100), 2) : 0.0;
        $takeawayFee = ($this->orderType === 'takeaway' && $setting) ? (float) $setting->takeaway_fee : 0.0;
        $total = round($taxableBase + $taxAmount + $takeawayFee, 2);

        return view('livewire.pos.pos-terminal', compact(
            'activeShift',
            'categories',
            'products',
            'subtotal',
            'discountAmount',
            'taxRate',
            'taxAmount',
            'takeawayFee',
            'total',
        ));
    }
}
