<div class="space-y-4">
    @if (session('status'))
        <div class="px-4 py-3 rounded-xl bg-[#EBF2EC] dark:bg-emerald-950/40 border border-[#102F15]/20 dark:border-emerald-800 text-xs font-medium text-[#102F15] dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-stone-200/80 dark:border-white/10 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm sm:text-[15px] font-semibold text-stone-900 dark:text-white">Tagihan &amp; Pembayaran Transfer</h2>
                    <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">Total pemasukan lunas: <strong class="text-stone-900 dark:text-white tabular-nums">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</strong></p>
                </div>

                <div class="flex items-center gap-2 h-9 px-3 sm:w-64 rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50/70 dark:bg-[#1B2220] focus-within:border-[#102F15] dark:focus-within:border-[#D8CBB7]">
                    <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari invoice atau kafe..."
                           class="w-full bg-transparent border-0 p-0 text-xs text-stone-900 dark:text-white placeholder-stone-400 focus:ring-0 focus:outline-none">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ([['', 'Semua', $counts['all']], ['pending', 'Pending', $counts['pending']], ['paid', 'Lunas', $counts['paid']], ['cancelled', 'Dibatalkan', $counts['cancelled']]] as [$val, $label, $count])
                    <button type="button" wire:click="$set('statusFilter', '{{ $val }}')"
                            class="px-3 py-1 rounded-lg text-xs font-medium transition cursor-pointer inline-flex items-center gap-1.5 {{ $statusFilter === $val ? 'bg-[#102F15] text-white dark:bg-[#D8CBB7] dark:text-[#0D1A0F] font-semibold' : 'bg-stone-100 dark:bg-white/[0.05] text-stone-600 dark:text-stone-300 hover:bg-stone-200/70 dark:hover:bg-white/10' }}">
                        <span>{{ $label }}</span>
                        <span class="text-[10px] px-1.5 rounded bg-black/10 dark:bg-black/20 tabular-nums">{{ $count }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200/80 dark:divide-white/10 text-xs">
                <thead class="bg-stone-50/70 dark:bg-white/[0.02] text-left text-[11px] font-semibold text-stone-500 dark:text-stone-400 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3">Invoice</th>
                        <th class="px-5 py-3">Kafe</th>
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
                                    <span class="text-stone-400">—</span>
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
