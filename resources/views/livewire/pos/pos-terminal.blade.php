<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-4">
        @if (session('status'))
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <div class="flex flex-wrap gap-2 items-center">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari menu..."
                   class="flex-1 min-w-[200px] rounded-xl border border-stone-300 bg-white px-4 py-2 text-sm">
            <button wire:click="$set('selectedCategoryId', null)"
                    class="px-3 py-2 rounded-xl text-xs font-semibold {{ $selectedCategoryId === null ? 'bg-amber-600 text-white' : 'bg-white border border-stone-200 text-stone-700' }}">
                Semua
            </button>
            @foreach ($categories as $category)
                <button wire:click="$set('selectedCategoryId', {{ $category->id }})"
                        class="px-3 py-2 rounded-xl text-xs font-semibold {{ $selectedCategoryId === $category->id ? 'bg-amber-600 text-white' : 'bg-white border border-stone-200 text-stone-700' }}">
                    {{ $category->name }}
                </button>
            @endforeach
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
            @forelse ($products as $product)
                <button wire:click="addToCart({{ $product->id }})"
                        class="p-4 rounded-2xl bg-white border border-stone-200 hover:border-amber-500 text-left transition">
                    <div class="font-semibold text-stone-900">{{ $product->name }}</div>
                    <div class="mt-1 text-sm font-bold text-amber-700">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</div>
                </button>
            @empty
                <div class="col-span-full p-8 text-center text-sm text-stone-500 bg-white rounded-2xl border border-stone-200">
                    Belum ada menu aktif. Tambahkan menu di tab <a href="{{ route('app.catalog') }}" class="text-amber-700 underline">Menu</a>.
                </div>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-5 flex flex-col justify-between h-fit space-y-4">
        <h2 class="font-bold text-lg text-stone-900">Keranjang Pesanan</h2>

        <div class="space-y-3 divide-y divide-stone-100">
            @forelse ($cart as $item)
                <div class="pt-3 first:pt-0 flex items-center justify-between gap-2 text-sm">
                    <div>
                        <div class="font-medium text-stone-900">{{ $item['name'] }}</div>
                        <div class="text-xs text-stone-500">Rp {{ number_format($item['price'], 0, ',', '.') }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button wire:click="updateQty({{ $item['product_id'] }}, -1)" class="w-7 h-7 rounded-lg bg-stone-100 hover:bg-stone-200">-</button>
                        <span class="w-6 text-center font-semibold">{{ $item['qty'] }}</span>
                        <button wire:click="updateQty({{ $item['product_id'] }}, 1)" class="w-7 h-7 rounded-lg bg-stone-100 hover:bg-stone-200">+</button>
                    </div>
                </div>
            @empty
                <p class="text-sm text-stone-500 py-6 text-center">Keranjang masih kosong.</p>
            @endforelse
        </div>

        <div class="space-y-3 border-t border-stone-200 pt-4 text-sm">
            <div class="grid grid-cols-2 gap-2">
                <select wire:model="orderType" class="rounded-lg border border-stone-300 px-3 py-2">
                    <option value="dine_in">Dine In</option>
                    <option value="takeaway">Takeaway</option>
                </select>
                <select wire:model="paymentMethod" class="rounded-lg border border-stone-300 px-3 py-2">
                    <option value="cash">Tunai</option>
                    <option value="qris">QRIS</option>
                    <option value="transfer">Transfer</option>
                </select>
            </div>
            <input type="text" wire:model="tableNumber" placeholder="No. Meja (opsional)"
                   class="w-full rounded-lg border border-stone-300 px-3 py-2">
            <div class="flex items-center justify-between font-bold text-base pt-2">
                <span>Subtotal</span>
                <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
            </div>
            <button wire:click="checkout" @disabled(empty($cart))
                    class="w-full py-2.5 rounded-xl bg-amber-600 text-white font-semibold hover:bg-amber-700 disabled:opacity-50 transition">
                Bayar &amp; Proses
            </button>
        </div>
    </div>
</div>
