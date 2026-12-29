<?php

namespace App\Livewire\SelfOrder;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Services\CheckoutService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.marketing')]
class MenuPage extends Component
{
    /** @var array<int, array{product_id: int, name: string, price: float, qty: int}> */
    public array $cart = [];

    public string $orderType = 'dine_in';

    public ?string $tableNumber = null;

    public ?string $lastInvoice = null;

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

    public function placeOrder(CheckoutService $checkoutService): void
    {
        if (empty($this->cart)) {
            return;
        }

        $transaction = $checkoutService->checkout(
            items: array_values($this->cart),
            meta: [
                'order_source' => 'self_order',
                'order_type' => $this->orderType,
                'table_number' => $this->tableNumber,
                'payment_method' => 'midtrans',
                'payment_status' => 'pending',
            ],
        );

        $this->cart = [];
        $this->lastInvoice = $transaction->invoice_number;
    }

    public function render(): View
    {
        $tenant = current_tenant();
        $setting = Setting::query()->first();
        $categories = Category::query()
            ->with(['products' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $subtotal = collect($this->cart)->sum(fn ($item) => $item['price'] * $item['qty']);

        return view('livewire.self-order.menu-page', compact('tenant', 'setting', 'categories', 'subtotal'));
    }
}
