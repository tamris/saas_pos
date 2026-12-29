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
        {{-- Card Header + Toolbar --}}
        <div class="p-4 sm:p-5 border-b border-stone-200/80 dark:border-white/10 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm sm:text-[15px] font-semibold text-stone-900 dark:text-white">Daftar Tenant Coffee Shop</h2>
                    <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">Kelola langganan, perpanjang masa aktif, dan onboarding kafe baru.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="flex items-center gap-2 h-9 px-3 flex-1 sm:w-64 rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50/70 dark:bg-[#1B2220] focus-within:border-[#102F15] dark:focus-within:border-[#D8CBB7] transition">
                        <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari kafe atau email..."
                               class="w-full bg-transparent border-0 p-0 text-xs text-stone-900 dark:text-white placeholder-stone-400 focus:ring-0 focus:outline-none">
                    </div>

                    <button wire:click="openCreateModal"
                            class="h-9 px-3.5 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:hover:bg-white text-white dark:text-[#0D1A0F] text-xs font-semibold transition cursor-pointer shrink-0 inline-flex items-center">
                        + Tambah Kafe
                    </button>
                </div>
            </div>

            {{-- Status Filter Tabs (Exact noli_coffee pill style) --}}
            <div class="flex flex-wrap items-center gap-1.5">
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
                            class="px-3 py-1 rounded-lg text-xs font-medium transition cursor-pointer inline-flex items-center gap-1.5 {{ $statusFilter === $val ? 'bg-[#102F15] text-white dark:bg-[#D8CBB7] dark:text-[#0D1A0F] font-semibold' : 'bg-stone-100 dark:bg-white/[0.05] text-stone-600 dark:text-stone-300 hover:bg-stone-200/70 dark:hover:bg-white/10' }}">
                        <span>{{ $label }}</span>
                        <span class="text-[10px] px-1.5 py-0.2 rounded bg-black/10 dark:bg-black/20 tabular-nums">{{ $count }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200/80 dark:divide-white/10 text-sm">
                <thead class="bg-stone-50/70 dark:bg-white/[0.02] text-left text-[11px] font-semibold text-stone-500 dark:text-stone-400 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3">Kafe</th>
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
                                @if ($tenant->status === 'trial' && $tenant->trial_ends_at)
                                    {{ $tenant->trial_ends_at->format('d M Y') }} <span class="text-stone-400">(Trial)</span>
                                @elseif ($tenant->expires_at)
                                    {{ $tenant->expires_at->format('d M Y') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <button wire:click="toggleStatus({{ $tenant->id }})"
                                        title="{{ $tenant->status === 'suspended' ? 'Aktifkan Kafe' : 'Suspend Kafe' }}"
                                        aria-label="{{ $tenant->status === 'suspended' ? 'Aktifkan Kafe' : 'Suspend Kafe' }}"
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg border transition cursor-pointer {{ $tenant->status === 'suspended' ? 'border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/30' : 'border-rose-200 dark:border-rose-800/60 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30' }}">
                                    @if ($tenant->status === 'suspended')
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    @else
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                                    @endif
                                </button>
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
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Paket</label>
                            <select wire:model="plan_id" class="w-full rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 text-sm text-stone-900 dark:text-white">
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Status Awal</label>
                            <select wire:model="status" class="w-full rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 text-sm text-stone-900 dark:text-white">
                                <option value="trial">Trial (14 Hari)</option>
                                <option value="active">Active (30 Hari)</option>
                            </select>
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
