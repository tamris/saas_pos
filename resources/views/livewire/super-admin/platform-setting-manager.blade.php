@php
    $selectedTrialPlan = $plans->firstWhere('id', (int) $trial_plan_id);
@endphp

<div class="w-full space-y-6" x-data="{ activeTab: 'support' }">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-stone-900 dark:text-white tracking-tight">Pengaturan Platform</h1>
            <p class="text-xs sm:text-sm text-stone-500 dark:text-stone-400 mt-0.5">
                Kontak support, aturan trial, kontrol registrasi, dan pengumuman global outlet.
            </p>
        </div>
    </div>

    @include('livewire.super-admin.partials.flash-banner')

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        {{-- KOLOM KIRI: FORM TABBED (8 COLS) --}}
        <div class="xl:col-span-8 bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 transition-colors">
            {{-- Tab Navigation --}}
            <div class="px-5 sm:px-6 pt-2 pb-0 border-b border-stone-200/80 dark:border-white/10">
                <div class="flex items-center gap-1 overflow-x-auto -mb-px">
                    <button type="button" @click="activeTab = 'support'"
                        :class="activeTab === 'support' ? 'border-[#102F15] dark:border-[#D8CBB7] text-stone-900 dark:text-white font-semibold' : 'border-transparent text-stone-500 dark:text-stone-400 hover:text-stone-800 dark:hover:text-stone-200'"
                        class="px-3.5 py-2.5 text-xs border-b-2 transition-colors whitespace-nowrap cursor-pointer">
                        Kontak &amp; Support
                    </button>
                    <button type="button" @click="activeTab = 'trial'"
                        :class="activeTab === 'trial' ? 'border-[#102F15] dark:border-[#D8CBB7] text-stone-900 dark:text-white font-semibold' : 'border-transparent text-stone-500 dark:text-stone-400 hover:text-stone-800 dark:hover:text-stone-200'"
                        class="px-3.5 py-2.5 text-xs border-b-2 transition-colors whitespace-nowrap cursor-pointer">
                        Trial &amp; Registrasi
                    </button>
                    <button type="button" @click="activeTab = 'announcement'"
                        :class="activeTab === 'announcement' ? 'border-[#102F15] dark:border-[#D8CBB7] text-stone-900 dark:text-white font-semibold' : 'border-transparent text-stone-500 dark:text-stone-400 hover:text-stone-800 dark:hover:text-stone-200'"
                        class="px-3.5 py-2.5 text-xs border-b-2 transition-colors whitespace-nowrap cursor-pointer inline-flex items-center gap-1.5">
                        <span>Pengumuman Global</span>
                        @if ($announcement_enabled)
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        @endif
                    </button>
                </div>
            </div>

            <form wire:submit="save">
                <div class="p-5 sm:p-6">
                    {{-- TAB 1: KONTAK & SUPPORT --}}
                    <div x-show="activeTab === 'support'" class="space-y-5">
                        <div x-data="{
                            wa: @entangle('support_whatsapp').live,
                            formatWa(val) {
                                let d = String(val || '').replace(/\D/g, '');
                                const maxLen = d.startsWith('62') ? 14 : 13;
                                d = d.slice(0, maxLen);
                                if (d.length > 8) {
                                    this.wa = d.slice(0, 4) + '-' + d.slice(4, 8) + '-' + d.slice(8);
                                } else if (d.length > 4) {
                                    this.wa = d.slice(0, 4) + '-' + d.slice(4);
                                } else {
                                    this.wa = d;
                                }
                            }
                        }" x-init="if (wa) formatWa(wa)">
                            <label for="support_whatsapp" class="block text-xs font-semibold text-stone-700 dark:text-stone-200 mb-1.5">
                                Nomor WhatsApp Admin (Konfirmasi Billing)
                            </label>
                            <input
                                id="support_whatsapp"
                                type="tel"
                                inputmode="numeric"
                                x-model="wa"
                                @input="formatWa($event.target.value)"
                                placeholder="0812-3456-7890"
                                class="w-full rounded-xl border border-stone-200 dark:border-white/15 bg-stone-50/60 dark:bg-[#0F1412] px-3.5 py-2.5 text-sm text-stone-900 dark:text-white tabular-nums focus:bg-white dark:focus:bg-[#0F1412] focus:border-[#102F15] dark:focus:border-[#D8CBB7] focus:outline-none transition"
                            >
                            @error('support_whatsapp')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                            <p class="mt-1.5 text-[11px] text-stone-500 dark:text-stone-400">
                                Otomatis dinormalisasi ke format <code class="font-mono">628...</code>.
                                @if ($normalizedPreview !== '')
                                    Link aktif: <a href="https://wa.me/{{ $normalizedPreview }}" target="_blank" class="font-mono text-[#102F15] dark:text-[#D8CBB7] hover:underline">wa.me/{{ $normalizedPreview }}</a>
                                @endif
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="support_name" class="block text-xs font-semibold text-stone-700 dark:text-stone-200 mb-1.5">
                                    Nama Admin / Support
                                </label>
                                <input
                                    id="support_name"
                                    type="text"
                                    wire:model.live="support_name"
                                    placeholder="Admin Tak Kasirin"
                                    class="w-full rounded-xl border border-stone-200 dark:border-white/15 bg-stone-50/60 dark:bg-[#0F1412] px-3.5 py-2.5 text-sm text-stone-900 dark:text-white focus:bg-white dark:focus:bg-[#0F1412] focus:border-[#102F15] dark:focus:border-[#D8CBB7] focus:outline-none transition"
                                >
                                @error('support_name')
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="support_email" class="block text-xs font-semibold text-stone-700 dark:text-stone-200 mb-1.5">
                                    Email Support Resmi
                                </label>
                                <input
                                    id="support_email"
                                    type="email"
                                    wire:model.live="support_email"
                                    placeholder="support@takkasirin.id"
                                    class="w-full rounded-xl border border-stone-200 dark:border-white/15 bg-stone-50/60 dark:bg-[#0F1412] px-3.5 py-2.5 text-sm text-stone-900 dark:text-white focus:bg-white dark:focus:bg-[#0F1412] focus:border-[#102F15] dark:focus:border-[#D8CBB7] focus:outline-none transition"
                                >
                                @error('support_email')
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- TAB 2: TRIAL & REGISTRASI --}}
                    <div x-show="activeTab === 'trial'" x-cloak class="space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="sm:col-span-2"
                                 x-data="{
                                     open: false,
                                     selectedId: @entangle('trial_plan_id').live,
                                     options: @js($plans->map(fn ($p) => [
                                         'id' => $p->id,
                                         'label' => $p->name . ' (Rp ' . number_format((float) $p->price_monthly, 0, ',', '.') . '/bln)',
                                     ])->values()),
                                     get selectedLabel() {
                                         const found = this.options.find(o => Number(o.id) === Number(this.selectedId));
                                         return found ? found.label : 'Pilih paket trial';
                                     }
                                 }"
                                 @click.outside="open = false">
                                <label class="block text-xs font-semibold text-stone-700 dark:text-stone-200 mb-1.5">
                                    Paket Default Trial
                                </label>
                                <div class="relative">
                                    <button type="button" @click="open = !open"
                                            class="w-full flex items-center justify-between gap-2 rounded-xl border border-stone-200 dark:border-white/15 bg-stone-50/60 dark:bg-[#0F1412] px-3.5 py-2.5 text-sm text-stone-900 dark:text-white hover:border-stone-300 dark:hover:border-white/25 focus:bg-white dark:focus:bg-[#0F1412] focus:border-[#102F15] dark:focus:border-[#D8CBB7] focus:outline-none transition cursor-pointer">
                                        <span class="truncate" x-text="selectedLabel"></span>
                                        <svg class="w-4 h-4 text-stone-400 shrink-0 transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                    <div x-show="open" x-transition.opacity.duration.120ms x-cloak
                                         class="absolute z-30 mt-1.5 w-full rounded-xl bg-white dark:bg-[#1B2220] border border-stone-200 dark:border-white/10 shadow-lg py-1 overflow-hidden">
                                        <template x-for="opt in options" :key="opt.id">
                                            <button type="button"
                                                    @click="selectedId = opt.id; open = false"
                                                    class="w-full px-3.5 py-2 text-left text-xs sm:text-sm flex items-center justify-between gap-2 hover:bg-stone-100 dark:hover:bg-white/5 transition cursor-pointer"
                                                    :class="Number(selectedId) === Number(opt.id) ? 'font-semibold text-[#102F15] dark:text-[#D8CBB7] bg-stone-50 dark:bg-white/[0.04]' : 'text-stone-700 dark:text-stone-200'">
                                                <span class="truncate" x-text="opt.label"></span>
                                                <svg x-show="Number(selectedId) === Number(opt.id)" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                </svg>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                                @error('trial_plan_id')
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="trial_days" class="block text-xs font-semibold text-stone-700 dark:text-stone-200 mb-1.5">
                                    Masa Aktif Trial
                                </label>
                                <div class="relative">
                                    <input
                                        id="trial_days"
                                        type="number"
                                        min="1"
                                        max="90"
                                        wire:model.live="trial_days"
                                        class="w-full rounded-xl border border-stone-200 dark:border-white/15 bg-stone-50/60 dark:bg-[#0F1412] px-3.5 py-2.5 pr-12 text-sm text-stone-900 dark:text-white tabular-nums focus:bg-white dark:focus:bg-[#0F1412] focus:border-[#102F15] dark:focus:border-[#D8CBB7] focus:outline-none transition"
                                    >
                                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-stone-400">hari</span>
                                </div>
                                @error('trial_days')
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="pt-4 border-t border-stone-100 dark:border-white/10 flex items-center justify-between gap-4">
                            <div>
                                <div class="text-xs font-semibold text-stone-900 dark:text-white">Buka Pendaftaran Outlet Baru</div>
                                <div class="text-[11px] text-stone-500 dark:text-stone-400 mt-0.5">
                                    Matikan sementara jika sedang maintenance besar atau ingin menutup halaman daftar publik.
                                </div>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                aria-checked="{{ $registration_open ? 'true' : 'false' }}"
                                wire:click="$toggle('registration_open')"
                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none {{ $registration_open ? 'bg-[#102F15] dark:bg-[#D8CBB7]' : 'bg-stone-300 dark:bg-white/20' }}"
                            >
                                <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white dark:bg-[#0F1412] shadow-xs transition duration-200 {{ $registration_open ? 'translate-x-5' : 'translate-x-0' }}"></span>
                            </button>
                        </div>

                        <div class="pt-4 border-t border-stone-100 dark:border-white/10 flex items-center justify-between gap-4">
                            <div>
                                <label for="followup_warning_days" class="block text-xs font-semibold text-stone-900 dark:text-white">
                                    Batas Hari Pengingat Follow-up
                                </label>
                                <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-0.5">
                                    Tampilkan badge peringatan di Daftar Tenant sebelum masa aktif outlet habis.
                                </p>
                            </div>
                            <div class="relative w-28 shrink-0">
                                <input
                                    id="followup_warning_days"
                                    type="number"
                                    min="1"
                                    max="30"
                                    wire:model.live="followup_warning_days"
                                    class="w-full rounded-xl border border-stone-200 dark:border-white/15 bg-stone-50/60 dark:bg-[#0F1412] px-3 py-2 pr-11 text-sm text-stone-900 dark:text-white tabular-nums focus:bg-white dark:focus:bg-[#0F1412] focus:border-[#102F15] dark:focus:border-[#D8CBB7] focus:outline-none transition"
                                >
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-stone-400">hari</span>
                            </div>
                        </div>
                        @error('followup_warning_days')
                            <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- TAB 3: PENGUMUMAN GLOBAL --}}
                    <div x-show="activeTab === 'announcement'" x-cloak class="space-y-4">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <div class="text-xs font-semibold text-stone-900 dark:text-white">Aktifkan Banner Pengumuman</div>
                                <div class="text-[11px] text-stone-500 dark:text-stone-400 mt-0.5">
                                    Tampil tipis di bagian paling atas Back Office seluruh outlet.
                                </div>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                aria-checked="{{ $announcement_enabled ? 'true' : 'false' }}"
                                wire:click="$toggle('announcement_enabled')"
                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none {{ $announcement_enabled ? 'bg-[#102F15] dark:bg-[#D8CBB7]' : 'bg-stone-300 dark:bg-white/20' }}"
                            >
                                <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white dark:bg-[#0F1412] shadow-xs transition duration-200 {{ $announcement_enabled ? 'translate-x-5' : 'translate-x-0' }}"></span>
                            </button>
                        </div>

                        <div>
                            <label for="announcement_text" class="block text-xs font-semibold text-stone-700 dark:text-stone-200 mb-1.5">
                                Isi Pengumuman
                            </label>
                            <textarea
                                id="announcement_text"
                                wire:model.live="announcement_text"
                                rows="3"
                                maxlength="240"
                                placeholder="Tulis pengumuman singkat untuk seluruh outlet..."
                                class="w-full rounded-xl border border-stone-200 dark:border-white/15 bg-stone-50/60 dark:bg-[#0F1412] px-3.5 py-2.5 text-sm text-stone-900 dark:text-white focus:bg-white dark:focus:bg-[#0F1412] focus:border-[#102F15] dark:focus:border-[#D8CBB7] focus:outline-none transition"
                            ></textarea>
                            @error('announcement_text')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($announcement_enabled && trim($announcement_text) !== '')
                            <div class="rounded-xl overflow-hidden border border-stone-200/80 dark:border-white/10">
                                <div class="px-3 py-1 bg-stone-100 dark:bg-white/5 text-[10px] font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">
                                    Pratinjau di Back Office Outlet
                                </div>
                                <div class="bg-[#102F15] text-[#D8CBB7] text-xs font-medium px-4 py-2 text-center">
                                    {{ $announcement_text }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Footer Action Bar --}}
                <div class="px-5 sm:px-6 py-3.5 bg-stone-50 dark:bg-white/[0.02] border-t border-stone-200/80 dark:border-white/10 rounded-b-xl flex items-center justify-end">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="px-5 py-2.5 rounded-xl bg-[#102F15] hover:bg-[#194420] dark:bg-[#D8CBB7] dark:hover:bg-white text-white dark:text-[#0D1A0F] text-xs sm:text-sm font-semibold transition cursor-pointer disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="save">Simpan Pengaturan</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- KOLOM KANAN: RINGKASAN KONFIGURASI AKTIF (4 COLS) --}}
        <div class="xl:col-span-4 bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100 dark:border-white/10">
                <h2 class="text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">Ringkasan Konfigurasi</h2>
            </div>
            <div class="p-5 divide-y divide-stone-100 dark:divide-white/10 text-xs">
                <div class="pb-3.5 flex items-center justify-between gap-3">
                    <span class="text-stone-500 dark:text-stone-400">Pendaftaran Publik</span>
                    <span class="px-2 py-0.5 rounded-md font-semibold {{ $registration_open ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' }}">
                        {{ $registration_open ? 'Dibuka' : 'Ditutup' }}
                    </span>
                </div>
                <div class="py-3.5 flex items-center justify-between gap-3">
                    <span class="text-stone-500 dark:text-stone-400">Default Trial</span>
                    <span class="font-semibold text-stone-900 dark:text-white tabular-nums">
                        {{ $selectedTrialPlan?->name ?? 'Starter' }} &middot; {{ $trial_days }} hari
                    </span>
                </div>
                <div class="py-3.5 flex items-center justify-between gap-3">
                    <span class="text-stone-500 dark:text-stone-400">Pengingat Follow-up</span>
                    <span class="font-semibold text-stone-900 dark:text-white tabular-nums">
                        &le; {{ $followup_warning_days }} hari
                    </span>
                </div>
                <div class="py-3.5 flex items-center justify-between gap-3">
                    <span class="text-stone-500 dark:text-stone-400">Banner Global</span>
                    <span class="px-2 py-0.5 rounded-md font-semibold {{ $announcement_enabled ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-stone-100 text-stone-500 dark:bg-white/10 dark:text-stone-400' }}">
                        {{ $announcement_enabled ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <div class="pt-3.5 space-y-1.5">
                    <div class="text-stone-500 dark:text-stone-400">Kontak Support</div>
                    <div class="font-semibold text-stone-900 dark:text-white truncate">{{ $support_name ?: '-' }}</div>
                    <div class="font-mono text-[11px] text-stone-500 dark:text-stone-400 truncate">{{ $normalizedPreview ?: '-' }}</div>
                    <div class="text-[11px] text-stone-500 dark:text-stone-400 truncate">{{ $support_email ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
