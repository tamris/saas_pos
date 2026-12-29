<div class="space-y-5 max-w-[1680px] mx-auto">
    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-[#141A18] rounded-xl p-5 border border-stone-200/80 dark:border-white/10">
            <p class="text-xs font-medium text-stone-500 dark:text-stone-400">Omzet Hari Ini</p>
            <p class="mt-2 text-2xl font-bold text-stone-900 dark:text-white tabular-nums">Rp {{ number_format($todaySales, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-emerald-700 dark:text-emerald-400">{{ $todayTransactions }} transaksi lunas</p>
        </div>

        <div class="bg-white dark:bg-[#141A18] rounded-xl p-5 border border-stone-200/80 dark:border-white/10">
            <p class="text-xs font-medium text-stone-500 dark:text-stone-400">Estimasi Profit (HPP) Hari Ini</p>
            <p class="mt-2 text-2xl font-bold text-[#102F15] dark:text-[#D8CBB7] tabular-nums">Rp {{ number_format($todayProfit, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-stone-500 dark:text-stone-400">Otomatis dari resep &amp; HPP</p>
        </div>

        <div class="bg-white dark:bg-[#141A18] rounded-xl p-5 border border-stone-200/80 dark:border-white/10">
            <p class="text-xs font-medium text-stone-500 dark:text-stone-400">Menu Aktif</p>
            <p class="mt-2 text-2xl font-bold text-stone-900 dark:text-white tabular-nums">{{ $activeProducts }}</p>
            <a href="{{ route('app.catalog') }}" class="mt-1 inline-block text-[11px] text-[#102F15] dark:text-[#D8CBB7] hover:underline">Kelola katalog &rarr;</a>
        </div>

        <div class="bg-white dark:bg-[#141A18] rounded-xl p-5 border border-stone-200/80 dark:border-white/10">
            <p class="text-xs font-medium text-stone-500 dark:text-stone-400">Status Shift Kasir</p>
            <p class="mt-2 text-lg font-bold {{ $activeShift ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                {{ $activeShift ? 'Aktif (#SFT-' . str_pad((string) $activeShift->id, 5, '0', STR_PAD_LEFT) . ')' : 'Belum Dibuka' }}
            </p>
            <a href="{{ route('app.pos') }}" class="mt-1 inline-block text-[11px] text-[#102F15] dark:text-[#D8CBB7] hover:underline">Buka layar POS &rarr;</a>
        </div>
    </div>

    {{-- Recent Transactions --}}
    <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-200/80 dark:border-white/10 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-stone-900 dark:text-white">Transaksi Terbaru</h2>
            <a href="{{ route('app.transactions') }}" class="text-xs font-medium text-[#102F15] dark:text-[#D8CBB7] hover:underline">Lihat semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200/80 dark:divide-white/10 text-sm">
                <thead class="bg-stone-50 dark:bg-white/[0.02] text-left text-[11px] font-semibold text-stone-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Invoice</th>
                        <th class="px-5 py-3">Sumber / Tipe</th>
                        <th class="px-5 py-3">Pembayaran</th>
                        <th class="px-5 py-3">Total</th>
                        <th class="px-5 py-3">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 dark:divide-white/[0.06]">
                    @forelse ($recentTransactions as $trx)
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs font-semibold text-stone-900 dark:text-stone-100">{{ $trx->invoice_number }}</td>
                            <td class="px-5 py-3 text-xs text-stone-600 dark:text-stone-300">{{ strtoupper($trx->order_source) }} &middot; {{ str_replace('_', ' ', $trx->order_type) }}</td>
                            <td class="px-5 py-3 text-xs">
                                <span class="px-2 py-0.5 rounded-md font-semibold {{ $trx->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' }}">
                                    {{ strtoupper($trx->payment_method) }} ({{ strtoupper($trx->payment_status) }})
                                </span>
                            </td>
                            <td class="px-5 py-3 font-semibold tabular-nums text-stone-900 dark:text-white">Rp {{ number_format((float) $trx->total_amount, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-xs text-stone-500 dark:text-stone-400">{{ $trx->created_at->format('d M H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-xs text-stone-500 dark:text-stone-400">Belum ada transaksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
