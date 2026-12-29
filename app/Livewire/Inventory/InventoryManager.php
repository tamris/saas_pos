<?php

namespace App\Livewire\Inventory;

use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductIngredient;
use App\Services\HppService;
use App\Services\InventoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Inventory & Resep HPP')]
class InventoryManager extends Component
{
    public string $name = '';

    public ?string $sku = null;

    public string $unit = 'gr';

    public float $stock = 0;

    public float $cost_per_unit = 0;

    public ?int $recipe_product_id = null;

    public ?int $recipe_ingredient_id = null;

    public float $recipe_qty = 0;

    public function createIngredient(): void
    {
        $tenantId = current_tenant_id();

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('ingredients', 'sku')->where('tenant_id', $tenantId)],
            'unit' => ['required', 'in:gr,ml,pcs'],
            'stock' => ['required', 'numeric', 'min:0'],
            'cost_per_unit' => ['required', 'numeric', 'min:0'],
        ]);

        Ingredient::query()->create([
            'name' => $this->name,
            'sku' => $this->sku ?: null,
            'unit' => $this->unit,
            'stock' => $this->stock,
            'cost_per_unit' => $this->cost_per_unit,
        ]);

        $this->reset(['name', 'sku', 'stock', 'cost_per_unit']);
        session()->flash('status', 'Bahan baku berhasil ditambahkan.');
    }

    public function addRecipeItem(HppService $hppService): void
    {
        $this->validate([
            'recipe_product_id' => ['required', 'exists:products,id'],
            'recipe_ingredient_id' => ['required', 'exists:ingredients,id'],
            'recipe_qty' => ['required', 'numeric', 'gt:0'],
        ]);

        ProductIngredient::query()->updateOrCreate(
            [
                'product_id' => $this->recipe_product_id,
                'ingredient_id' => $this->recipe_ingredient_id,
            ],
            [
                'qty' => $this->recipe_qty,
            ]
        );

        $product = Product::query()->findOrFail($this->recipe_product_id);
        $hpp = $hppService->recalculateProductHpp($product);

        $this->reset(['recipe_qty']);
        session()->flash('status', "Resep disimpan. HPP {$product->name} diperbarui menjadi Rp ".number_format($hpp, 0, ',', '.').'.');
    }

    public function restock(int $ingredientId, float $qty, InventoryService $inventoryService): void
    {
        $ingredient = Ingredient::query()->findOrFail($ingredientId);
        $inventoryService->adjustStock($ingredient, $qty, 'in', auth()->id(), 'Restock manual');
        session()->flash('status', "Stok {$ingredient->name} ditambah {$qty} {$ingredient->unit}.");
    }

    public function render(): View
    {
        $ingredients = Ingredient::query()->orderBy('name')->get();
        $products = Product::query()->with('productIngredients.ingredient')->orderBy('name')->get();

        return view('livewire.inventory.inventory-manager', compact('ingredients', 'products'));
    }
}
