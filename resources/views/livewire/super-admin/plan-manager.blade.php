<div class="space-y-5">
    @if (session('status'))
        <div class="px-4 py-3 rounded-xl bg-[#EBF2EC] dark:bg-emerald-950/40 border border-[#102F15]/20 dark:border-emerald-800 text-xs font-medium text-[#102F15] dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach ($plans as $plan)
            <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 p-5 flex flex-col justify-between space-y-5">
                <div>
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-bold text-stone-900 dark:text-white">{{ $plan->name }}</h3>
                        <span class="text-[11px] px-2 py-0.5 rounded-md bg-stone-100 dark:bg-white/10 text-stone-600 dark:text-stone-300 tabular-nums">
                            {{ $plan->tenants_count }} kafe
                        </span>
                    </div>

                    <div class="mt-3 space-y-0.5">
                        <div class="text-2xl font-extrabold text-stone-900 dark:text-white tabular-nums">
                            Rp {{ number_format((float) $plan->price_monthly, 0, ',', '.') }}
                            <span class="text-xs font-normal text-stone-400">/bln</span>
                        </div>
                        @if ($plan->price_yearly)
                            <div class="text-xs text-stone-500 dark:text-stone-400 tabular-nums">
                                Tahunan: Rp {{ number_format((float) $plan->price_yearly, 0, ',', '.') }}/thn
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 pt-4 border-t border-stone-100 dark:border-white/[0.06] space-y-2 text-xs text-stone-600 dark:text-stone-300">
                        <div class="flex justify-between"><span>Maks. User</span><strong class="text-stone-900 dark:text-white">{{ $plan->max_users }}</strong></div>
                        <div class="flex justify-between"><span>Maks. Menu</span><strong class="text-stone-900 dark:text-white">{{ $plan->max_products ?? 'Unlimited' }}</strong></div>
                        <div class="flex justify-between"><span>Add-ons, Bahan &amp; HPP</span><strong class="{{ $plan->hasFeature('inventory_hpp') ? 'text-emerald-600 dark:text-emerald-400' : 'text-stone-400' }}">{{ $plan->hasFeature('inventory_hpp') ? 'Aktif' : 'Terkunci' }}</strong></div>
                        <div class="flex justify-between"><span>Pajak, Member &amp; Poin</span><strong class="{{ $plan->hasFeature('loyalty') ? 'text-emerald-600 dark:text-emerald-400' : 'text-stone-400' }}">{{ $plan->hasFeature('loyalty') ? 'Aktif' : 'Terkunci' }}</strong></div>
                        <div class="flex justify-between"><span>Telegram Owner</span><strong class="{{ $plan->hasFeature('telegram') ? 'text-emerald-600 dark:text-emerald-400' : 'text-stone-400' }}">{{ $plan->hasFeature('telegram') ? 'Aktif' : 'Terkunci' }}</strong></div>
                    </div>
                </div>

                <button wire:click="editPlan({{ $plan->id }})"
                        class="w-full py-2 rounded-lg border border-stone-200 dark:border-white/15 bg-stone-50 dark:bg-white/5 hover:bg-stone-100 dark:hover:bg-white/10 text-stone-800 dark:text-white text-xs font-semibold transition cursor-pointer">
                    Edit Paket &amp; Harga
                </button>
            </div>
        @endforeach
    </div>

    {{-- Modal Edit Paket --}}
    @if ($showEditModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
            <div class="w-full max-w-md bg-white dark:bg-[#151B19] border border-stone-200 dark:border-white/10 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-200/80 dark:border-white/10 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-stone-900 dark:text-white">Edit Paket {{ $name }}</h2>
                    <button type="button" wire:click="$set('showEditModal', false)" class="text-stone-400 hover:text-stone-700 dark:hover:text-white p-1 rounded-lg cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form wire:submit="savePlan" class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-stone-700 dark:text-stone-300 mb-1.5">Nama Paket</label>
                        <input type="text" wire:model="name" required class="w-full rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 text-sm text-stone-900 dark:text-white focus:border-[#102F15] dark:focus:border-[#D8CBB7] focus:outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3.5">
                        <div x-data="{
                            raw: @entangle('price_monthly').live,
                            display: '',
                            format(val) {
                                let clean = String(val ?? '').replace(/\D/g, '');
                                this.display = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                this.raw = clean ? parseInt(clean, 10) : 0;
                            },
                            init() {
                                this.display = this.raw ? new Intl.NumberFormat('id-ID').format(Math.round(this.raw)) : '';
                                this.$watch('raw', (v) => {
                                    let clean = String(v !== null && v !== undefined ? Math.round(v) : '').replace(/\D/g, '');
                                    let fmt = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                    if (this.display !== fmt) this.display = fmt;
                                });
                            }
                        }">
                            <label class="block font-semibold text-stone-700 dark:text-stone-300 mb-1.5">Harga Bulanan</label>
                            <div class="flex items-center gap-1.5 rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 focus-within:border-[#102F15] dark:focus-within:border-[#D8CBB7]">
                                <span class="text-xs font-semibold text-stone-400">Rp</span>
                                <input type="text" inputmode="numeric" x-model="display" @input="format($event.target.value)" required
                                       class="w-full bg-transparent border-0 p-0 text-sm text-stone-900 dark:text-white tabular-nums focus:ring-0 focus:outline-none">
                            </div>
                        </div>

                        <div x-data="{
                            raw: @entangle('price_yearly').live,
                            display: '',
                            format(val) {
                                let clean = String(val ?? '').replace(/\D/g, '');
                                this.display = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                this.raw = clean ? parseInt(clean, 10) : null;
                            },
                            init() {
                                this.display = this.raw ? new Intl.NumberFormat('id-ID').format(Math.round(this.raw)) : '';
                                this.$watch('raw', (v) => {
                                    let clean = String(v !== null && v !== undefined ? Math.round(v) : '').replace(/\D/g, '');
                                    let fmt = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                    if (this.display !== fmt) this.display = fmt;
                                });
                            }
                        }">
                            <label class="block font-semibold text-stone-700 dark:text-stone-300 mb-1.5">Harga Tahunan</label>
                            <div class="flex items-center gap-1.5 rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 focus-within:border-[#102F15] dark:focus-within:border-[#D8CBB7]">
                                <span class="text-xs font-semibold text-stone-400">Rp</span>
                                <input type="text" inputmode="numeric" x-model="display" @input="format($event.target.value)" placeholder="Opsional"
                                       class="w-full bg-transparent border-0 p-0 text-sm text-stone-900 dark:text-white tabular-nums focus:ring-0 focus:outline-none">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-semibold text-stone-700 dark:text-stone-300 mb-1.5">Maks. User</label>
                            <input type="number" wire:model="max_users" required min="1" class="w-full rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 text-sm text-stone-900 dark:text-white tabular-nums focus:border-[#102F15] dark:focus:border-[#D8CBB7] focus:outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-stone-700 dark:text-stone-300 mb-1.5">Maks. Menu</label>
                            <input type="number" wire:model="max_products" min="1" placeholder="Unlimited" class="w-full rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-[#1B2220] px-3 py-2 text-sm text-stone-900 dark:text-white tabular-nums focus:border-[#102F15] dark:focus:border-[#D8CBB7] focus:outline-none">
                            <span class="text-[10px] text-stone-400 mt-1 block">Kosongkan untuk unlimited</span>
                        </div>
                    </div>

                    <div class="pt-3 space-y-2.5 border-t border-stone-200/80 dark:border-white/10">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-stone-400">Akses Fitur Paket</p>
                        <label class="flex items-center gap-2.5 text-stone-700 dark:text-stone-200 cursor-pointer"><input type="checkbox" wire:model="feature_inventory_hpp" class="rounded border-stone-300 dark:border-white/20"> Add-ons, Bahan Baku, Resep &amp; HPP</label>
                        <label class="flex items-center gap-2.5 text-stone-700 dark:text-stone-200 cursor-pointer"><input type="checkbox" wire:model="feature_loyalty" class="rounded border-stone-300 dark:border-white/20"> Pajak (PB1/PPN), Member Card &amp; Poin Loyalti</label>
                        <label class="flex items-center gap-2.5 text-stone-700 dark:text-stone-200 cursor-pointer"><input type="checkbox" wire:model="feature_telegram" class="rounded border-stone-300 dark:border-white/20"> Notifikasi Telegram Owner</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-stone-200/80 dark:border-white/10">
                        <button type="button" wire:click="$set('showEditModal', false)" class="px-4 py-2 rounded-lg border border-stone-200 dark:border-white/10 text-stone-700 dark:text-stone-300 hover:bg-stone-50 dark:hover:bg-white/5 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:hover:bg-white dark:text-[#0D1A0F] text-white font-semibold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
