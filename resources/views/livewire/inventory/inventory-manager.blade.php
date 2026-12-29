<div class="space-y-6">
    @if (session('status'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-stone-200 p-6">
            <h2 class="text-lg font-bold text-stone-900">Tambah Bahan Baku</h2>
            <form wire:submit="createIngredient" class="mt-4 space-y-3">
                <input type="text" wire:model="name" required placeholder="Nama bahan (mis: Espresso Beans, Fresh Milk)" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                <div class="grid grid-cols-3 gap-3">
                    <input type="text" wire:model="sku" placeholder="SKU" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    <select wire:model="unit" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                        <option value="gr">gr</option>
                        <option value="ml">ml</option>
                        <option value="pcs">pcs</option>
                    </select>
                    <input type="number" step="0.001" wire:model="stock" required placeholder="Stok awal" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                </div>
                <input type="number" step="0.01" wire:model="cost_per_unit" required placeholder="Biaya per satuan (Rp)" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                <button type="submit" class="px-4 py-2 rounded-xl bg-stone-900 text-white text-sm font-semibold">Simpan Bahan</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 p-6">
            <h2 class="text-lg font-bold text-stone-900">Resep Menu &amp; Hitung HPP Otomatis</h2>
            <form wire:submit="addRecipeItem" class="mt-4 space-y-3">
                <select wire:model="recipe_product_id" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    <option value="">Pilih Menu</option>
                    @foreach ($products as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} (HPP: Rp {{ number_format((float) $p->harga_beli, 0, ',', '.') }})</option>
                    @endforeach
                </select>
                <select wire:model="recipe_ingredient_id" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    <option value="">Pilih Bahan Baku</option>
                    @foreach ($ingredients as $ing)
                        <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                    @endforeach
                </select>
                <input type="number" step="0.001" wire:model="recipe_qty" required placeholder="Takaran per porsi" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 text-white text-sm font-semibold">Simpan Resep &amp; Hitung HPP</button>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200 text-sm">
            <thead class="bg-stone-50 text-left text-xs font-semibold text-stone-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Bahan Baku</th>
                    <th class="px-4 py-3">Stok</th>
                    <th class="px-4 py-3">Biaya / Unit</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($ingredients as $ing)
                    <tr>
                        <td class="px-4 py-3 font-medium text-stone-900">{{ $ing->name }}</td>
                        <td class="px-4 py-3">{{ (float) $ing->stock }} {{ $ing->unit }}</td>
                        <td class="px-4 py-3">Rp {{ number_format((float) $ing->cost_per_unit, 2, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right">
                            <button wire:click="restock({{ $ing->id }}, 100)" class="px-2.5 py-1 rounded-lg bg-stone-100 hover:bg-stone-200 text-xs font-medium">+100 {{ $ing->unit }}</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
