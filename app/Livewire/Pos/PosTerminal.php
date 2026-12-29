<?php

namespace App\Livewire\Pos;

use App\Models\CashierShift;
use App\Models\Category;
use App\Models\Product;
use App\Services\CheckoutService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Kasir POS')]
class PosTerminal extends Component
{
    public ?int $selectedCategoryId = null;

    public string $search = '';

    /** @var array<int, array{product_id: int, name: string, price: float, qty: int}> */
    public array $cart = [];

    public string $orderType = 'dine_in';

    public string $paymentMethod = 'cash';

    public ?string $tableNumber = null;

    public function addToCart(int $productId): void
    {
        $product = Product::query()->where('is_active', true)->findOrFail($productId);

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

    public function checkout(CheckoutService $checkoutService): void
    {
        if (empty($this->cart)) {
            return;
        }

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
            ],
        );

        $this->cart = [];
        $this->tableNumber = null;
        session()->flash('status', "Transaksi {$transaction->invoice_number} berhasil (Rp ".number_format((float) $transaction->total_amount, 0, ',', '.').').');
    }

    public function render(): View
    {
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();

        $products = Product::query()
            ->where('is_active', true)
            ->when($this->selectedCategoryId, fn ($q) => $q->where('category_id', $this->selectedCategoryId))
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->get();

        $subtotal = collect($this->cart)->sum(fn ($item) => $item['price'] * $item['qty']);

        return view('livewire.pos.pos-terminal', compact('categories', 'products', 'subtotal'));
    }
}
