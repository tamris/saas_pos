<?php

namespace App\Livewire\Addons;

use Livewire\Component;
use App\Models\Addon;
use App\Models\Category;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.app')]
#[Title('Add-ons & Topping - POS Cafe')]
class AddonIndex extends Component
{
    use WithPagination;
    protected $paginationTheme = 'tailwind';

    public $search = '';
    public $categoryFilter = '';
    public $statusFilter = 'all'; // 'all', 'active', 'inactive', 'trashed'
    public $addonId;
    public $name = '';
    public $price = 0;
    public $formattedPrice = '0';
    public $harga_beli = 0;
    public $formattedHargaBeli = '0';
    public $ingredient_id = '';
    public $ingredient_amount = '';
    public $ingredient_unit = 'gram';
    public $is_active = true;
    public $selectedCategories = [];
    public $selectedProducts = [];
    public $isEdit = false;
    public $showModal = false;

    protected function rules()
    {
        return [
            'name' => 'required|min:2|max:100',
            'price' => 'required|numeric|min:0',
            'harga_beli' => 'required|numeric|min:0',
            'ingredient_id' => 'nullable|exists:ingredients,id',
            'ingredient_amount' => 'nullable|numeric|min:0',
            'ingredient_unit' => 'nullable|string|max:32',
            'is_active' => 'boolean',
            'selectedCategories' => 'nullable|array',
            'selectedCategories.*' => 'exists:categories,id',
            'selectedProducts' => 'nullable|array',
            'selectedProducts.*' => 'exists:products,id',
        ];
    }

    protected $messages = [
        'name.required' => 'Nama add-on wajib diisi.',
        'name.min' => 'Nama add-on minimal 2 karakter.',
        'price.required' => 'Harga jual add-on wajib diisi.',
        'price.min' => 'Harga jual tidak boleh negatif.',
        'harga_beli.required' => 'HPP / modal add-on wajib diisi.',
        'harga_beli.min' => 'HPP tidak boleh negatif.',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function setStatusFilter($filter)
    {
        $this->statusFilter = $filter;
        $this->resetPage();
    }

    public function updatedFormattedPrice($value)
    {
        $clean = preg_replace('/[^0-9]/', '', (string)$value);
        $this->price = (float)($clean ?: 0);
        $this->formattedPrice = number_format($this->price, 0, ',', '.');
    }

    public function updatedFormattedHargaBeli($value)
    {
        $clean = preg_replace('/[^0-9]/', '', (string)$value);
        $this->harga_beli = (float)($clean ?: 0);
        $this->formattedHargaBeli = number_format($this->harga_beli, 0, ',', '.');
    }

    public function updatedIngredientId($value)
    {
        if (empty($value)) {
            $this->ingredient_amount = '';
            return;
        }
        $ing = \App\Models\Ingredient::find($value);
        if ($ing) {
            $this->ingredient_unit = $ing->unit ?: 'gram';
            if (empty($this->ingredient_amount)) {
                $this->ingredient_amount = $this->ingredient_unit === 'pcs' ? 1 : 15;
            }
            $this->syncHppFromIngredient();
        }
    }

    public function updatedIngredientAmount()
    {
        $this->syncHppFromIngredient();
    }

    public function updatedIngredientUnit()
    {
        $this->syncHppFromIngredient();
    }

    protected function syncHppFromIngredient(): void
    {
        if (empty($this->ingredient_id) || !is_numeric($this->ingredient_amount) || (float) $this->ingredient_amount <= 0) {
            return;
        }
        $ing = \App\Models\Ingredient::find($this->ingredient_id);
        if (!$ing) {
            return;
        }
        $svc = app(\App\Services\IngredientService::class);
        $used = $svc->convertAmountToStockUnit((float) $this->ingredient_amount, $this->ingredient_unit ?: $ing->unit, $ing->unit);
        $this->harga_beli = round($used * (float) $ing->cost_per_unit);
        $this->formattedHargaBeli = number_format($this->harga_beli, 0, ',', '.');
    }

    public function toggleStatus($id)
    {
        $addon = Addon::find($id);
        if ($addon) {
            $addon->is_active = !$addon->is_active;
            $addon->save();
            $label = $addon->is_active ? 'diaktifkan' : 'dinonaktifkan';
            session()->flash('message', "Add-on '{$addon->name}' berhasil {$label}.");
        }
    }

    public function selectAllCategories()
    {
        $this->selectedCategories = Category::pluck('id')->map(fn($id) => (string)$id)->toArray();
    }

    public function clearAllCategories()
    {
        $this->selectedCategories = [];
    }

    public function openModal()
    {
        if (!in_array(auth()->user()?->role, ['admin', 'owner'], true)) {
            session()->flash('error', 'Akses dibatasi. Hanya Administrator yang dapat mengelola add-on.');
            return;
        }
        $this->resetForm();
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->addonId = null;
        $this->name = '';
        $this->price = 0;
        $this->formattedPrice = '0';
        $this->harga_beli = 0;
        $this->formattedHargaBeli = '0';
        $this->ingredient_id = '';
        $this->ingredient_amount = '';
        $this->ingredient_unit = 'gram';
        $this->is_active = true;
        $this->selectedCategories = [];
        $this->selectedProducts = [];
        $this->isEdit = false;
        $this->resetValidation();
    }

    public function store()
    {
        if (!in_array(auth()->user()?->role, ['admin', 'owner'], true)) {
            session()->flash('error', 'Akses ditolak.');
            return;
        }

        $this->validate();

        $addon = Addon::create([
            'name' => trim($this->name),
            'price' => (float)$this->price,
            'harga_beli' => (float)$this->harga_beli,
            'ingredient_id' => !empty($this->ingredient_id) ? (int)$this->ingredient_id : null,
            'ingredient_amount' => (!empty($this->ingredient_id) && is_numeric($this->ingredient_amount) && (float)$this->ingredient_amount > 0) ? (float)$this->ingredient_amount : null,
            'ingredient_unit' => !empty($this->ingredient_id) ? ($this->ingredient_unit ?: 'gram') : null,
            'is_active' => (bool)$this->is_active,
        ]);

        if (!empty($this->selectedCategories)) {
            $addon->categories()->sync($this->selectedCategories);
        }
        if (!empty($this->selectedProducts)) {
            $addon->products()->sync($this->selectedProducts);
        }

        session()->flash('message', "Add-on '{$addon->name}' berhasil ditambahkan.");
        $this->closeModal();
    }

    public function edit($id)
    {
        if (!in_array(auth()->user()?->role, ['admin', 'owner'], true)) {
            session()->flash('error', 'Akses ditolak.');
            return;
        }

        $addon = Addon::with(['categories', 'products'])->findOrFail($id);
        $this->addonId = $addon->id;
        $this->name = $addon->name;
        $this->price = (float)$addon->price;
        $this->formattedPrice = number_format($this->price, 0, ',', '.');
        $this->harga_beli = (float)$addon->harga_beli;
        $this->formattedHargaBeli = number_format($this->harga_beli, 0, ',', '.');
        $this->ingredient_id = $addon->ingredient_id ? (string)$addon->ingredient_id : '';
        $this->ingredient_amount = $addon->ingredient_amount !== null ? (float)$addon->ingredient_amount : '';
        $this->ingredient_unit = $addon->ingredient_unit ?: 'gram';
        $this->is_active = (bool)$addon->is_active;
        $this->selectedCategories = $addon->categories->pluck('id')->map(fn($id) => (string)$id)->toArray();
        $this->selectedProducts = $addon->products->pluck('id')->map(fn($id) => (string)$id)->toArray();

        $this->isEdit = true;
        $this->showModal = true;
    }

    public function update()
    {
        if (!in_array(auth()->user()?->role, ['admin', 'owner'], true)) {
            session()->flash('error', 'Akses ditolak.');
            return;
        }

        $this->validate();

        $addon = Addon::findOrFail($this->addonId);
        $addon->update([
            'name' => trim($this->name),
            'price' => (float)$this->price,
            'harga_beli' => (float)$this->harga_beli,
            'ingredient_id' => !empty($this->ingredient_id) ? (int)$this->ingredient_id : null,
            'ingredient_amount' => (!empty($this->ingredient_id) && is_numeric($this->ingredient_amount) && (float)$this->ingredient_amount > 0) ? (float)$this->ingredient_amount : null,
            'ingredient_unit' => !empty($this->ingredient_id) ? ($this->ingredient_unit ?: 'gram') : null,
            'is_active' => (bool)$this->is_active,
        ]);

        $addon->categories()->sync($this->selectedCategories ?? []);
        $addon->products()->sync($this->selectedProducts ?? []);

        session()->flash('message', "Add-on '{$addon->name}' berhasil diperbarui.");
        $this->closeModal();
    }

    public function delete($id)
    {
        if (!in_array(auth()->user()?->role, ['admin', 'owner'], true)) {
            session()->flash('error', 'Akses ditolak.');
            return;
        }

        $addon = Addon::find($id);
        if ($addon) {
            $addon->delete();
            session()->flash('message', "Add-on '{$addon->name}' berhasil dipindahkan ke sampah.");
        }
    }

    public function restore($id)
    {
        if (!in_array(auth()->user()?->role, ['admin', 'owner'], true)) {
            session()->flash('error', 'Akses ditolak.');
            return;
        }

        $addon = Addon::onlyTrashed()->find($id);
        if ($addon) {
            $addon->restore();
            session()->flash('message', "Add-on '{$addon->name}' berhasil dipulihkan.");
        }
    }

    public function forceDelete($id)
    {
        if (!in_array(auth()->user()?->role, ['admin', 'owner'], true)) {
            session()->flash('error', 'Akses ditolak.');
            return;
        }

        $addon = Addon::onlyTrashed()->find($id);
        if ($addon) {
            $addon->categories()->detach();
            $addon->forceDelete();
            session()->flash('message', "Add-on berhasil dihapus permanen.");
        }
    }

    public function render()
    {
        $query = Addon::with('categories');

        // Status Filter
        if ($this->statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('is_active', false);
        } elseif ($this->statusFilter === 'trashed') {
            $query->onlyTrashed();
        }

        // Category Filter
        if (!empty($this->categoryFilter)) {
            $query->whereHas('categories', function($q) {
                $q->where('categories.id', $this->categoryFilter);
            });
        }

        // Search Filter
        if (!empty($this->search)) {
            $query->where('name', 'like', '%' . $this->search . '%');
        }

        $addons = $query->with(['ingredient', 'products:id,name'])->latest()->paginate(10);
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $ingredients = $this->showModal
            ? \App\Models\Ingredient::where('is_active', true)->orderBy('name')->get(['id', 'name', 'unit', 'cost_per_unit'])
            : collect();
        $productsList = $this->showModal
            ? \App\Models\Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'category_id'])
            : collect();

        return view('livewire.addons.addon-index', [
            'addons' => $addons,
            'categories' => $categories,
            'ingredients' => $ingredients,
            'productsList' => $productsList,
            'counts' => [
                'all' => Addon::count(),
                'active' => Addon::where('is_active', true)->count(),
                'inactive' => Addon::where('is_active', false)->count(),
                'trashed' => Addon::onlyTrashed()->count(),
            ],
        ]);
    }
}
