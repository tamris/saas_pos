@php
    $totalCartQty = collect($cart)->sum('qty');
@endphp

<div class="space-y-3 max-w-[1680px] w-full mx-auto">
    {{-- 1. SLIM SHIFT & UTILITY STRIP (100% noli_coffee) --}}
    <div class="bg-white dark:bg-[#141A18] rounded-xl px-3.5 py-2.5 border border-stone-200/80 dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 transition-colors">
        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs min-w-0">
            @if ($activeShift)
                <span class="inline-flex items-center gap-1.5 font-semibold text-stone-900 dark:text-white">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                    <span>Shift #SFT-{{ str_pad((string) $activeShift->id, 5, '0', STR_PAD_LEFT) }}</span>
                </span>
                <span class="text-stone-300 dark:text-white/20">&middot;</span>
                <span class="text-stone-500 dark:text-stone-400">
                    Buka <strong class="text-stone-800 dark:text-stone-200 tabular-nums">{{ $activeShift->opened_at?->format('H:i') ?? '-' }}</strong>
                </span>
                <span class="text-stone-300 dark:text-white/20 hidden lg:inline">&middot;</span>
                <span class="text-stone-500 dark:text-stone-400 hidden lg:inline">
                    Modal <strong class="text-stone-800 dark:text-stone-200 tabular-nums">Rp {{ number_format((float) $activeShift->opening_cash, 0, ',', '.') }}</strong>
                </span>
                <span class="text-stone-300 dark:text-white/20 hidden md:inline">&middot;</span>
                <span class="text-stone-500 dark:text-stone-400 hidden md:inline">
                    Kas Laci <strong class="text-emerald-700 dark:text-emerald-400 tabular-nums">Rp {{ number_format((float) $activeShift->expected_cash, 0, ',', '.') }}</strong>
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-500/15 text-amber-800 dark:text-amber-300 font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    <span>Shift Belum Dibuka</span>
                </span>
                <span class="text-stone-500 dark:text-stone-400 hidden sm:inline">Buka shift untuk mencatat modal kas awal di laci.</span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('app.shifts') }}"
               class="{{ $activeShift ? 'px-3 py-1.5 rounded-lg border border-rose-200 dark:border-rose-500/30 bg-white dark:bg-transparent hover:bg-rose-50 dark:hover:bg-rose-500/10 text-rose-600 dark:text-rose-400' : 'px-3.5 py-1.5 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:hover:bg-white text-white dark:text-[#0D1A0F]' }} text-xs font-semibold transition-colors inline-flex items-center gap-1.5">
                <span>{{ $activeShift ? 'Kelola / Tutup Shift' : 'Buka Shift' }}</span>
            </a>
        </div>
    </div>

    {{-- 2. MAIN WORKSPACE: MENU CATALOG (LEFT) & ORDER PANEL (RIGHT) --}}
    <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 lg:gap-4 items-start">
        {{-- LEFT COLUMN: SEARCH, CATEGORY PILLS & PRODUCT GRID --}}
        <div class="md:col-span-7 xl:col-span-8 flex flex-col md:h-[calc(100vh-10rem)] space-y-3 min-h-0">
            {{-- Search + Quick Horizontal Category Pills --}}
            <div class="bg-white dark:bg-[#141A18] rounded-xl p-3 border border-stone-200/80 dark:border-white/10 space-y-2.5 shrink-0 transition-colors">
                <div class="relative">
                    <input type="text" wire:model.live.debounce.250ms="search"
                        id="searchInput"
                        placeholder="Cari nama menu... (tekan /)"
                        class="w-full pl-9 pr-9 py-2 text-xs sm:text-sm border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-stone-50/70 dark:bg-[#1B2220] text-stone-900 dark:text-white placeholder-stone-400 transition-colors"
                        autocomplete="off">
                    <svg class="w-4 h-4 text-stone-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    @if(!empty($search))
                        <button type="button" wire:click="clearSearch"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-stone-400 hover:text-stone-700 dark:hover:text-stone-200 rounded cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    @endif
                </div>

                <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
                    <button type="button" wire:click="selectCategory('')"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap transition-colors cursor-pointer shrink-0 {{ $selectedCategory === '' ? 'bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] font-semibold' : 'bg-stone-100 dark:bg-white/[0.05] text-stone-600 dark:text-stone-300 hover:bg-stone-200/70 dark:hover:bg-white/10' }}">
                        Semua <span class="opacity-75 tabular-nums">({{ $categories->sum('products_count') }})</span>
                    </button>

                    @foreach ($categories as $category)
                        <button type="button" wire:click="selectCategory('{{ $category->id }}')"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap transition-colors cursor-pointer shrink-0 {{ (string)$selectedCategory === (string)$category->id ? 'bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] font-semibold' : 'bg-stone-100 dark:bg-white/[0.05] text-stone-600 dark:text-stone-300 hover:bg-stone-200/70 dark:hover:bg-white/10' }}">
                            {{ $category->name }} <span class="opacity-75 tabular-nums">({{ $category->products_count }})</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Scrollable Product Grid (100% noli_coffee card style) --}}
            <div class="flex-1 overflow-y-auto pr-0.5 pb-6 min-h-0">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-2.5 sm:gap-3">
                    @forelse($products as $product)
                        @php
                            $inCartQty = $this->getCartQuantity($product->id);
                            $isActive = (bool) $product->is_active;
                        @endphp
                        <button type="button"
                            wire:key="product-{{ $product->id }}"
                            wire:click="addToCart({{ $product->id }})"
                            class="text-left rounded-xl p-2.5 border transition-all flex flex-col justify-between h-full relative overflow-hidden select-none {{ $isActive ? ($inCartQty > 0 ? 'bg-white dark:bg-[#141A18] border-[#102F15] dark:border-[#D8CBB7] ring-1 ring-[#102F15]/20 dark:ring-[#D8CBB7]/30 cursor-pointer active:scale-[0.98]' : 'bg-white dark:bg-[#141A18] border-stone-200/80 dark:border-white/10 hover:border-stone-300 dark:hover:border-white/20 cursor-pointer active:scale-[0.98]') : 'bg-stone-100/80 dark:bg-white/[0.02] border-dashed border-stone-300 dark:border-white/10 opacity-55 grayscale cursor-not-allowed' }}">

                            @if($isActive && $inCartQty > 0)
                                <span class="absolute top-2 right-2 z-10 bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] text-[10px] font-bold tabular-nums px-1.5 py-0.5 rounded-md shadow-sm">
                                    {{ $inCartQty }}x
                                </span>
                            @elseif(!$isActive)
                                <span class="absolute top-2 right-2 z-10 bg-stone-800/90 text-white text-[9px] font-semibold px-1.5 py-0.5 rounded uppercase tracking-wider">
                                    Habis
                                </span>
                            @endif

                            <div class="w-full">
                                <div class="w-full aspect-[4/3] rounded-lg mb-2 overflow-hidden border flex items-center justify-center pointer-events-none {{ $product->image ? 'bg-[#F6F5F1] dark:bg-[#E7E4DC] border-stone-200/70 dark:border-white/10' : 'bg-[#F2EFE8] dark:bg-white/[0.04] border-stone-200/50 dark:border-white/[0.06]' }}">
                                    @if ($product->image)
                                        <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" loading="lazy" class="w-full h-full object-contain p-2 mix-blend-multiply">
                                    @else
                                        <span class="text-lg sm:text-xl font-bold tracking-tight text-[#102F15]/75 dark:text-[#D8CBB7]/80">
                                            {{ strtoupper(mb_substr($product->name, 0, 2)) }}
                                        </span>
                                    @endif
                                </div>

                                <h3 class="font-semibold text-xs sm:text-[13px] line-clamp-2 leading-snug {{ $isActive ? 'text-stone-900 dark:text-white' : 'text-stone-500 dark:text-stone-400 line-through' }}">
                                    {{ $product->name }}
                                </h3>
                            </div>

                            <div class="w-full flex items-center justify-between pt-2 mt-2 border-t border-stone-100 dark:border-white/[0.06]">
                                <span class="font-bold text-xs sm:text-[13px] tabular-nums {{ $isActive ? 'text-[#102F15] dark:text-[#D8CBB7]' : 'text-stone-400 dark:text-stone-500' }}">
                                    Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                </span>
                                @if($isActive)
                                    <span class="w-6 h-6 rounded-md flex items-center justify-center {{ $inCartQty > 0 ? 'bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F]' : 'bg-stone-100 dark:bg-white/[0.07] text-stone-600 dark:text-stone-300' }}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                                    </span>
                                @endif
                            </div>
                        </button>
                    @empty
                        <div class="col-span-full py-16 text-center bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10">
                            <p class="text-stone-600 dark:text-stone-300 font-medium text-sm">Menu tidak ditemukan</p>
                            <p class="text-stone-400 dark:text-stone-500 text-xs mt-1">Coba kata kunci lain atau tambahkan menu di Menu &amp; Kategori</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- RIGHT COLUMN: ORDER & CART PANEL (100% noli_coffee) --}}
        <aside class="md:col-span-5 xl:col-span-4 bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 flex flex-col md:h-[calc(100vh-10rem)] overflow-hidden transition-colors">
            {{-- Cart Header + Order Context --}}
            <div class="p-3.5 border-b border-stone-200/80 dark:border-white/10 space-y-3 shrink-0">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <h2 class="text-sm font-semibold text-stone-900 dark:text-white tracking-tight">Pesanan</h2>
                        @if($totalCartQty > 0)
                            <span class="px-1.5 py-0.5 rounded bg-stone-100 dark:bg-white/10 text-stone-700 dark:text-stone-200 text-[11px] font-semibold tabular-nums">
                                {{ $totalCartQty }} porsi
                            </span>
                        @endif
                    </div>

                    @if(count($cart) > 0)
                        <button type="button" wire:click="resetCart"
                            class="text-xs font-medium text-stone-400 hover:text-rose-600 dark:hover:text-rose-400 transition-colors cursor-pointer">
                            Kosongkan
                        </button>
                    @endif
                </div>

                {{-- Order Type & Payment Method Pills --}}
                <div class="grid grid-cols-2 gap-1.5 p-1 bg-stone-100 dark:bg-white/[0.05] rounded-lg">
                    <button type="button" wire:click="$set('orderType', 'dine_in')"
                        class="py-1.5 rounded-md text-xs font-semibold transition-colors cursor-pointer {{ $orderType === 'dine_in' ? 'bg-white dark:bg-[#1B2220] text-[#102F15] dark:text-[#D8CBB7] shadow-2xs' : 'text-stone-500 dark:text-stone-400' }}">
                        Dine In
                    </button>
                    <button type="button" wire:click="$set('orderType', 'takeaway')"
                        class="py-1.5 rounded-md text-xs font-semibold transition-colors cursor-pointer {{ $orderType === 'takeaway' ? 'bg-white dark:bg-[#1B2220] text-[#102F15] dark:text-[#D8CBB7] shadow-2xs' : 'text-stone-500 dark:text-stone-400' }}">
                        Take Away
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <input type="text" wire:model="tableNumber" placeholder="No. Meja / Nama"
                        class="px-2.5 py-1.5 text-xs border border-stone-200 dark:border-white/10 bg-stone-50/70 dark:bg-[#1B2220] text-stone-900 dark:text-white rounded-lg focus:outline-none focus:border-[#102F15]">
                    <select wire:model="paymentMethod"
                        class="px-2.5 py-1.5 text-xs border border-stone-200 dark:border-white/10 bg-stone-50/70 dark:bg-[#1B2220] text-stone-900 dark:text-white rounded-lg focus:outline-none focus:border-[#102F15]">
                        <option value="cash">Tunai</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer</option>
                    </select>
                </div>
            </div>

            {{-- Scrollable Cart Items --}}
            <div class="flex-1 overflow-y-auto p-3 space-y-2 min-h-0">
                @forelse($cart as $item)
                    <div wire:key="cart-item-{{ $item['product_id'] }}"
                         class="p-3 bg-stone-50/70 dark:bg-white/[0.03] rounded-xl border border-stone-200/70 dark:border-white/[0.07] space-y-2 transition-colors">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-stone-900 dark:text-white text-xs sm:text-[13px] line-clamp-1 leading-snug">{{ $item['name'] }}</p>
                                <p class="text-[11px] text-stone-500 dark:text-stone-400 font-medium tabular-nums mt-0.5">
                                    Rp {{ number_format($item['price'], 0, ',', '.') }}
                                </p>
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button" wire:click="updateQty({{ $item['product_id'] }}, -1)"
                                    class="w-7 h-7 flex items-center justify-center bg-white dark:bg-[#1B2220] border border-stone-200 dark:border-white/10 hover:bg-stone-100 dark:hover:bg-white/10 rounded-lg text-stone-700 dark:text-stone-200 transition-colors cursor-pointer">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4" /></svg>
                                </button>
                                <span class="w-6 text-center font-semibold text-xs sm:text-sm tabular-nums text-stone-900 dark:text-white">{{ $item['qty'] }}</span>
                                <button type="button" wire:click="updateQty({{ $item['product_id'] }}, 1)"
                                    class="w-7 h-7 flex items-center justify-center bg-white dark:bg-[#1B2220] border border-stone-200 dark:border-white/10 hover:bg-stone-100 dark:hover:bg-white/10 rounded-lg text-stone-700 dark:text-stone-200 transition-colors cursor-pointer">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                                </button>
                                <button type="button" wire:click="removeFromCart({{ $item['product_id'] }})"
                                    class="p-1 text-stone-400 hover:text-rose-600 dark:hover:text-rose-400 transition-colors ml-0.5 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-end pt-1.5 border-t border-stone-200/60 dark:border-white/[0.06]">
                            <span class="font-semibold text-stone-900 dark:text-white text-xs sm:text-[13px] tabular-nums">
                                Rp {{ number_format($item['price'] * $item['qty'], 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-12 px-4 flex flex-col items-center justify-center">
                        <div class="w-11 h-11 rounded-xl bg-stone-100 dark:bg-white/[0.05] text-stone-400 dark:text-stone-500 flex items-center justify-center mb-3">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z" />
                            </svg>
                        </div>
                        <p class="text-stone-700 dark:text-stone-300 text-xs sm:text-sm font-semibold">Keranjang Kosong</p>
                        <p class="text-stone-400 dark:text-stone-500 text-[11px] mt-0.5">Tap menu di sebelah kiri untuk menambahkan pesanan</p>
                    </div>
                @endforelse
            </div>

            {{-- Summary & Checkout CTA --}}
            @if (!empty($cart))
                <div class="p-3.5 border-t border-stone-200/80 dark:border-white/10 bg-stone-50/50 dark:bg-white/[0.02] shrink-0 space-y-2.5" x-data="{ showDiscount: {{ $discount > 0 ? 'true' : 'false' }} }">
                    <button type="button" @click="showDiscount = !showDiscount"
                        class="text-[11px] font-medium text-stone-500 hover:text-stone-900 dark:text-stone-400 dark:hover:text-white flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5 transition-transform duration-150" :class="showDiscount ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                        </svg>
                        <span x-text="showDiscount ? 'Tutup Diskon' : 'Tambah Diskon'"></span>
                    </button>

                    <div x-show="showDiscount" x-cloak style="display: none;">
                        <div class="bg-stone-50 dark:bg-white/[0.03] p-2.5 rounded-lg border border-stone-200/80 dark:border-white/10">
                            <label class="block text-[10px] font-semibold text-stone-500 dark:text-stone-400 uppercase tracking-wider mb-1">Diskon (%)</label>
                            <input type="number" min="0" max="100" wire:model.live="discount"
                                class="w-full px-2.5 py-1.5 text-xs font-semibold tabular-nums border border-stone-200 dark:border-white/10 bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white rounded-md focus:outline-none focus:border-[#102F15]"
                                placeholder="0">
                        </div>
                    </div>

                    <div class="space-y-1 pt-2 border-t border-stone-200/80 dark:border-white/10">
                        <div class="flex justify-between text-xs text-stone-500 dark:text-stone-400">
                            <span>Subtotal ({{ $totalCartQty }} porsi)</span>
                            <span class="font-medium text-stone-800 dark:text-stone-200 tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>
                        @if ($discountAmount > 0)
                            <div class="flex justify-between text-xs text-rose-600 dark:text-rose-400 font-medium">
                                <span>Diskon ({{ $discount }}%)</span>
                                <span class="tabular-nums">- Rp {{ number_format($discountAmount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if ($taxAmount > 0)
                            <div class="flex justify-between text-xs text-stone-500 dark:text-stone-400 font-medium">
                                <span>Pajak ({{ $taxRate }}%)</span>
                                <span class="tabular-nums">+ Rp {{ number_format($taxAmount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if ($takeawayFee > 0)
                            <div class="flex justify-between text-xs text-amber-700 dark:text-amber-400 font-medium">
                                <span>Biaya Take Away</span>
                                <span class="tabular-nums">+ Rp {{ number_format($takeawayFee, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between items-baseline pt-2 border-t border-dashed border-stone-200 dark:border-white/10">
                            <span class="text-xs font-semibold text-stone-700 dark:text-stone-300 uppercase tracking-wider">Total Bayar</span>
                            <span class="text-lg font-bold text-stone-900 dark:text-white tabular-nums tracking-tight">Rp {{ number_format($total, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <button type="button" wire:click="checkout"
                        class="w-full py-2.5 px-4 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:hover:bg-white text-white dark:text-[#0D1A0F] font-semibold text-xs sm:text-sm transition-colors flex items-center justify-center gap-2 cursor-pointer">
                        <span>Proses Bayar</span>
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </button>
                </div>
            @endif
        </aside>
    </div>
</div>
