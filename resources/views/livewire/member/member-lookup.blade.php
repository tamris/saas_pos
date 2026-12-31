<div class="min-h-screen bg-[#F7F7F5] flex flex-col items-center justify-between px-4 py-10">
    <div class="w-full max-w-md space-y-6">
        {{-- Outlet Brand Header --}}
        <div class="text-center space-y-2.5">
            @if ($shopLogo)
                <img src="{{ $shopLogo }}" alt="{{ $shopName }}" class="w-14 h-14 mx-auto rounded-2xl object-contain bg-white p-1.5 border border-stone-200/80 shadow-xs">
            @else
                <div class="w-14 h-14 mx-auto rounded-2xl bg-[#102F15] text-[#D8CBB7] font-display font-extrabold text-xl flex items-center justify-center shadow-xs">
                    {{ strtoupper(mb_substr($shopName, 0, 2)) }}
                </div>
            @endif
            <div>
                <h1 class="text-xl font-extrabold tracking-tight text-[#141A18]">{{ $shopName }}</h1>
                <p class="text-xs text-stone-500 mt-0.5">Cek Saldo Poin &amp; Kartu Member Digital</p>
            </div>
        </div>

        @if (! $loyaltyAvailable)
            <div class="bg-white rounded-2xl border border-stone-200/80 p-6 text-center space-y-2">
                <div class="text-sm font-bold text-[#141A18]">Program Member Belum Aktif</div>
                <p class="text-xs text-stone-500 leading-relaxed">
                    Saat ini {{ $shopName }} belum mengaktifkan program poin loyalti member.
                </p>
            </div>
        @else
            {{-- Phone Lookup Form --}}
            <div class="bg-white rounded-2xl border border-stone-200/80 shadow-xs p-5">
                <form wire:submit="lookup" class="space-y-3">
                    <div x-data="{
                        phone: @entangle('phone'),
                        formatPhone(val) {
                            let d = String(val || '').replace(/\D/g, '').slice(0, 15);
                            if (d.length > 8) {
                                this.phone = d.slice(0, 4) + '-' + d.slice(4, 8) + '-' + d.slice(8);
                            } else if (d.length > 4) {
                                this.phone = d.slice(0, 4) + '-' + d.slice(4);
                            } else {
                                this.phone = d;
                            }
                        }
                    }" x-init="if (phone) formatPhone(phone)">
                        <label class="block text-xs font-semibold text-stone-700 mb-1.5">Nomor HP / WhatsApp Member</label>
                        <div class="flex gap-2">
                            <input type="tel" x-model="phone" @input="formatPhone($event.target.value)" inputmode="numeric" placeholder="0812-3456-7890"
                                   class="flex-1 rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-[#141A18] tabular-nums focus:bg-white focus:border-[#102F15] focus:outline-none transition">
                            <button type="submit" wire:loading.attr="disabled"
                                    class="px-4 py-2.5 rounded-xl bg-[#102F15] hover:bg-[#194320] text-white text-xs font-semibold transition cursor-pointer shrink-0">
                                <span wire:loading.remove wire:target="lookup">Cek Poin</span>
                                <span wire:loading wire:target="lookup">...</span>
                            </button>
                        </div>
                        @error('phone')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                </form>
            </div>

            {{-- Result: Digital Member Card --}}
            @if ($searched)
                @if ($customer)
                    @php
                        $points = (int) ($customer->points_balance ?? 0);
                        $estimatedValue = $points * $exchangeRate;
                        $canRedeem = $points >= $minRedeem;
                    @endphp
                    <div class="rounded-2xl bg-[#102F15] text-white p-6 shadow-lg border border-white/10 space-y-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-[10px] font-semibold uppercase tracking-[0.14em] text-[#D8CBB7]">Member {{ $shopName }}</div>
                                <div class="text-lg font-bold truncate mt-0.5">{{ $customer->name }}</div>
                                @php
                                    $rawPhone = preg_replace('/\D+/', '', (string) $customer->phone);
                                    $fmtPhone = strlen($rawPhone) > 8
                                        ? substr($rawPhone, 0, 4) . '-' . substr($rawPhone, 4, 4) . '-' . substr($rawPhone, 8)
                                        : (strlen($rawPhone) > 4 ? substr($rawPhone, 0, 4) . '-' . substr($rawPhone, 4) : $customer->phone);
                                @endphp
                                <div class="text-xs text-stone-300 font-mono mt-0.5 tabular-nums">{{ $fmtPhone }}</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider {{ $canRedeem ? 'bg-[#D8CBB7] text-[#0D1A0F]' : 'bg-white/10 text-stone-300' }}">
                                {{ $canRedeem ? 'Siap Tukar' : 'Aktif' }}
                            </span>
                        </div>

                        <div class="pt-4 border-t border-white/15 flex items-end justify-between gap-3">
                            <div>
                                <div class="text-[11px] text-stone-300">Saldo Poin Anda</div>
                                <div class="text-3xl font-extrabold tabular-nums text-[#D8CBB7] leading-none mt-1">
                                    {{ number_format($points, 0, ',', '.') }} <span class="text-sm font-semibold text-white/80">poin</span>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-[11px] text-stone-300">Senilai Potongan</div>
                                <div class="text-base font-bold tabular-nums text-white mt-0.5">
                                    Rp {{ number_format($estimatedValue, 0, ',', '.') }}
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-white/10 text-[11px] text-stone-300 flex items-center justify-between gap-2">
                            <span>Belanja Rp {{ number_format($spendPerPoint, 0, ',', '.') }} = 1 poin</span>
                            <span>Min. tukar {{ $minRedeem }} poin</span>
                        </div>
                    </div>

                    {{-- Recent Transactions --}}
                    @if ($recentTransactions->isNotEmpty())
                        <div class="bg-white rounded-2xl border border-stone-200/80 overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-stone-100 text-xs font-bold text-[#141A18]">
                                Riwayat Transaksi Terakhir
                            </div>
                            <div class="divide-y divide-stone-100 text-xs">
                                @foreach ($recentTransactions as $tx)
                                    <div class="px-5 py-3 flex items-center justify-between gap-3">
                                        <div>
                                            <div class="font-semibold text-[#141A18] tabular-nums">Rp {{ number_format((float) $tx->total, 0, ',', '.') }}</div>
                                            <div class="text-[11px] text-stone-400 mt-0.5">{{ $tx->created_at->translatedFormat('d M Y, H:i') }}</div>
                                        </div>
                                        <div class="text-right tabular-nums">
                                            @if (($tx->points_earned ?? 0) > 0)
                                                <span class="font-semibold text-emerald-700">+{{ $tx->points_earned }} poin</span>
                                            @endif
                                            @if (($tx->points_redeemed ?? 0) > 0)
                                                <span class="block font-semibold text-amber-600">-{{ $tx->points_redeemed }} poin</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @else
                    <div class="bg-white rounded-2xl border border-stone-200/80 p-6 text-center space-y-2">
                        <div class="text-sm font-bold text-[#141A18]">Nomor Belum Terdaftar</div>
                        <p class="text-xs text-stone-500 leading-relaxed">
                            Nomor <strong>{{ $phone }}</strong> belum tercatat sebagai member di {{ $shopName }}. Sebutkan nomor HP Anda ke kasir saat transaksi berikutnya untuk mulai mengumpulkan poin.
                        </p>
                    </div>
                @endif
            @endif
        @endif
    </div>

    <footer class="mt-10 text-center text-[11px] text-stone-400">
        Didukung oleh <a href="{{ route('landing') }}" class="font-semibold text-stone-600 hover:text-[#102F15]">Tak Kasirin</a>
    </footer>
</div>
