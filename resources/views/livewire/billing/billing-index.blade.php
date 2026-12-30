<div class="min-h-screen bg-[#F7F7F5] dark:bg-[#0D1110] transition-colors duration-200">
    @include('livewire.includes.sidebar')

    <div class="main-content-layout flex flex-col min-h-screen">
        @include('livewire.includes.header', ['title' => 'Langganan & Tagihan'])

        <main class="flex-1 p-4 sm:p-6">
            @include('livewire.includes.flash-toast')

            <div class="space-y-6 max-w-6xl mx-auto">
                @if (! $tenant->isActive())
                    <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/70 text-xs sm:text-sm text-rose-800 dark:text-rose-200 leading-relaxed">
                        @if ($tenant->status === 'suspended')
                            <strong>Akses langganan Anda sedang dinonaktifkan sementara.</strong>
                            Hubungi Admin atau lakukan perpanjangan paket di bawah ini untuk mengaktifkan kembali seluruh layanan.
                        @else
                            <strong>Masa aktif langganan Anda telah berakhir.</strong>
                            Pilih paket di bawah ini untuk memperpanjang dan melanjutkan akses Back Office serta Apps Kasir - seluruh data Anda tetap tersimpan aman.
                        @endif
                    </div>
                @endif

                {{-- 1. Current Subscription Summary --}}
                <div class="bg-white dark:bg-[#141A18] rounded-2xl border border-stone-200/80 dark:border-white/10 p-5 sm:p-6">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Langganan Aktif</span>
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-semibold
                                    {{ match($tenant->status) {
                                        'active' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
                                        'trial' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                                        default => 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
                                    } }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ match($tenant->status) { 'active' => 'bg-emerald-500', 'trial' => 'bg-amber-500', default => 'bg-rose-500' } }}"></span>
                                    {{ ucfirst($tenant->status) }}
                                </span>
                            </div>
                            <h2 class="text-2xl font-bold text-stone-900 dark:text-white tracking-tight">Paket {{ $tenant->plan?->name ?? 'Starter' }}</h2>
                            <p class="text-xs text-stone-500 dark:text-stone-400">
                                @if ($tenant->status === 'trial' && $tenant->trial_ends_at)
                                    Masa trial berakhir pada <strong class="text-stone-800 dark:text-stone-200">{{ $tenant->trial_ends_at->format('d M Y') }}</strong>
                                @elseif ($tenant->expires_at)
                                    Berlaku hingga <strong class="text-stone-800 dark:text-stone-200">{{ $tenant->expires_at->format('d M Y') }}</strong>
                                @else
                                    Belum ada masa aktif.
                                @endif
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-3 sm:w-auto">
                            <div class="px-4 py-3 rounded-xl bg-stone-50 dark:bg-white/[0.03] border border-stone-200/70 dark:border-white/[0.07]">
                                <div class="text-[10px] font-semibold uppercase tracking-wider text-stone-400">Kuota User</div>
                                <div class="mt-1 text-base font-bold text-stone-900 dark:text-white tabular-nums">{{ $tenant->plan?->max_users ?? 3 }} akun</div>
                            </div>
                            <div class="px-4 py-3 rounded-xl bg-stone-50 dark:bg-white/[0.03] border border-stone-200/70 dark:border-white/[0.07]">
                                <div class="text-[10px] font-semibold uppercase tracking-wider text-stone-400">Kuota Menu</div>
                                <div class="mt-1 text-base font-bold text-stone-900 dark:text-white tabular-nums">{{ $tenant->plan?->max_products ?? 'Unlimited' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Pending Invoice OR Visual Plan Picker --}}
                @if ($pendingSubscription)
                    <div class="bg-[#102F15] text-white rounded-2xl p-6 border border-white/10 space-y-5 shadow-lg">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-white/15 pb-4">
                            <div>
                                <span class="text-[11px] font-mono text-[#D8CBB7]">MENUNGGU PEMBAYARAN TRANSFER</span>
                                <h3 class="text-lg font-bold mt-0.5">{{ $pendingSubscription->invoice_number }} &middot; Paket {{ $pendingSubscription->plan?->name }}</h3>
                            </div>
                            <div class="text-2xl font-extrabold tabular-nums text-[#D8CBB7]">
                                Rp {{ number_format((float) $pendingSubscription->amount, 0, ',', '.') }}
                            </div>
                        </div>

                        @php
                            $bankAccounts = \App\Models\PlatformBankAccount::active()->get()->map(fn ($b) => [
                                'id' => $b->id,
                                'bank_name' => $b->bank_name,
                                'account_number' => $b->account_number,
                                'account_name' => $b->account_name,
                            ])->values();
                            $amountFmt = number_format((float) $pendingSubscription->amount, 0, ',', '.');
                        @endphp

                        <div x-data="{
                            banks: @js($bankAccounts),
                            selectedIdx: 0,
                            copied: false,
                            get activeBank() {
                                return this.banks[this.selectedIdx] || { bank_name: 'BCA', account_number: '1234567890', account_name: 'Tak Kasirin' };
                            },
                            get formattedAccountNumber() {
                                const digits = String(this.activeBank.account_number || '').replace(/\s+/g, '');
                                return digits.replace(/(.{4})(?=.)/g, '$1 ');
                            },
                            get waUrl() {
                                const msg = `Halo {{ $supportName }}, saya ingin konfirmasi pembayaran invoice {{ $pendingSubscription->invoice_number }} untuk outlet {{ $tenant->name }} sebesar Rp {{ $amountFmt }} ke rekening ${this.activeBank.bank_name} (${this.formattedAccountNumber}).`;
                                return 'https://wa.me/{{ $supportWhatsapp }}?text=' + encodeURIComponent(msg);
                            }
                        }" class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs">
                            <div class="bg-white/[0.07] border border-white/10 rounded-xl p-4 space-y-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="text-[#D8CBB7] font-semibold uppercase tracking-wider text-[10px]">Rekening Tujuan Transfer</div>
                                    <template x-if="banks.length > 1">
                                        <div class="flex flex-wrap gap-1">
                                            <template x-for="(b, idx) in banks" :key="b.id">
                                                <button type="button"
                                                        @click="selectedIdx = idx; copied = false"
                                                        class="px-2.5 py-1 rounded-md text-[11px] font-semibold transition cursor-pointer"
                                                        :class="selectedIdx === idx ? 'bg-[#D8CBB7] text-[#0D1A0F]' : 'bg-white/10 text-white/75 hover:bg-white/20'"
                                                        x-text="b.bank_name">
                                                </button>
                                            </template>
                                        </div>
                                    </template>
                                </div>

                                <div class="flex items-center justify-between gap-3 pt-1 border-t border-white/10">
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-semibold text-[#D8CBB7]/90 uppercase tracking-wider" x-text="activeBank.bank_name"></div>
                                        <div class="text-lg font-extrabold font-mono tracking-wider text-white mt-0.5 tabular-nums" x-text="formattedAccountNumber"></div>
                                        <div class="text-[11px] text-stone-300 mt-0.5" x-text="'a.n. ' + activeBank.account_name"></div>
                                    </div>
                                    <button type="button"
                                            @click="navigator.clipboard.writeText(activeBank.account_number.replace(/\s+/g, '')); copied = true; setTimeout(() => copied = false, 2000)"
                                            class="px-3.5 py-2 rounded-lg bg-white/15 hover:bg-white/25 text-white text-[11px] font-semibold transition cursor-pointer shrink-0">
                                        <span x-text="copied ? 'Tersalin!' : 'Salin No. Rek'">Salin No. Rek</span>
                                    </button>
                                </div>
                            </div>
                            <div class="flex flex-col justify-between gap-3">
                                <p class="text-stone-300 leading-relaxed">
                                    Setelah transfer, kirim bukti transfer ke WhatsApp Admin agar paket dan masa aktif outlet Anda langsung diaktifkan.
                                </p>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a :href="waUrl" target="_blank"
                                       class="px-4 py-2 rounded-lg bg-[#D8CBB7] hover:bg-white text-[#0D1A0F] font-semibold transition">
                                        Konfirmasi via WhatsApp
                                    </a>
                                    <button type="button" wire:click="cancelInvoice({{ $pendingSubscription->id }})"
                                            class="px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-white font-medium cursor-pointer transition">
                                        Batalkan Invoice
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm sm:text-base font-bold text-stone-900 dark:text-white">Perpanjang atau Upgrade Paket</h3>
                                <p class="text-xs text-stone-500 dark:text-stone-400">Pembayaran via Transfer Bank &middot; diverifikasi langsung oleh Admin.</p>
                            </div>

                            {{-- High-Contrast Bulanan / Tahunan Toggle Pill --}}
                            <div class="inline-flex p-1 rounded-xl bg-stone-200/80 dark:bg-[#141A18] border border-stone-200 dark:border-white/15 self-start">
                                <button type="button" wire:click="$set('billingCycle', 'monthly')"
                                        class="px-4 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $billingCycle === 'monthly' ? 'bg-[#102F15] text-white dark:bg-[#D8CBB7] dark:text-[#0D1A0F] shadow-sm' : 'text-stone-600 dark:text-stone-400 hover:text-stone-900 dark:hover:text-white' }}">
                                    Bulanan
                                </button>
                                <button type="button" wire:click="$set('billingCycle', 'yearly')"
                                        class="px-4 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $billingCycle === 'yearly' ? 'bg-[#102F15] text-white dark:bg-[#D8CBB7] dark:text-[#0D1A0F] shadow-sm' : 'text-stone-600 dark:text-stone-400 hover:text-stone-900 dark:hover:text-white' }}">
                                    Tahunan
                                </button>
                            </div>
                        </div>

                        {{-- 3 Visual Plan Cards --}}
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            @foreach ($plans as $plan)
                                @php
                                    $isCurrent = $tenant->plan_id === $plan->id;
                                    $isPro = $plan->slug === 'pro';
                                    $monthlyPrice = (float) $plan->price_monthly;
                                    $yearlyNormalPrice = $monthlyPrice * 12;
                                    $displayPrice = $billingCycle === 'yearly' && $plan->price_yearly
                                        ? (float) $plan->price_yearly
                                        : $monthlyPrice;
                                    $planFeatures = [
                                        ["Maksimal {$plan->max_users} akun user / kasir", true],
                                        [$plan->max_products ? "Maksimal {$plan->max_products} menu aktif" : 'Menu aktif unlimited', true],
                                        ['Apps Kasir Offline-First & Multi-Printer', true],
                                        ['Add-ons, Bahan Baku, Resep & HPP Otomatis', $plan->hasFeature('inventory_hpp')],
                                        ['Pajak (PB1/PPN), Member Card & Poin Loyalti', $plan->hasFeature('loyalty')],
                                        ['Notifikasi Telegram Owner', $plan->hasFeature('telegram')],
                                    ];
                                @endphp
                                <div class="rounded-2xl p-5 flex flex-col justify-between border transition {{ $isPro ? 'bg-[#102F15] text-white border-[#102F15]' : 'bg-white dark:bg-[#141A18] text-stone-900 dark:text-white border-stone-200/80 dark:border-white/10' }}">
                                    <div>
                                        <div class="flex items-center justify-between gap-2">
                                            <h4 class="text-base font-bold">{{ $plan->name }}</h4>
                                            @if ($isCurrent)
                                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-md {{ $isPro ? 'bg-white/15 text-[#D8CBB7]' : 'bg-stone-100 dark:bg-white/10 text-stone-600 dark:text-stone-300' }}">
                                                    Paket Saat Ini
                                                </span>
                                            @elseif ($isPro)
                                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-md bg-[#D8CBB7] text-[#0D1A0F]">
                                                    Rekomendasi
                                                </span>
                                            @endif
                                        </div>

                                        <div class="mt-4">
                                            @if ($billingCycle === 'yearly' && $yearlyNormalPrice > $displayPrice)
                                                <div class="text-xs line-through tabular-nums {{ $isPro ? 'text-stone-400' : 'text-stone-400 dark:text-stone-500' }}">
                                                    Rp {{ number_format($yearlyNormalPrice, 0, ',', '.') }}
                                                </div>
                                            @endif
                                            <div class="flex items-baseline gap-1">
                                                <span class="text-2xl font-extrabold tabular-nums">Rp {{ number_format($displayPrice, 0, ',', '.') }}</span>
                                                <span class="text-xs {{ $isPro ? 'text-stone-300' : 'text-stone-500 dark:text-stone-400' }}">/{{ $billingCycle === 'yearly' ? 'tahun' : 'bulan' }}</span>
                                            </div>
                                        </div>

                                        <ul class="mt-5 space-y-2.5 text-xs">
                                            @foreach ($planFeatures as [$label, $included])
                                                <li class="flex items-center gap-2 {{ $included ? '' : ($isPro ? 'text-white/35 line-through' : 'text-stone-400 dark:text-stone-600 line-through') }}">
                                                    @if ($included)
                                                        <svg class="w-3.5 h-3.5 shrink-0 {{ $isPro ? 'text-[#D8CBB7]' : 'text-emerald-600 dark:text-emerald-400' }}" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                                    @else
                                                        <svg class="w-3.5 h-3.5 shrink-0 opacity-40" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                                    @endif
                                                    <span>{{ $label }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>

                                    @php
                                        $isLowerTier = $tenant->isActive() && $tenant->plan && ((float) $plan->price_monthly < (float) $tenant->plan->price_monthly);
                                    @endphp
                                    @if ($isLowerTier)
                                        <button type="button" disabled
                                                class="mt-6 w-full py-2.5 px-4 rounded-xl text-xs font-semibold bg-stone-100 dark:bg-white/5 text-stone-400 dark:text-stone-500 border border-stone-200/70 dark:border-white/10 cursor-not-allowed">
                                            Sudah Termasuk di Paket Anda
                                        </button>
                                    @else
                                        <button type="button" wire:click="selectAndCreateInvoice({{ $plan->id }})"
                                                class="mt-6 w-full py-2.5 px-4 rounded-xl text-xs font-semibold transition cursor-pointer {{ $isPro ? 'bg-[#D8CBB7] hover:bg-white text-[#0D1A0F]' : 'bg-[#102F15] hover:bg-[#194320] dark:bg-white/10 dark:hover:bg-white/15 text-white' }}">
                                            {{ $isCurrent ? 'Perpanjang ' . $plan->name : 'Upgrade ke ' . $plan->name }}
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- 3. Invoice History --}}
                <div class="bg-white dark:bg-[#141A18] rounded-2xl border border-stone-200/80 dark:border-white/10 overflow-hidden">
                    <div class="px-5 py-4 border-b border-stone-200/80 dark:border-white/10">
                        <h3 class="text-sm font-semibold text-stone-900 dark:text-white">Riwayat Tagihan</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-stone-200/80 dark:divide-white/10 text-xs">
                            <thead class="bg-stone-50/70 dark:bg-white/[0.02] text-left text-[11px] font-semibold text-stone-500 dark:text-stone-400 uppercase tracking-wider">
                                <tr>
                                    <th class="px-5 py-3">Invoice</th>
                                    <th class="px-5 py-3">Paket</th>
                                    <th class="px-5 py-3">Nominal</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100 dark:divide-white/[0.06]">
                                @forelse ($subscriptions as $sub)
                                    <tr>
                                        <td class="px-5 py-3.5 font-mono font-semibold text-stone-900 dark:text-white">{{ $sub->invoice_number }}</td>
                                        <td class="px-5 py-3.5 text-stone-600 dark:text-stone-300">{{ $sub->plan?->name }} ({{ $sub->billing_cycle }})</td>
                                        <td class="px-5 py-3.5 font-semibold tabular-nums text-stone-900 dark:text-white">Rp {{ number_format((float) $sub->amount, 0, ',', '.') }}</td>
                                        <td class="px-5 py-3.5">
                                            <span class="px-2 py-0.5 rounded-md font-semibold {{ match($sub->status) { 'paid' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300', 'pending' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300', default => 'bg-stone-100 text-stone-600 dark:bg-white/10 dark:text-stone-400' } }}">
                                                {{ strtoupper($sub->status) }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 text-stone-500 dark:text-stone-400 tabular-nums">{{ $sub->created_at->format('d M Y H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-10 text-center text-stone-500 dark:text-stone-400">Belum ada riwayat tagihan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
