<div class="space-y-5">
    {{-- KPI Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-[#141A18] rounded-xl p-5 border border-stone-200/80 dark:border-white/10">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Pemasukan Bulan Ini</p>
            <p class="mt-2 text-2xl font-bold text-stone-900 dark:text-white tabular-nums">Rp {{ number_format($monthRevenue, 0, ',', '.') }}</p>
            <a href="{{ route('admin.subscriptions') }}" class="mt-1.5 inline-block text-[11px] text-[#102F15] dark:text-[#D8CBB7] hover:underline">Lihat tagihan &rarr;</a>
        </div>

        <div class="bg-white dark:bg-[#141A18] rounded-xl p-5 border border-stone-200/80 dark:border-white/10">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Kafe Aktif</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $activeTenants }}</p>
            <a href="{{ route('admin.tenants') }}" class="mt-1.5 inline-block text-[11px] text-stone-500 dark:text-stone-400 hover:underline">Kelola tenant &rarr;</a>
        </div>

        <div class="bg-white dark:bg-[#141A18] rounded-xl p-5 border border-stone-200/80 dark:border-white/10">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Masa Trial</p>
            <p class="mt-2 text-2xl font-bold text-amber-600 dark:text-amber-400 tabular-nums">{{ $trialTenants }}</p>
            <p class="mt-1.5 text-[11px] text-stone-500 dark:text-stone-400">Calon konversi berbayar</p>
        </div>

        <div class="bg-white dark:bg-[#141A18] rounded-xl p-5 border border-stone-200/80 dark:border-white/10">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Transfer Pending</p>
            <p class="mt-2 text-2xl font-bold {{ $pendingInvoices > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-stone-900 dark:text-white' }} tabular-nums">{{ $pendingInvoices }}</p>
            <a href="{{ route('admin.subscriptions') }}" class="mt-1.5 inline-block text-[11px] text-[#102F15] dark:text-[#D8CBB7] hover:underline">Verifikasi pembayaran &rarr;</a>
        </div>
    </div>

    {{-- Two Compact Lists --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Expiring Soon --}}
        <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-stone-200/80 dark:border-white/10 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-stone-900 dark:text-white">Akan Berakhir (7 Hari)</h2>
                <span class="text-[11px] text-stone-400">{{ $expiringSoon->count() }} kafe</span>
            </div>
            <div class="divide-y divide-stone-100 dark:divide-white/[0.06]">
                @forelse ($expiringSoon as $tenant)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-xs">
                        <div>
                            <div class="font-semibold text-stone-900 dark:text-white">{{ $tenant->name }}</div>
                            <div class="text-stone-500 dark:text-stone-400">{{ $tenant->owner_phone ?: $tenant->owner_email }}</div>
                        </div>
                        <div class="text-right tabular-nums text-amber-600 dark:text-amber-400 font-semibold">
                            {{ ($tenant->status === 'trial' ? $tenant->trial_ends_at : $tenant->expires_at)?->format('d M Y') }}
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-stone-500 dark:text-stone-400">Tidak ada kafe yang akan berakhir dalam 7 hari.</div>
                @endforelse
            </div>
        </div>

        {{-- Recent Tenants --}}
        <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-stone-200/80 dark:border-white/10 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-stone-900 dark:text-white">Kafe Terbaru</h2>
                <a href="{{ route('admin.tenants') }}" class="text-xs text-[#102F15] dark:text-[#D8CBB7] hover:underline">Lihat semua</a>
            </div>
            <div class="divide-y divide-stone-100 dark:divide-white/[0.06]">
                @forelse ($recentTenants as $tenant)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-xs">
                        <div>
                            <div class="font-semibold text-stone-900 dark:text-white">{{ $tenant->name }}</div>
                            <div class="text-stone-500 dark:text-stone-400">{{ $tenant->plan?->name ?? '-' }} &middot; {{ ucfirst($tenant->status) }}</div>
                        </div>
                        <div class="text-stone-400 tabular-nums">{{ $tenant->created_at->format('d M Y') }}</div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-stone-500 dark:text-stone-400">Belum ada kafe terdaftar.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
