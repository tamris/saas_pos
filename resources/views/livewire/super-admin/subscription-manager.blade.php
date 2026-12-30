<div class="space-y-4">
    @if (session('status'))
        <div class="px-4 py-3 rounded-xl bg-[#EBF2EC] dark:bg-emerald-950/40 border border-[#102F15]/20 dark:border-emerald-800 text-xs font-medium text-[#102F15] dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    {{-- Rekening Bank Tujuan Transfer --}}
    <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 p-4 sm:p-5 space-y-3.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm sm:text-[15px] font-semibold text-stone-900 dark:text-white">Rekening Bank Tujuan Transfer</h2>
                <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">Rekening aktif akan tampil sebagai pilihan metode transfer di halaman Tagihan tenant.</p>
            </div>
            <button type="button" wire:click="openCreateBank"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:hover:bg-white text-white dark:text-[#0D1A0F] text-xs font-semibold transition cursor-pointer self-start">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                Tambah Rekening
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @forelse ($bankAccounts as $bank)
                <div class="p-3.5 rounded-xl border {{ $bank->is_active ? 'border-stone-200/90 dark:border-white/10 bg-stone-50/70 dark:bg-white/[0.03]' : 'border-stone-200/50 dark:border-white/5 bg-stone-50/30 dark:bg-white/[0.01] opacity-60' }} flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-stone-900 dark:text-white">{{ $bank->bank_name }}</span>
                        </div>
                        <div class="font-mono text-sm font-bold text-[#102F15] dark:text-[#D8CBB7] mt-1 truncate tabular-nums">{{ trim(chunk_split(preg_replace('/\s+/', '', $bank->account_number), 4, ' ')) }}</div>
                        <div class="text-[11px] text-stone-500 dark:text-stone-400 truncate">a.n. {{ $bank->account_name }}</div>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button" wire:click="openEditBank({{ $bank->id }})" title="Edit"
                                class="p-1.5 rounded-lg text-stone-400 hover:text-stone-900 dark:hover:text-white hover:bg-stone-200/60 dark:hover:bg-white/10 transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </button>
                        <button type="button" wire:click="confirmDeleteBank({{ $bank->id }})" title="Hapus"
                                class="p-1.5 rounded-lg text-stone-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </div>
                </div>
            @empty
                <div class="sm:col-span-2 lg:col-span-3 text-center py-6 text-xs text-stone-400">
                    Belum ada rekening bank. Klik <strong>Tambah Rekening</strong> di atas.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Modal Tambah / Edit Rekening Bank --}}
    @if ($showBankModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-2xl bg-white dark:bg-[#141918] border border-stone-200 dark:border-white/10 shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-stone-200/80 dark:border-white/10 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-stone-900 dark:text-white">{{ $editingBankId ? 'Edit Rekening Bank' : 'Tambah Rekening Bank' }}</h3>
                    <button type="button" wire:click="$set('showBankModal', false)" class="text-stone-400 hover:text-stone-600 dark:hover:text-stone-200 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form wire:submit="saveBank" class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Nama Bank / E-Wallet *</label>
                        <input type="text" wire:model="bank_name" placeholder="Contoh: BCA, Mandiri, BRI, SeaBank"
                               class="w-full px-3 py-2 rounded-xl text-xs bg-stone-50 dark:bg-white/5 border border-stone-200 dark:border-white/10 text-stone-900 dark:text-white focus:outline-none focus:border-[#102F15] dark:focus:border-[#D8CBB7]">
                        @error('bank_name') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Nomor Rekening *</label>
                        <input type="text" wire:model="account_number" placeholder="Contoh: 1234 5678 90"
                               class="w-full px-3 py-2 rounded-xl text-xs font-mono bg-stone-50 dark:bg-white/5 border border-stone-200 dark:border-white/10 text-stone-900 dark:text-white focus:outline-none focus:border-[#102F15] dark:focus:border-[#D8CBB7]">
                        @error('account_number') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Atas Nama (a.n.) *</label>
                        <input type="text" wire:model="account_name" placeholder="Contoh: PT Tak Kasirin / Nama Anda"
                               class="w-full px-3 py-2 rounded-xl text-xs bg-stone-50 dark:bg-white/5 border border-stone-200 dark:border-white/10 text-stone-900 dark:text-white focus:outline-none focus:border-[#102F15] dark:focus:border-[#D8CBB7]">
                        @error('account_name') <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-stone-200/80 dark:border-white/10">
                        <button type="button" wire:click="$set('showBankModal', false)"
                                class="px-4 py-2 rounded-xl text-xs font-semibold text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl text-xs font-semibold bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] hover:opacity-90 transition cursor-pointer">
                            Simpan Rekening
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Hapus Rekening --}}
    @if ($deletingBankId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="w-full max-w-sm rounded-2xl bg-white dark:bg-[#141918] border border-stone-200 dark:border-white/10 shadow-xl p-5 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-rose-100 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-stone-900 dark:text-stone-100">Hapus Rekening?</h3>
                        <p class="text-xs text-stone-500 dark:text-stone-400 mt-1 leading-relaxed">
                            Rekening <strong>{{ $deletingBankLabel }}</strong> akan dihapus dari daftar tujuan transfer.
                        </p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-stone-200/80 dark:border-white/10">
                    <button type="button" wire:click="cancelDeleteBank"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="deleteBank"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white transition cursor-pointer">
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    @endif

    <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 overflow-hidden">
        <div class="px-4 py-3 border-b border-stone-200/80 dark:border-white/10 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-xl bg-stone-100/90 dark:bg-white/[0.04] border border-stone-200/70 dark:border-white/10 self-start">
                @foreach ([['', 'Semua', $counts['all']], ['pending', 'Pending', $counts['pending']], ['paid', 'Lunas', $counts['paid']], ['cancelled', 'Dibatalkan', $counts['cancelled']]] as [$val, $label, $count])
                    <button type="button" wire:click="$set('statusFilter', '{{ $val }}')"
                            class="px-3 py-1 rounded-lg text-xs font-medium transition cursor-pointer inline-flex items-center gap-1.5 {{ $statusFilter === $val ? 'bg-[#102F15] text-white dark:bg-[#D8CBB7] dark:text-[#0D1A0F] font-semibold shadow-2xs' : 'text-stone-600 dark:text-stone-400 hover:text-stone-900 dark:hover:text-white' }}">
                        <span>{{ $label }}</span>
                        <span class="text-[10px] opacity-75 tabular-nums">{{ $count }}</span>
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="px-3 py-1.5 rounded-lg bg-stone-100/80 dark:bg-white/[0.04] border border-stone-200/70 dark:border-white/10 text-xs text-stone-500 dark:text-stone-400">
                    Total Lunas: <strong class="text-stone-900 dark:text-white tabular-nums">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</strong>
                </div>

                <div class="flex items-center gap-2 h-9 px-3 flex-1 sm:w-60 rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50/70 dark:bg-[#1B2220] focus-within:border-[#102F15] dark:focus-within:border-[#D8CBB7] transition">
                    <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari invoice atau outlet..."
                           class="w-full bg-transparent border-0 p-0 text-xs text-stone-900 dark:text-white placeholder-stone-400 focus:ring-0 focus:outline-none">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200/80 dark:divide-white/10 text-xs">
                <thead class="bg-stone-50/70 dark:bg-white/[0.02] text-left text-[11px] font-semibold text-stone-500 dark:text-stone-400 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3">Invoice</th>
                        <th class="px-5 py-3">Outlet</th>
                        <th class="px-5 py-3">Paket</th>
                        <th class="px-5 py-3">Nominal</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 dark:divide-white/[0.06]">
                    @forelse ($subscriptions as $sub)
                        <tr class="hover:bg-stone-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5 font-mono font-semibold text-stone-900 dark:text-white">
                                {{ $sub->invoice_number }}
                                <div class="text-[10px] font-sans font-normal text-stone-400">{{ $sub->created_at->format('d M Y H:i') }}</div>
                            </td>
                            <td class="px-5 py-3.5 font-medium text-stone-900 dark:text-stone-200">{{ $sub->tenant?->name ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-stone-600 dark:text-stone-300">{{ $sub->plan?->name }} ({{ $sub->billing_cycle }})</td>
                            <td class="px-5 py-3.5 font-semibold tabular-nums text-stone-900 dark:text-white">Rp {{ number_format((float) $sub->amount, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold {{ match($sub->status) { 'paid' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300', 'pending' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300', default => 'bg-stone-100 text-stone-600 dark:bg-white/10 dark:text-stone-400' } }}">
                                    {{ strtoupper($sub->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                @if ($sub->status === 'pending')
                                    <button wire:click="approve({{ $sub->id }})" class="px-2.5 py-1 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:text-[#0D1A0F] text-white font-semibold cursor-pointer">
                                        Konfirmasi Lunas
                                    </button>
                                    <button wire:click="reject({{ $sub->id }})" class="px-2.5 py-1 rounded-lg border border-rose-200 dark:border-rose-800/60 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 font-medium cursor-pointer">
                                        Tolak
                                    </button>
                                @else
                                    <span class="text-stone-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-stone-500 dark:text-stone-400">Belum ada data tagihan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($subscriptions->hasPages())
            <div class="px-5 py-3 border-t border-stone-200/80 dark:border-white/10">{{ $subscriptions->links() }}</div>
        @endif
    </div>
</div>
