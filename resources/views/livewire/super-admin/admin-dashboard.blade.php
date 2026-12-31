<div class="space-y-5">
    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 p-5 flex flex-col justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">Pemasukan Bulan Ini</span>
            <div class="text-2xl font-extrabold tabular-nums text-stone-900 dark:text-white mt-2.5">
                Rp {{ number_format($monthRevenue, 0, ',', '.') }}
            </div>
            <div class="flex items-center justify-between text-[11px] text-stone-400 mt-3 pt-2.5 border-t border-stone-100 dark:border-white/5">
                <span>Total: Rp {{ number_format($totalRevenue, 0, ',', '.') }}</span>
                <a href="{{ route('admin.subscriptions') }}" class="font-semibold text-[#102F15] dark:text-[#D8CBB7] hover:underline">Tagihan &rarr;</a>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 p-5 flex flex-col justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">Outlet Aktif</span>
            <div class="flex items-baseline gap-2 mt-2.5">
                <span class="text-2xl font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400">{{ $activeTenants }}</span>
                <span class="text-xs text-stone-400">dari {{ $totalTenants }} outlet</span>
            </div>
            <div class="flex items-center justify-between text-[11px] text-stone-400 mt-3 pt-2.5 border-t border-stone-100 dark:border-white/5">
                <span>{{ $suspendedTenants }} suspended</span>
                <a href="{{ route('admin.tenants') }}" class="font-semibold text-[#102F15] dark:text-[#D8CBB7] hover:underline">Kelola &rarr;</a>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 p-5 flex flex-col justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">Masa Trial</span>
            <div class="flex items-baseline gap-2 mt-2.5">
                <span class="text-2xl font-extrabold tabular-nums text-amber-600 dark:text-amber-400">{{ $trialTenants }}</span>
                <span class="text-xs text-stone-400">outlet uji coba</span>
            </div>
            <div class="flex items-center justify-between text-[11px] text-stone-400 mt-3 pt-2.5 border-t border-stone-100 dark:border-white/5">
                <span>{{ $totalApkDownloads }}× unduhan APK</span>
                <a href="{{ route('admin.app-releases') }}" class="font-semibold text-[#102F15] dark:text-[#D8CBB7] hover:underline">Rilis &rarr;</a>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141A18] rounded-xl border {{ $pendingInvoices > 0 ? 'border-amber-300/70 dark:border-amber-500/30' : 'border-stone-200/80 dark:border-white/10' }} p-5 flex flex-col justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">Transfer Pending</span>
            <div class="flex items-baseline gap-2 mt-2.5">
                <span class="text-2xl font-extrabold tabular-nums {{ $pendingInvoices > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-stone-900 dark:text-white' }}">{{ $pendingInvoices }}</span>
                <span class="text-xs text-stone-400">menunggu cek</span>
            </div>
            <div class="flex items-center justify-between text-[11px] text-stone-400 mt-3 pt-2.5 border-t border-stone-100 dark:border-white/5">
                <span>Rp {{ number_format($pendingAmount, 0, ',', '.') }}</span>
                <a href="{{ route('admin.subscriptions') }}" class="font-semibold text-[#102F15] dark:text-[#D8CBB7] hover:underline">Verifikasi &rarr;</a>
            </div>
        </div>
    </div>

    {{-- Visual Row: Revenue Chart + Plan Distribution --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Revenue Trend Chart --}}
        <div class="lg:col-span-8 bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 p-5">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-sm font-semibold text-stone-900 dark:text-white">Tren Pemasukan Langganan</h2>
                    <p class="text-[11px] text-stone-400 mt-0.5">Akumulasi invoice lunas 6 bulan terakhir</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-[#EBF2EC] dark:bg-white/5 text-[#102F15] dark:text-[#D8CBB7]">
                    6 Bulan
                </span>
            </div>
            <div class="h-56 relative" wire:ignore>
                <canvas id="saasRevenueChart"></canvas>
            </div>
        </div>

        {{-- Plan Distribution --}}
        <div class="lg:col-span-4 bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 p-5 flex flex-col justify-between">
            <div>
                <h2 class="text-sm font-semibold text-stone-900 dark:text-white">Distribusi Paket</h2>
                <p class="text-[11px] text-stone-400 mt-0.5">Proporsi paket seluruh outlet terdaftar</p>

                <div class="mt-5 space-y-4">
                    @foreach ($planBreakdown as $item)
                        @php
                            $barColor = match($item['slug']) {
                                'pro' => 'bg-emerald-500 dark:bg-emerald-400',
                                'enterprise' => 'bg-[#D8CBB7]',
                                default => 'bg-stone-400 dark:bg-stone-500',
                            };
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-stone-800 dark:text-stone-200">{{ $item['name'] }}</span>
                                <span class="text-stone-500 dark:text-stone-400 tabular-nums">
                                    <strong class="text-stone-900 dark:text-white">{{ $item['count'] }}</strong> outlet ({{ $item['pct'] }}%)
                                </span>
                            </div>
                            <div class="h-2 rounded-full bg-stone-100 dark:bg-white/10 overflow-hidden">
                                <div class="h-full rounded-full {{ $barColor }} transition-all duration-500" style="width: {{ max($item['pct'], $item['count'] > 0 ? 6 : 0) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-stone-100 dark:border-white/10 flex items-center justify-between text-xs">
                <span class="text-stone-500 dark:text-stone-400">Akan berakhir (&le; 7 hari)</span>
                <span class="px-2 py-0.5 rounded-md font-semibold {{ $expiringSoon->count() > 0 ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' : 'bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400' }}">
                    {{ $expiringSoon->count() }} outlet
                </span>
            </div>
        </div>
    </div>

    {{-- Bottom Activity Row: Recent Invoices & Recent Outlets --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Recent Invoices --}}
        <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-stone-200/80 dark:border-white/10 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-stone-900 dark:text-white">Tagihan Terbaru</h2>
                <a href="{{ route('admin.subscriptions') }}" class="text-xs font-medium text-[#102F15] dark:text-[#D8CBB7] hover:underline">Lihat semua</a>
            </div>
            <div class="divide-y divide-stone-100 dark:divide-white/[0.06]">
                @forelse ($recentInvoices as $inv)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-stone-50/70 dark:hover:bg-white/[0.02] transition">
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-stone-900 dark:text-white truncate">
                                {{ $inv->tenant?->name ?? '-' }}
                                <span class="font-mono font-normal text-stone-400 ml-1">{{ $inv->invoice_number }}</span>
                            </div>
                            <div class="text-[11px] text-stone-400 mt-0.5">
                                Paket {{ $inv->plan?->name }} &middot; {{ $inv->created_at->diffForHumans() }}
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-xs font-bold tabular-nums text-stone-900 dark:text-white">
                                Rp {{ number_format((float) $inv->amount, 0, ',', '.') }}
                            </div>
                            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-semibold {{ match($inv->status) { 'paid' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300', 'pending' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300', default => 'bg-stone-100 text-stone-500 dark:bg-white/10 dark:text-stone-400' } }}">
                                {{ strtoupper($inv->status) }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-stone-400">Belum ada tagihan langganan.</div>
                @endforelse
            </div>
        </div>

        {{-- Recent Outlets --}}
        <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-stone-200/80 dark:border-white/10 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-stone-900 dark:text-white">Outlet Terbaru</h2>
                <a href="{{ route('admin.tenants') }}" class="text-xs font-medium text-[#102F15] dark:text-[#D8CBB7] hover:underline">Lihat semua</a>
            </div>
            <div class="divide-y divide-stone-100 dark:divide-white/[0.06]">
                @forelse ($recentTenants as $t)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-stone-50/70 dark:hover:bg-white/[0.02] transition">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-[#EBF2EC] dark:bg-white/10 text-[#102F15] dark:text-[#D8CBB7] text-xs font-bold flex items-center justify-center shrink-0">
                                {{ strtoupper(mb_substr($t->name, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-stone-900 dark:text-white truncate">{{ $t->name }}</div>
                                <div class="text-[11px] text-stone-400 truncate">{{ $t->plan?->name ?? 'Starter' }} &middot; {{ ucfirst($t->status) }}</div>
                            </div>
                        </div>
                        <span class="text-[11px] text-stone-400 shrink-0">{{ $t->created_at->diffForHumans() }}</span>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-stone-400">Belum ada outlet terdaftar.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const ctx = document.getElementById('saasRevenueChart');
        if (!ctx || typeof Chart === 'undefined') return;

        const labels = @js($chartLabels);
        const values = @js($chartValues);

        const buildBarColors = (isDark) => {
            return values.map((_, idx) => {
                const isLatest = idx === values.length - 1;
                if (isDark) {
                    return isLatest ? '#D8CBB7' : 'rgba(216, 203, 183, 0.24)';
                }
                return isLatest ? '#102F15' : 'rgba(16, 47, 21, 0.22)';
            });
        };

        const buildHoverColors = (isDark) => {
            return values.map((_, idx) => {
                const isLatest = idx === values.length - 1;
                if (isDark) {
                    return isLatest ? '#EFE7DA' : 'rgba(216, 203, 183, 0.48)';
                }
                return isLatest ? '#194420' : 'rgba(16, 47, 21, 0.42)';
            });
        };

        const isDarkNow = document.documentElement.classList.contains('dark');
        const chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Pemasukan',
                    data: values,
                    backgroundColor: buildBarColors(isDarkNow),
                    hoverBackgroundColor: buildHoverColors(isDarkNow),
                    borderRadius: { topLeft: 8, topRight: 8, bottomLeft: 2, bottomRight: 2 },
                    borderSkipped: false,
                    maxBarThickness: 40,
                    minBarLength: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            label: (item) => 'Pemasukan: Rp ' + Number(item.raw || 0).toLocaleString('id-ID')
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: isDarkNow ? '#a8a29e' : '#78716c', font: { size: 11, weight: '500' } }
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false, dash: [4, 4] },
                        grid: { color: isDarkNow ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)' },
                        ticks: {
                            maxTicksLimit: 5,
                            color: isDarkNow ? '#a8a29e' : '#78716c',
                            font: { size: 11 },
                            callback: (val) => val >= 1000000 ? 'Rp ' + (val / 1000000).toFixed(1) + ' jt' : (val >= 1000 ? 'Rp ' + (val / 1000) + ' rb' : 'Rp ' + val)
                        }
                    }
                }
            }
        });

        const observer = new MutationObserver(() => {
            const dark = document.documentElement.classList.contains('dark');
            chart.data.datasets[0].backgroundColor = buildBarColors(dark);
            chart.data.datasets[0].hoverBackgroundColor = buildHoverColors(dark);
            chart.options.scales.x.ticks.color = dark ? '#a8a29e' : '#78716c';
            chart.options.scales.y.ticks.color = dark ? '#a8a29e' : '#78716c';
            chart.options.scales.y.grid.color = dark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
            chart.update();
        });
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    })();
</script>
