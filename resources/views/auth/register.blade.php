@extends('layouts.marketing')

@section('title', 'Daftar Usaha Baru - Tak Kasirin')

@section('content')
@php
    $trialPlan = \App\Models\PlatformSetting::trialPlan();
    $trialDays = \App\Models\PlatformSetting::trialDays();
    $selectedCycle = request('cycle', 'monthly') === 'yearly' ? 'yearly' : 'monthly';
    $requestedPlan = request('plan');
    $defaultPlan = (is_numeric($requestedPlan) ? $plans->firstWhere('id', (int) $requestedPlan) : null)
        ?? $plans->firstWhere('slug', $requestedPlan)
        ?? ($trialPlan ? $plans->firstWhere('id', $trialPlan->id) : null)
        ?? $plans->firstWhere('slug', 'starter')
        ?? $plans->first();
    $initialPlanId = old('plan_id', $defaultPlan?->id);

    $planOptions = $plans->map(function ($plan) use ($selectedCycle, $trialPlan, $trialDays) {
        $price = $selectedCycle === 'yearly' && $plan->price_yearly
            ? (float) $plan->price_yearly
            : (float) $plan->price_monthly;
        $period = $selectedCycle === 'yearly' ? '/tahun' : '/bulan';
        $formatted = 'Rp ' . number_format($price, 0, ',', '.');
        $isTrial = $trialPlan && $plan->id === $trialPlan->id;
        $label = $isTrial
            ? "{$plan->name} - Gratis {$trialDays} Hari (lalu {$formatted}{$period})"
            : "{$plan->name} - {$formatted}{$period}";
        return [
            'id' => $plan->id,
            'name' => $plan->name,
            'slug' => $plan->slug,
            'label' => $label,
        ];
    })->values();
@endphp

<div class="min-h-screen bg-[#F7F7F5] flex flex-col">
    {{-- Minimal Top Bar --}}
    <header class="w-full max-w-5xl mx-auto px-6 py-6 flex items-center justify-between">
        <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5 font-bold text-base text-[#141A18]">
            <img src="{{ asset('images/logo-icon.png') }}" alt="Tak Kasirin" class="w-7 h-7 rounded-lg object-cover">
            Tak Kasirin
        </a>
        <div class="text-xs text-stone-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-[#102F15] hover:underline ml-1">Masuk</a>
        </div>
    </header>

    {{-- Centered Editorial Form --}}
    <main class="flex-1 flex items-center justify-center px-5 pb-14 pt-2">
        <div class="w-full max-w-[460px]">
            <div class="mb-7">
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-[#141A18] leading-tight">
                    Daftarkan Usaha F&amp;B <span class="font-display font-extrabold text-[#102F15]">Anda.</span>
                </h1>
                <p class="mt-2 text-xs sm:text-[13px] text-stone-500 leading-relaxed">
                    Isi detail singkat di bawah ini. Kami akan mengirim kode OTP 6 digit ke email Anda untuk mengaktifkan akun.
                </p>
            </div>

            @if (! \App\Models\PlatformSetting::isRegistrationOpen())
                <div class="bg-white rounded-2xl border border-stone-200/80 shadow-[0_1px_2px_rgba(0,0,0,0.03)] p-7 text-center space-y-3">
                    <div class="text-base font-bold text-[#141A18]">Pendaftaran Sementara Ditutup</div>
                    <p class="text-xs text-stone-500 leading-relaxed">
                        Saat ini pendaftaran outlet baru sedang ditutup sementara untuk pemeliharaan sistem. Silakan hubungi tim kami via WhatsApp untuk bantuan.
                    </p>
                    <a href="https://wa.me/{{ \App\Models\PlatformSetting::supportWhatsapp() }}" target="_blank" rel="noopener"
                       class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-[#102F15] hover:bg-[#194320] text-white text-xs font-semibold transition">
                        Hubungi Tim Tak Kasirin
                    </a>
                </div>
            @else
            <div class="bg-white rounded-2xl border border-stone-200/80 shadow-[0_1px_2px_rgba(0,0,0,0.03)] p-6 sm:p-7">
                @if ($errors->any())
                    <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="billing_cycle" value="{{ $selectedCycle }}">

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1.5">Nama Usaha / Outlet</label>
                        <input type="text" name="shop_name" value="{{ old('shop_name') }}" required placeholder="Contoh: Kopi Senja / Warung Nusantara"
                               class="w-full rounded-xl border border-stone-200 bg-stone-50/50 px-3.5 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/10 focus:outline-none transition">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1.5">Nama Owner</label>
                            <input type="text" name="owner_name" value="{{ old('owner_name') }}" required placeholder="Nama lengkap"
                                   class="w-full rounded-xl border border-stone-200 bg-stone-50/50 px-3.5 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/10 focus:outline-none transition">
                        </div>
                        <div x-data="{
                            phone: @js(old('owner_phone', '')),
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
                            <label class="block text-xs font-semibold text-stone-700 mb-1.5">No. WhatsApp</label>
                            <input type="tel" name="owner_phone" x-model="phone" @input="formatPhone($event.target.value)" required placeholder="0812-3456-7890"
                                   class="w-full rounded-xl border border-stone-200 bg-stone-50/50 px-3.5 py-2.5 text-sm text-[#141A18] tabular-nums focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/10 focus:outline-none transition">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1.5">Email Aktif</label>
                        <input type="email" name="owner_email" value="{{ old('owner_email') }}" required placeholder="owner@usahaanda.com"
                               class="w-full rounded-xl border border-stone-200 bg-stone-50/50 px-3.5 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/10 focus:outline-none transition">
                    </div>

                    {{-- Custom Dropdown Paket --}}
                    <div x-data="{
                        open: false,
                        options: @js($planOptions),
                        selectedId: @js((int) $initialPlanId),
                        get selected() {
                            return this.options.find(o => Number(o.id) === Number(this.selectedId)) || this.options[0];
                        }
                    }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                        <label class="block text-xs font-semibold text-stone-700 mb-1.5">Paket Dipilih ({{ $selectedCycle === 'yearly' ? 'Tahunan' : 'Bulanan' }})</label>
                        <input type="hidden" name="plan_id" :value="selected?.id">
                        <button type="button" @click="open = !open"
                                class="w-full flex items-center justify-between gap-2 rounded-xl border border-stone-200 bg-stone-50/50 px-3.5 py-2.5 text-sm text-[#141A18] hover:border-stone-300 focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/10 focus:outline-none transition cursor-pointer">
                            <span class="truncate" x-text="selected?.label"></span>
                            <svg class="w-4 h-4 text-stone-400 shrink-0 transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="open" x-cloak
                             class="absolute left-0 right-0 mt-1.5 z-40 rounded-xl bg-white border border-stone-200 shadow-lg py-1 overflow-hidden">
                            <template x-for="opt in options" :key="opt.id">
                                <button type="button"
                                        @click="selectedId = opt.id; open = false"
                                        class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 text-left text-sm transition cursor-pointer"
                                        :class="Number(selectedId) === Number(opt.id) ? 'bg-[#EBF2EC] text-[#102F15] font-semibold' : 'text-stone-700 hover:bg-stone-50'">
                                    <span x-text="opt.label"></span>
                                    <svg x-show="Number(selectedId) === Number(opt.id)" class="w-4 h-4 text-[#102F15] shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div x-data="{ show: false }">
                            <label class="block text-xs font-semibold text-stone-700 mb-1.5">Password</label>
                            <div class="relative">
                                <input :type="show ? 'text' : 'password'" name="password" required placeholder="Min. 8 karakter"
                                       class="w-full rounded-xl border border-stone-200 bg-stone-50/50 pl-3.5 pr-10 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/10 focus:outline-none transition">
                                <button type="button" @click="show = !show" tabindex="-1" aria-label="Tampilkan atau sembunyikan password"
                                        class="absolute inset-y-0 right-0 px-3 flex items-center text-stone-400 hover:text-stone-700 transition cursor-pointer">
                                    <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                    <svg x-show="show" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"></path></svg>
                                </button>
                            </div>
                        </div>
                        <div x-data="{ show: false }">
                            <label class="block text-xs font-semibold text-stone-700 mb-1.5">Konfirmasi Password</label>
                            <div class="relative">
                                <input :type="show ? 'text' : 'password'" name="password_confirmation" required placeholder="Ulangi password"
                                       class="w-full rounded-xl border border-stone-200 bg-stone-50/50 pl-3.5 pr-10 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/10 focus:outline-none transition">
                                <button type="button" @click="show = !show" tabindex="-1" aria-label="Tampilkan atau sembunyikan konfirmasi password"
                                        class="absolute inset-y-0 right-0 px-3 flex items-center text-stone-400 hover:text-stone-700 transition cursor-pointer">
                                    <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                    <svg x-show="show" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"></path></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <label class="flex items-start gap-2.5 pt-1 cursor-pointer">
                        <input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required
                               class="mt-0.5 rounded border-stone-300 text-[#102F15] focus:ring-[#102F15]">
                        <span class="text-xs text-stone-500 leading-relaxed">
                            Saya menyetujui <strong class="text-stone-700">Syarat &amp; Ketentuan</strong> serta <strong class="text-stone-700">Kebijakan Privasi</strong> Tak Kasirin.
                        </span>
                    </label>

                    <button type="submit"
                            class="w-full py-3 rounded-xl bg-[#102F15] hover:bg-[#194320] text-white text-sm font-semibold transition cursor-pointer">
                        Lanjutkan &amp; Verifikasi Email
                    </button>
                </form>
            </div>

            <p class="mt-5 text-center text-[11px] text-stone-400">
                Trial {{ $trialDays }} hari gratis ({{ $trialPlan?->name ?? 'Starter' }}) &middot; Tanpa kartu kredit &middot; Bisa berhenti kapan saja
            </p>
            @endif
        </div>
    </main>
</div>
@endsection
