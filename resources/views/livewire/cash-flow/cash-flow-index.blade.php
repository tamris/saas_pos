<div class="min-h-screen bg-[#F7F7F5] dark:bg-[#0D1110] transition-colors duration-200">
    @include('livewire.includes.sidebar')

    <div class="main-content-layout flex flex-col min-h-screen">
        @include('livewire.includes.header', [
            'title' => 'Arus Kas',
            'subtitle' => 'Catat pemasukan, pengeluaran operasional, dan pantau petty cash shift kasir',
        ])

        <main class="p-4 sm:p-6 space-y-5 max-w-[1440px] w-full mx-auto">

            {{-- Flash Messages --}}
            @if (session()->has('success'))
                <div class="px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 text-emerald-800 dark:text-emerald-300 text-xs font-semibold flex items-center justify-between">
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session()->has('error'))
                <div class="px-4 py-3 rounded-xl bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-500/30 text-rose-800 dark:text-rose-300 text-xs font-semibold">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Top Action & Period Bar --}}
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach (['today' => 'Hari Ini', '7days' => '7 Hari', 'month' => 'Bulan Ini', 'all' => 'Semua'] as $key => $label)
                        <button type="button" wire:click="$set('period', '{{ $key }}')"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $period === $key ? 'bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F]' : 'bg-white dark:bg-[#141A18] text-stone-600 dark:text-stone-300 border border-stone-200/80 dark:border-white/10 hover:bg-stone-50 dark:hover:bg-white/5' }}">
                            {{ $label }}
                        </button>
                    @endforeach

                    <div class="flex items-center gap-1.5 ml-1">
                        <x-date-picker wire:model.live="startDate" label="Dari Tanggal" class="w-36" />
                        <span class="text-xs text-stone-400">&ndash;</span>
                        <x-date-picker wire:model.live="endDate" label="Sampai Tanggal" class="w-36" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="openCategoryModal"
                        class="px-3.5 py-2 rounded-xl border border-stone-200 dark:border-white/10 bg-white dark:bg-[#141A18] hover:bg-stone-50 dark:hover:bg-white/5 text-stone-700 dark:text-stone-200 text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        <span>Kategori</span>
                    </button>

                    <button type="button" wire:click="openFormModal('out')"
                        class="px-4 py-2 rounded-xl bg-[#102F15] hover:bg-[#194420] dark:bg-[#D8CBB7] dark:hover:bg-white text-white dark:text-[#0D1A0F] text-xs font-bold inline-flex items-center gap-1.5 transition shadow-sm cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        <span>Catat Arus Kas</span>
                    </button>
                </div>
            </div>

            {{-- KPI Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div class="bg-white dark:bg-[#141A18] rounded-2xl p-4 border border-stone-200/80 dark:border-white/10">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Total Kas Masuk</span>
                        <span class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 4.5l-15 15m0 0h11.25m-11.25 0V8.25"/></svg>
                        </span>
                    </div>
                    <div class="text-xl font-bold text-emerald-700 dark:text-emerald-400 mt-2 tabular-nums">
                        Rp {{ number_format($totalIn, 0, ',', '.') }}
                    </div>
                    <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-1 tabular-nums">
                        POS: Rp {{ number_format($posSalesIn, 0, ',', '.') }} &middot; Lainnya: Rp {{ number_format($manualCashIn, 0, ',', '.') }}
                    </p>
                </div>

                <div class="bg-white dark:bg-[#141A18] rounded-2xl p-4 border border-stone-200/80 dark:border-white/10">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Total Kas Keluar</span>
                        <span class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25"/></svg>
                        </span>
                    </div>
                    <div class="text-xl font-bold text-rose-600 dark:text-rose-400 mt-2 tabular-nums">
                        Rp {{ number_format($totalOut, 0, ',', '.') }}
                    </div>
                    <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-1 tabular-nums">
                        Shift: Rp {{ number_format($drawerOut, 0, ',', '.') }} &middot; Umum: Rp {{ number_format($generalOut, 0, ',', '.') }}
                    </p>
                </div>

                <div class="bg-white dark:bg-[#141A18] rounded-2xl p-4 border border-stone-200/80 dark:border-white/10">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Arus Kas Bersih</span>
                        <span class="w-8 h-8 rounded-lg bg-[#102F15]/10 dark:bg-[#D8CBB7]/15 text-[#102F15] dark:text-[#D8CBB7] flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/></svg>
                        </span>
                    </div>
                    <div class="text-xl font-bold mt-2 tabular-nums {{ $netCashFlow >= 0 ? 'text-stone-900 dark:text-white' : 'text-rose-600 dark:text-rose-400' }}">
                        {{ $netCashFlow >= 0 ? '+' : '-' }}Rp {{ number_format(abs($netCashFlow), 0, ',', '.') }}
                    </div>
                    <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-1">Selisih kas masuk &minus; kas keluar</p>
                </div>

                <div class="bg-white dark:bg-[#141A18] rounded-2xl p-4 border border-stone-200/80 dark:border-white/10">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Total Mutasi</span>
                        <span class="w-8 h-8 rounded-lg bg-stone-100 dark:bg-white/10 text-stone-600 dark:text-stone-300 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z"/></svg>
                        </span>
                    </div>
                    <div class="text-xl font-bold text-stone-900 dark:text-white mt-2 tabular-nums">
                        {{ number_format($totalCount) }} <span class="text-xs font-medium text-stone-500">catatan</span>
                    </div>
                    <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-1">Shift Kasir: {{ $drawerCount }} &middot; Umum: {{ $generalCount }}</p>
                </div>
            </div>

            {{-- Filter & Table Card --}}
            <div class="bg-white dark:bg-[#141A18] rounded-2xl border border-stone-200/80 dark:border-white/10 overflow-hidden">
                <div class="p-4 border-b border-stone-200/80 dark:border-white/10 flex flex-col md:flex-row gap-2.5">
                    <input type="text" wire:model.live.debounce.300ms="search"
                        placeholder="Cari keterangan, nomor mutasi, kategori..."
                        class="flex-1 px-3.5 py-2 rounded-xl text-xs bg-stone-50 dark:bg-[#0D1110] border border-stone-200/80 dark:border-white/10 text-stone-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 dark:focus:ring-[#D8CBB7]/30">

                    <select wire:model.live="typeFilter"
                        class="px-3 py-2 rounded-xl text-xs bg-stone-50 dark:bg-[#0D1110] border border-stone-200/80 dark:border-white/10 text-stone-700 dark:text-stone-200">
                        <option value="all">Semua Tipe</option>
                        <option value="in">Kas Masuk</option>
                        <option value="out">Kas Keluar</option>
                    </select>

                    <select wire:model.live="sourceFilter"
                        class="px-3 py-2 rounded-xl text-xs bg-stone-50 dark:bg-[#0D1110] border border-stone-200/80 dark:border-white/10 text-stone-700 dark:text-stone-200">
                        <option value="all">Semua Sumber</option>
                        <option value="drawer">Laci Kasir (Shift)</option>
                        <option value="petty_cash">Kas Toko / Brankas</option>
                        <option value="bank">Rekening Bank</option>
                    </select>

                    <select wire:model.live="categoryFilter"
                        class="px-3 py-2 rounded-xl text-xs bg-stone-50 dark:bg-[#0D1110] border border-stone-200/80 dark:border-white/10 text-stone-700 dark:text-stone-200">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-stone-200/80 dark:border-white/10 bg-stone-50/70 dark:bg-white/[0.02] text-[11px] font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">
                                <th class="px-4 py-3">Waktu &amp; Nomor</th>
                                <th class="px-4 py-3">Tipe &amp; Sumber</th>
                                <th class="px-4 py-3">Kategori &amp; Keterangan</th>
                                <th class="px-4 py-3">Dicatat Oleh</th>
                                <th class="px-4 py-3 text-right">Nominal</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 dark:divide-white/5 text-xs">
                            @forelse($movements as $m)
                                <tr class="hover:bg-stone-50/60 dark:hover:bg-white/[0.02] transition-colors">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="font-semibold text-stone-900 dark:text-white tabular-nums">{{ $m->movement_date?->format('d M Y, H:i') }}</div>
                                        <div class="text-[11px] font-mono text-stone-400">{{ $m->movement_number }}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase {{ $m->type === 'in' ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300' }}">
                                                {{ $m->type === 'in' ? 'Masuk' : 'Keluar' }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold {{ $m->source === 'drawer' ? 'bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300' : ($m->source === 'bank' ? 'bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300' : 'bg-stone-100 dark:bg-white/10 text-stone-600 dark:text-stone-300') }}">
                                                {{ $m->source === 'drawer' ? 'Laci Kasir' : ($m->source === 'bank' ? 'Rekening Bank' : 'Kas Toko') }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 max-w-xs">
                                        <div class="font-semibold text-stone-900 dark:text-white">{{ $m->category?->name ?? $m->category_name ?? '-' }}</div>
                                        <div class="text-stone-500 dark:text-stone-400 truncate" title="{{ $m->notes }}">{{ $m->notes ?: '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-stone-600 dark:text-stone-300">
                                        {{ $m->user?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right font-bold tabular-nums {{ $m->type === 'in' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ $m->type === 'in' ? '+' : '-' }}Rp {{ number_format((float) $m->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right">
                                        <div class="inline-flex items-center gap-1">
                                            @if($m->receipt_image_url)
                                                <button type="button" wire:click="openReceiptPreview('{{ $m->receipt_image_url }}', '{{ addslashes($m->movement_number) }}')"
                                                    title="Lihat Bukti Nota"
                                                    class="p-1.5 rounded-lg text-stone-500 hover:text-[#102F15] dark:hover:text-[#D8CBB7] hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>
                                                </button>
                                            @endif
                                            @if($canDelete)
                                                <button type="button"
                                                    @click="window.cemaraConfirm({ title: 'Hapus Catatan Arus Kas?', message: 'Catatan {{ addslashes($m->movement_number) }} akan dihapus dari daftar arus kas.', confirmText: 'Ya, Hapus', cancelText: 'Batal', variant: 'danger' }).then(ok => { if (ok) $wire.deleteMovement({{ $m->id }}); })"
                                                    title="Hapus Catatan"
                                                    class="p-1.5 rounded-lg text-stone-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition cursor-pointer">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-12 text-center text-stone-500 dark:text-stone-400">
                                        Belum ada catatan arus kas pada periode ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($movements->hasPages())
                    <div class="px-4 py-3 border-t border-stone-200/80 dark:border-white/10">
                        {{ $movements->links() }}
                    </div>
                @endif
            </div>
        </main>
    </div>

    {{-- MODAL: CATAT ARUS KAS --}}
    @if($showFormModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div class="bg-white dark:bg-[#141A18] rounded-2xl w-full max-w-md border border-stone-200 dark:border-white/10 shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-stone-200/80 dark:border-white/10 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-stone-900 dark:text-white">Catat Arus Kas</h3>
                    <button type="button" wire:click="closeFormModal" class="p-1 text-stone-400 hover:text-stone-700 dark:hover:text-white cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="saveMovement" class="p-5 space-y-4">
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" wire:click="$set('formType', 'out')"
                            class="py-2.5 rounded-xl text-xs font-bold border transition cursor-pointer {{ $formType === 'out' ? 'bg-rose-50 dark:bg-rose-500/20 border-rose-300 dark:border-rose-500/40 text-rose-700 dark:text-rose-300' : 'border-stone-200 dark:border-white/10 text-stone-600 dark:text-stone-300' }}">
                            Kas Keluar
                        </button>
                        <button type="button" wire:click="$set('formType', 'in')"
                            class="py-2.5 rounded-xl text-xs font-bold border transition cursor-pointer {{ $formType === 'in' ? 'bg-emerald-50 dark:bg-emerald-500/20 border-emerald-300 dark:border-emerald-500/40 text-emerald-700 dark:text-emerald-300' : 'border-stone-200 dark:border-white/10 text-stone-600 dark:text-stone-300' }}">
                            Kas Masuk
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Sumber Dana</label>
                            <select wire:model="formSource" class="w-full px-3 py-2.5 rounded-xl text-xs bg-stone-50 dark:bg-[#0D1110] border border-stone-200 dark:border-white/10 text-stone-800 dark:text-white">
                                <option value="petty_cash">Kas Toko / Brankas</option>
                                <option value="bank">Rekening Bank</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Kategori</label>
                            <select wire:model="formCategoryId" class="w-full px-3 py-2.5 rounded-xl text-xs bg-stone-50 dark:bg-[#0D1110] border border-stone-200 dark:border-white/10 text-stone-800 dark:text-white">
                                <option value="">-- Pilih Kategori --</option>
                                @foreach($formCategories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div x-data="{
                        display: '',
                        format(v) {
                            let d = String(v || '').replace(/\D/g, '');
                            this.display = d ? Number(d).toLocaleString('id-ID') : '';
                            $wire.set('formAmount', d, false);
                        }
                    }">
                        <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Nominal (Rp)</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-stone-400">Rp</span>
                            <input type="text" inputmode="numeric" x-model="display" @input="format($event.target.value)" placeholder="50.000"
                                class="w-full pl-10 pr-3.5 py-2.5 rounded-xl text-sm font-bold bg-stone-50 dark:bg-[#0D1110] border border-stone-200 dark:border-white/10 text-stone-900 dark:text-white">
                        </div>
                        @error('formAmount') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Tanggal &amp; Waktu</label>
                        <input type="datetime-local" wire:model="formDate"
                            class="w-full px-3 py-2 rounded-xl text-xs bg-stone-50 dark:bg-[#0D1110] border border-stone-200 dark:border-white/10 text-stone-800 dark:text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Keterangan</label>
                        <textarea wire:model="formNotes" rows="2" placeholder="Contoh: Beli susu UHT 1 karton / Bayar listrik bulanan"
                            class="w-full px-3 py-2 rounded-xl text-xs bg-stone-50 dark:bg-[#0D1110] border border-stone-200 dark:border-white/10 text-stone-800 dark:text-white"></textarea>
                        @error('formNotes') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Foto Bukti / Nota (Opsional, maks 5MB)</label>
                        <input type="file" wire:model="formReceipt" accept="image/*"
                            class="w-full text-xs text-stone-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-stone-100 dark:file:bg-white/10 file:text-stone-700 dark:file:text-stone-200">
                        @error('formReceipt') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="closeFormModal" class="px-4 py-2 rounded-xl border border-stone-200 dark:border-white/10 text-xs font-semibold text-stone-600 dark:text-stone-300 cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] text-xs font-bold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL: KELOLA KATEGORI --}}
    @if($showCategoryModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div class="bg-white dark:bg-[#141A18] rounded-2xl w-full max-w-lg border border-stone-200 dark:border-white/10 shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-stone-200/80 dark:border-white/10 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-stone-900 dark:text-white">Kategori Arus Kas</h3>
                        <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-0.5">Otomatis sinkron dengan pilihan kategori di Kasir Mobile &amp; Web</p>
                    </div>
                    <button type="button" wire:click="$set('showCategoryModal', false)"
                        class="p-1.5 rounded-lg text-stone-400 hover:text-stone-700 dark:hover:text-white hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-5 space-y-4">
                    <form wire:submit.prevent="addCategory" class="space-y-2.5">
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="text" wire:model="newCategoryName" placeholder="Nama kategori baru (misal: Listrik & Air)"
                                class="flex-1 h-10 px-3.5 rounded-xl text-xs bg-stone-50 dark:bg-[#0D1110] border border-stone-200 dark:border-white/10 text-stone-900 dark:text-white placeholder:text-stone-400 focus:outline-none focus:ring-2 focus:ring-[#102F15]/25 dark:focus:ring-[#D8CBB7]/30">
                            <div class="flex gap-2">
                                <select wire:model="newCategoryType"
                                    class="h-10 px-3 rounded-xl text-xs font-medium bg-stone-50 dark:bg-[#0D1110] border border-stone-200 dark:border-white/10 text-stone-700 dark:text-stone-200 focus:outline-none focus:ring-2 focus:ring-[#102F15]/25 dark:focus:ring-[#D8CBB7]/30">
                                    <option value="expense">Kas Keluar</option>
                                    <option value="cash_in">Kas Masuk</option>
                                    <option value="both">Keduanya</option>
                                </select>
                                <button type="submit"
                                    class="h-10 px-4 rounded-xl bg-[#102F15] hover:bg-[#194420] dark:bg-[#D8CBB7] dark:hover:bg-white text-white dark:text-[#0D1A0F] text-xs font-bold transition whitespace-nowrap cursor-pointer">
                                    + Tambah
                                </button>
                            </div>
                        </div>
                        @error('newCategoryName') <p class="text-[11px] text-rose-500">{{ $message }}</p> @enderror
                    </form>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Daftar Kategori ({{ $categories->count() }})</span>
                        </div>
                        <div class="divide-y divide-stone-100 dark:divide-white/10 max-h-72 overflow-y-auto border border-stone-200/80 dark:border-white/10 rounded-xl bg-stone-50/40 dark:bg-[#0D1110]/50">
                            @forelse($categories as $cat)
                                <div class="px-4 py-3 flex items-center justify-between gap-3 text-xs hover:bg-stone-50 dark:hover:bg-white/[0.02] transition-colors">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="font-semibold text-stone-900 dark:text-white truncate">{{ $cat->name }}</span>
                                        <span class="shrink-0 text-[10px] font-semibold px-2 py-0.5 rounded-md {{ $cat->type === 'cash_in' ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : ($cat->type === 'both' ? 'bg-stone-200/70 dark:bg-white/10 text-stone-600 dark:text-stone-300' : 'bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300') }}">
                                            {{ $cat->type === 'cash_in' ? 'Masuk' : ($cat->type === 'both' ? 'Masuk & Keluar' : 'Keluar') }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button type="button" wire:click="toggleCategory({{ $cat->id }})"
                                            class="px-2.5 py-1 rounded-lg text-[10px] font-bold transition cursor-pointer {{ $cat->is_active ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-500/25' : 'bg-stone-100 dark:bg-white/10 text-stone-400 hover:text-stone-600 dark:hover:text-stone-200' }}">
                                            {{ $cat->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                        <button type="button"
                                            @click="window.cemaraConfirm({ title: 'Hapus Kategori?', message: 'Kategori {{ addslashes($cat->name) }} akan dihapus permanen.', confirmText: 'Ya, Hapus', cancelText: 'Batal', variant: 'danger' }).then(ok => { if (ok) $wire.deleteCategory({{ $cat->id }}); })"
                                            title="Hapus kategori"
                                            class="p-1.5 rounded-lg text-stone-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-xs text-stone-400">Belum ada kategori arus kas.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: PREVIEW BUKTI NOTA --}}
    @if($previewReceiptUrl)
        <div wire:click="closeReceiptPreview" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm">
            <div @click.stop class="bg-white dark:bg-[#141A18] rounded-2xl max-w-lg w-full overflow-hidden border border-stone-200 dark:border-white/10 shadow-2xl">
                <div class="px-4 py-3 border-b border-stone-200/80 dark:border-white/10 flex items-center justify-between">
                    <span class="text-xs font-bold text-stone-800 dark:text-white">Bukti Nota &middot; {{ $previewReceiptTitle }}</span>
                    <button type="button" wire:click="closeReceiptPreview" class="p-1 text-stone-400 hover:text-stone-700 dark:hover:text-white cursor-pointer">&times;</button>
                </div>
                <div class="p-4 bg-stone-50 dark:bg-[#0D1110] flex justify-center">
                    <img src="{{ $previewReceiptUrl }}" alt="Bukti Nota" class="max-h-[70vh] rounded-xl object-contain">
                </div>
            </div>
        </div>
    @endif
</div>
