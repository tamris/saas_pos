<div class="max-w-3xl mx-auto px-4 py-8 space-y-6">
    <header class="bg-[#102F15] text-white rounded-2xl p-6 shadow-sm">
        <h1 class="text-2xl font-bold">{{ $setting?->shop_name ?? $tenant->name }}</h1>
        <p class="text-sm text-[#D8CBB7] mt-1">Menu Digital &amp; Self-Order</p>
    </header>

    @if ($lastInvoice)
        <div class="p-4 rounded-xl bg-[#EBF2EC] border border-[#102F15]/20 text-sm text-[#102F15]">
            Pesanan berhasil dibuat! Nomor Invoice: <strong>{{ $lastInvoice }}</strong>. Silakan selesaikan pembayaran.
        </div>
    @endif

    @foreach ($categories as $category)
        <section class="space-y-3">
            <h2 class="text-base font-bold text-stone-900">{{ $category->name }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($category->products as $product)
                    <div class="p-4 rounded-2xl bg-white border border-stone-200/80 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-semibold text-sm text-stone-900">{{ $product->name }}</div>
                            <div class="text-sm font-bold text-[#102F15] mt-0.5">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</div>
                        </div>
                        <button wire:click="addToCart({{ $product->id }})" class="px-3 py-1.5 rounded-lg bg-[#102F15] hover:bg-[#194320] text-white text-xs font-semibold transition">+ Tambah</button>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    @if (! empty($cart))
        <div class="sticky bottom-4 bg-[#102F15] text-white rounded-2xl p-4 flex items-center justify-between shadow-lg">
            <div>
                <div class="text-xs text-[#D8CBB7]">{{ collect($cart)->sum('qty') }} item dipilih</div>
                <div class="font-bold">Rp {{ number_format($subtotal, 0, ',', '.') }}</div>
            </div>
            <button wire:click="placeOrder" class="px-5 py-2.5 rounded-xl bg-[#D8CBB7] hover:bg-white text-[#0D1A0F] font-semibold text-sm transition">
                Pesan Sekarang
            </button>
        </div>
    @endif
</div>
