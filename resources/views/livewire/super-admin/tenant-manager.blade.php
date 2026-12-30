<div class="space-y-4">
    @if (session('status'))
        <div class="px-4 py-3 rounded-xl bg-[#EBF2EC] dark:bg-emerald-950/40 border border-[#102F15]/20 dark:border-emerald-800 text-xs font-medium text-[#102F15] dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    {{-- Pending Transfer Invoices Approval Card --}}
    @if ($pendingSubscriptions->isNotEmpty())
        <div class="bg-white dark:bg-[#141A18] rounded-xl border border-amber-300/70 dark:border-amber-500/30 overflow-hidden">
            <div class="px-5 py-3.5 bg-amber-50/70 dark:bg-amber-500/10 border-b border-amber-200/70 dark:border-amber-500/20 flex items-center justify-between">
                <div>
                    <h3 class="text-xs sm:text-sm font-semibold text-amber-900 dark:text-amber-200">Konfirmasi Transfer Masuk ({{ $pendingSubscriptions->count() }})</h3>
                    <p class="text-[11px] text-amber-700 dark:text-amber-300/80">Verifikasi bukti transfer dari owner lalu klik Konfirmasi Lunas.</p>
                </div>
            </div>
            <div class="divide-y divide-stone-100 dark:divide-white/[0.06]">
                @foreach ($pendingSubscriptions as $sub)
                    <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div>
                            <div class="font-semibold text-stone-900 dark:text-white">
                                {{ $sub->tenant?->name }}
                                <span class="font-mono text-stone-400 font-normal ml-1">{{ $sub->invoice_number }}</span>
                            </div>
                            <div class="text-stone-500 dark:text-stone-400 mt-0.5">
                                Paket <strong>{{ $sub->plan?->name }}</strong> ({{ $sub->billing_cycle }}) &middot;
                                <strong class="text-stone-900 dark:text-white tabular-nums">Rp {{ number_format((float) $sub->amount, 0, ',', '.') }}</strong>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button wire:click="approveSubscription({{ $sub->id }})"
                                    class="px-3 py-1.5 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:text-[#0D1A0F] text-white font-semibold cursor-pointer">
                                Konfirmasi Lunas
                            </button>
                            <button wire:click="rejectSubscription({{ $sub->id }})"
                                    class="px-3 py-1.5 rounded-lg border border-rose-200 dark:border-rose-800/60 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 font-medium cursor-pointer">
                                Tolak
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Unified Back-Office Card (Exact noli_coffee Table Pattern) --}}
    <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 overflow-hidden">
        {{-- Compact Single-Row Toolbar (Exact Back Office Style) --}}
        <div class="px-4 py-3 border-b border-stone-200/80 dark:border-white/10 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-xl bg-stone-100/90 dark:bg-white/[0.04] border border-stone-200/70 dark:border-white/10 self-start">
                @php
                    $tabs = [
                        ['', 'Semua', $stats['total']],
                        ['active', 'Aktif', $stats['active']],
                        ['trial', 'Trial', $stats['trial']],
                        ['suspended', 'Suspended', $stats['suspended']],
                    ];
                @endphp
                @foreach ($tabs as [$val, $label, $count])
                    <button type="button" wire:click="$set('statusFilter', '{{ $val }}')"
                            class="px-3 py-1 rounded-lg text-xs font-medium transition cursor-pointer inline-flex items-center gap-1.5 {{ $statusFilter === $val ? 'bg-[#102F15] text-white dark:bg-[#D8CBB7] dark:text-[#0D1A0F] font-semibold shadow-2xs' : 'text-stone-600 dark:text-stone-400 hover:text-stone-900 dark:hover:text-white' }}">
                        <span>{{ $label }}</span>
                        <span class="text-[10px] opacity-75 tabular-nums">{{ $count }}</span>
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="flex items-center gap-2 h-9 px-3 flex-1 sm:w-60 rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50/70 dark:bg-[#1B2220] focus-within:border-[#102F15] dark:focus-within:border-[#D8CBB7] transition">
                    <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari outlet atau email..."
                           class="w-full bg-transparent border-0 p-0 text-xs text-stone-900 dark:text-white placeholder-stone-400 focus:ring-0 focus:outline-none">
                </div>

                <button wire:click="openCreateModal"
                        class="h-9 px-3.5 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:hover:bg-white text-white dark:text-[#0D1A0F] text-xs font-semibold transition cursor-pointer shrink-0 inline-flex items-center">
                    + Tambah Outlet
                </button>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200/80 dark:divide-white/10 text-sm">
                <thead class="bg-stone-50/70 dark:bg-white/[0.02] text-left text-[11px] font-semibold text-stone-500 dark:text-stone-400 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3">Outlet</th>
                        <th class="px-5 py-3">Owner</th>
                        <th class="px-5 py-3">Paket</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Berlaku Hingga</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 dark:divide-white/[0.06]">
                    @forelse ($tenants as $tenant)
                        <tr class="hover:bg-stone-50/70 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-[#F4F1EA] dark:bg-white/[0.06] border border-stone-200/70 dark:border-white/10 text-[#102F15] dark:text-[#D8CBB7] text-xs font-bold flex items-center justify-center shrink-0">
                                        {{ strtoupper(mb_substr($tenant->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-semibold text-xs sm:text-[13px] text-stone-900 dark:text-white truncate">{{ $tenant->name }}</div>
                                        <div class="text-[11px] font-mono text-stone-400 truncate">{{ $tenant->slug }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="text-xs font-medium text-stone-900 dark:text-stone-200">{{ $tenant->owner_name }}</div>
                                <div class="text-[11px] text-stone-500 dark:text-stone-400">{{ $tenant->owner_email }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-stone-100 dark:bg-white/[0.06] text-stone-700 dark:text-stone-300">
                                    {{ $tenant->plan?->name ?? '-' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-semibold
                                    {{ match($tenant->status) {
                                        'active' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
                                        'trial' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                                        'suspended' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
                                        default => 'bg-stone-100 text-stone-600 dark:bg-white/10 dark:text-stone-300',
                                    } }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ match($tenant->status) { 'active' => 'bg-emerald-500', 'trial' => 'bg-amber-500', 'suspended' => 'bg-rose-500', default => 'bg-stone-400' } }}"></span>
                                    {{ ucfirst($tenant->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-stone-600 dark:text-stone-300 tabular-nums">
                                @php
                                    $endDate = $tenant->status === 'trial' ? $tenant->trial_ends_at : $tenant->expires_at;
                                    $daysLeft = $endDate ? (int) now()->startOfDay()->diffInDays($endDate->copy()->startOfDay(), false) : null;
                                @endphp
                                @if ($endDate)
                                    <div>
                                        {{ $endDate->format('d M Y') }}
                                        @if ($tenant->status === 'trial')
                                            <span class="text-stone-400">(Trial)</span>
                                        @endif
                                    </div>
                                    @if ($daysLeft !== null)
                                        @if ($daysLeft < 0)
                                            <span class="inline-block mt-0.5 text-[10px] font-semibold text-rose-600 dark:text-rose-400">Lewat {{ abs($daysLeft) }} hari</span>
                                        @elseif ($daysLeft === 0)
                                            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">Berakhir hari ini</span>
                                        @elseif ($daysLeft <= 7)
                                            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">Sisa {{ $daysLeft }} hari &middot; Follow-up</span>
                                        @else
                                            <span class="inline-block mt-0.5 text-[10px] text-stone-400">Sisa {{ $daysLeft }} hari</span>
                                        @endif
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if (filled($tenant->owner_phone))
                                        <a href="{{ $this->buildFollowUpWaUrl($tenant) }}" target="_blank"
                                           title="Follow-up via WhatsApp"
                                           aria-label="Follow-up via WhatsApp"
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" /></svg>
                                        </a>
                                    @endif

                                    <button type="button" wire:click="openDetailModal({{ $tenant->id }})"
                                            title="Detail & Kirim Email Follow-up"
                                            aria-label="Detail & Kirim Email Follow-up"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-stone-200 dark:border-white/15 text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>
                                    </button>

                                    <button wire:click="toggleStatus({{ $tenant->id }})"
                                            title="{{ $tenant->status === 'suspended' ? 'Aktifkan Outlet' : 'Suspend Outlet' }}"
                                            aria-label="{{ $tenant->status === 'suspended' ? 'Aktifkan Outlet' : 'Suspend Outlet' }}"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg border transition cursor-pointer {{ $tenant->status === 'suspended' ? 'border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/30' : 'border-rose-200 dark:border-rose-800/60 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30' }}">
                                        @if ($tenant->status === 'suspended')
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                        @else
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                                        @endif
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-xs text-stone-500 dark:text-stone-400">Belum ada tenant terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tenants->hasPages())
            <div class="px-5 py-3 border-t border-stone-200/80 dark:border-white/10">
                {{ $tenants->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Detail & Follow-up Outlet --}}
    @if ($detailTenant)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#141A18] rounded-2xl border border-stone-200 dark:border-white/10 w-full max-w-lg shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-stone-200/80 dark:border-white/10 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-stone-900 dark:text-white">{{ $detailTenant->name }}</h3>
                        <p class="text-[11px] text-stone-400 font-mono mt-0.5">Kode Outlet: {{ $detailTenant->slug }}</p>
                    </div>
                    <button type="button" wire:click="closeDetailModal" class="text-stone-400 hover:text-stone-700 dark:hover:text-white cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <div class="p-5 space-y-4">
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-stone-50 dark:bg-white/[0.03] border border-stone-200/70 dark:border-white/10">
                            <div class="text-[10px] uppercase tracking-wider text-stone-400 font-semibold">Owner</div>
                            <div class="font-semibold text-stone-900 dark:text-white mt-0.5">{{ $detailTenant->owner_name ?: '-' }}</div>
                            <div class="text-[11px] text-stone-500 dark:text-stone-400 truncate">{{ $detailTenant->owner_email ?: '-' }}</div>
                            <div class="text-[11px] text-stone-500 dark:text-stone-400 font-mono mt-0.5">{{ $detailTenant->owner_phone ?: '-' }}</div>
                        </div>
                        <div class="p-3 rounded-xl bg-stone-50 dark:bg-white/[0.03] border border-stone-200/70 dark:border-white/10">
                            <div class="text-[10px] uppercase tracking-wider text-stone-400 font-semibold">Paket &amp; Kuota</div>
                            <div class="font-semibold text-stone-900 dark:text-white mt-0.5">{{ $detailTenant->plan?->name ?? 'Starter' }} ({{ ucfirst($detailTenant->status) }})</div>
                            <div class="text-[11px] text-stone-500 dark:text-stone-400 mt-0.5">Menu: <strong>{{ $detailStats['products'] }}</strong> / {{ $detailTenant->plan?->max_products ?? '∞' }}</div>
                            <div class="text-[11px] text-stone-500 dark:text-stone-400">User: <strong>{{ $detailStats['users'] }}</strong> / {{ $detailTenant->plan?->max_users ?? '∞' }}</div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1.5">Catatan Tambahan Follow-up (Opsional)</label>
                        <textarea wire:model="followUpNote" rows="2" placeholder="Contoh: Ada promo potongan khusus untuk upgrade ke paket Pro bulan ini..."
                                  class="w-full rounded-xl border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 text-xs text-stone-900 dark:text-white focus:outline-none focus:border-[#102F15] dark:focus:border-[#D8CBB7]"></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-stone-200/80 dark:border-white/10">
                        @if (filled($detailTenant->owner_phone))
                            <a href="{{ $this->buildFollowUpWaUrl($detailTenant, $followUpNote) }}" target="_blank"
                               class="px-3.5 py-2 rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300 text-xs font-semibold hover:opacity-90 transition">
                                Follow-up via WhatsApp
                            </a>
                        @endif
                        <button type="button" wire:click="sendFollowUpEmail({{ $detailTenant->id }})" wire:loading.attr="disabled"
                                class="px-4 py-2 rounded-xl bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:hover:bg-white text-white dark:text-[#0D1A0F] text-xs font-semibold transition cursor-pointer">
                            <span wire:loading.remove wire:target="sendFollowUpEmail">Kirim Email Follow-up</span>
                            <span wire:loading wire:target="sendFollowUpEmail">Mengirim...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Tambah Tenant --}}
    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
            <div class="w-full max-w-lg bg-white dark:bg-[#151B19] border border-stone-200 dark:border-white/10 rounded-2xl p-6 shadow-xl">
                <h2 class="text-base font-bold text-stone-900 dark:text-white">Onboarding Kafe Baru</h2>
                <form wire:submit="createTenant" class="mt-4 space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Nama Kafe</label>
                        <input type="text" wire:model="shop_name" required class="w-full rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 text-sm text-stone-900 dark:text-white">
                        @error('shop_name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Nama Owner</label>
                            <input type="text" wire:model="owner_name" required class="w-full rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 text-sm text-stone-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">No. HP / WA</label>
                            <input type="text" wire:model="owner_phone" class="w-full rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 text-sm text-stone-900 dark:text-white">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Email Owner</label>
                            <input type="email" wire:model="owner_email" required class="w-full rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 text-sm text-stone-900 dark:text-white">
                            @error('owner_email') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Password Awal</label>
                            <input type="password" wire:model="password" required class="w-full rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 text-sm text-stone-900 dark:text-white">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                            <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Paket</label>
                            <button type="button" @click="open = !open"
                                    class="w-full flex items-center justify-between gap-2 rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 text-sm text-stone-900 dark:text-white cursor-pointer hover:border-stone-300 dark:hover:border-white/20 transition">
                                <span class="truncate">{{ $plans->firstWhere('id', $plan_id)?->name ?? 'Pilih Paket' }}</span>
                                <svg class="w-4 h-4 text-stone-400 shrink-0 transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
                            </button>
                            <div x-show="open" x-cloak
                                 class="absolute left-0 right-0 mt-1.5 z-50 rounded-xl bg-white dark:bg-[#1B2220] border border-stone-200 dark:border-white/10 shadow-xl py-1 overflow-hidden">
                                @foreach ($plans as $plan)
                                    <button type="button"
                                            wire:click="$set('plan_id', {{ $plan->id }})"
                                            @click="open = false"
                                            class="w-full flex items-center justify-between px-3 py-2 text-left text-sm transition cursor-pointer {{ (int) $plan_id === (int) $plan->id ? 'bg-[#102F15]/10 dark:bg-[#D8CBB7]/15 text-[#102F15] dark:text-[#D8CBB7] font-semibold' : 'text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/5' }}">
                                        <span>{{ $plan->name }}</span>
                                        @if ((int) $plan_id === (int) $plan->id)
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                            <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Status Awal</label>
                            <button type="button" @click="open = !open"
                                    class="w-full flex items-center justify-between gap-2 rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 text-sm text-stone-900 dark:text-white cursor-pointer hover:border-stone-300 dark:hover:border-white/20 transition">
                                <span class="truncate">{{ $status === 'active' ? 'Active (30 Hari)' : 'Trial (14 Hari)' }}</span>
                                <svg class="w-4 h-4 text-stone-400 shrink-0 transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
                            </button>
                            <div x-show="open" x-cloak
                                 class="absolute left-0 right-0 mt-1.5 z-50 rounded-xl bg-white dark:bg-[#1B2220] border border-stone-200 dark:border-white/10 shadow-xl py-1 overflow-hidden">
                                @foreach (['trial' => 'Trial (14 Hari)', 'active' => 'Active (30 Hari)'] as $val => $label)
                                    <button type="button"
                                            wire:click="$set('status', '{{ $val }}')"
                                            @click="open = false"
                                            class="w-full flex items-center justify-between px-3 py-2 text-left text-sm transition cursor-pointer {{ $status === $val ? 'bg-[#102F15]/10 dark:bg-[#D8CBB7]/15 text-[#102F15] dark:text-[#D8CBB7] font-semibold' : 'text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/5' }}">
                                        <span>{{ $label }}</span>
                                        @if ($status === $val)
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2.5 pt-2">
                        <button type="button" wire:click="$set('showCreateModal', false)"
                                class="px-4 py-2 rounded-lg border border-stone-200 dark:border-white/10 text-xs font-medium text-stone-700 dark:text-stone-300 hover:bg-stone-50 dark:hover:bg-white/5 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-2 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:text-[#0D1A0F] text-white text-xs font-semibold cursor-pointer">
                            Simpan Tenant
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
