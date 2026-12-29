<div class="space-y-4 max-w-[1680px] mx-auto">
    <div class="flex flex-col sm:flex-row gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nomor invoice..."
               class="flex-1 rounded-xl border border-stone-200 dark:border-white/10 bg-white dark:bg-[#141A18] px-4 py-2 text-sm text-stone-900 dark:text-white">
        <select wire:model.live="statusFilter"
                class="rounded-xl border border-stone-200 dark:border-white/10 bg-white dark:bg-[#141A18] px-4 py-2 text-sm text-stone-900 dark:text-white">
            <option value="">Semua Status Pembayaran</option>
            <option value="paid">Lunas (Paid)</option>
            <option value="pending">Pending</option>
            <option value="failed">Gagal</option>
        </select>
    </div>

    <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200/80 dark:divide-white/10 text-sm">
            <thead class="bg-stone-50 dark:bg-white/[0.02] text-left text-[11px] font-semibold text-stone-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Invoice</th>
                    <th class="px-4 py-3">Kasir / Sumber</th>
                    <th class="px-4 py-3">Item</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Waktu</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 dark:divide-white/[0.06]">
                @forelse ($transactions as $trx)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-stone-900 dark:text-white">{{ $trx->invoice_number }}</td>
                        <td class="px-4 py-3 text-xs text-stone-600 dark:text-stone-300">{{ $trx->user?->name ?? 'Self-Order' }}</td>
                        <td class="px-4 py-3 text-xs text-stone-600 dark:text-stone-300">{{ $trx->details->sum('qty') }} porsi</td>
                        <td class="px-4 py-3 font-semibold tabular-nums text-stone-900 dark:text-white">Rp {{ number_format((float) $trx->total_amount, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-xs">
                            <span class="px-2 py-0.5 rounded-md font-semibold {{ $trx->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' }}">
                                {{ strtoupper($trx->payment_status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-stone-500 dark:text-stone-400">{{ $trx->created_at->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-xs text-stone-500 dark:text-stone-400">Belum ada transaksi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $transactions->links() }}</div>
</div>
