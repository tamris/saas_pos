<div class="space-y-6">
    @if (session('status'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-stone-200 p-6">
            <h2 class="text-lg font-bold text-stone-900">Tambah Kategori</h2>
            <form wire:submit="createCategory" class="mt-4 space-y-3">
                <input type="text" wire:model="category_name" required placeholder="Nama kategori (mis: Coffee, Non-Coffee)" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                <select wire:model="category_station" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    <option value="bar">Station Bar</option>
                    <option value="kitchen">Station Kitchen</option>
                    <option value="both">Both</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl bg-stone-900 text-white text-sm font-semibold">Simpan Kategori</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 p-6">
            <h2 class="text-lg font-bold text-stone-900">Tambah Menu</h2>
            <form wire:submit="createProduct" class="mt-4 space-y-3">
                <input type="text" wire:model="product_name" required placeholder="Nama menu" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                <select wire:model="product_category_id" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    <option value="">Tanpa Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" wire:model="product_barcode" placeholder="Barcode (opsional)" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    <input type="number" wire:model="product_price" required min="0" placeholder="Harga jual" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 text-white text-sm font-semibold">Simpan Menu</button>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200 text-sm">
            <thead class="bg-stone-50 text-left text-xs font-semibold text-stone-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Menu</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Harga Jual</th>
                    <th class="px-4 py-3">HPP (Harga Beli)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($products as $product)
                    <tr>
                        <td class="px-4 py-3 font-medium text-stone-900">{{ $product->name }}</td>
                        <td class="px-4 py-3 text-stone-600">{{ $product->category?->name ?? '-' }}</td>
                        <td class="px-4 py-3">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-stone-600">Rp {{ number_format((float) $product->harga_beli, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
