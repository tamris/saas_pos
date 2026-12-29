<?php

namespace App\Livewire\Catalog;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Katalog Menu')]
class CatalogManager extends Component
{
    public string $category_name = '';

    public string $category_station = 'bar';

    public string $product_name = '';

    public ?int $product_category_id = null;

    public ?string $product_barcode = null;

    public float $product_price = 0;

    public function createCategory(): void
    {
        $this->validate([
            'category_name' => ['required', 'string', 'max:100'],
            'category_station' => ['required', 'in:bar,kitchen,both'],
        ]);

        Category::query()->create([
            'name' => $this->category_name,
            'station' => $this->category_station,
            'is_active' => true,
        ]);

        $this->reset(['category_name']);
        session()->flash('status', 'Kategori berhasil ditambahkan.');
    }

    public function createProduct(): void
    {
        $tenantId = current_tenant_id();

        $this->validate([
            'product_name' => ['required', 'string', 'max:150'],
            'product_category_id' => ['nullable', 'exists:categories,id'],
            'product_barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')->where('tenant_id', $tenantId),
            ],
            'product_price' => ['required', 'numeric', 'min:0'],
        ]);

        Product::query()->create([
            'category_id' => $this->product_category_id,
            'name' => $this->product_name,
            'barcode' => $this->product_barcode ?: null,
            'price' => $this->product_price,
            'is_active' => true,
        ]);

        $this->reset(['product_name', 'product_barcode', 'product_price']);
        session()->flash('status', 'Menu berhasil ditambahkan.');
    }

    public function render(): View
    {
        $categories = Category::query()->orderBy('name')->get();
        $products = Product::query()->with('category')->latest()->get();

        return view('livewire.catalog.catalog-manager', compact('categories', 'products'));
    }
}
