@extends('layouts.marketing')

@section('title', 'Daftar Kafe Baru — Tak Kasirin POS')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12 bg-[#F7F7F5]">
    <div class="w-full max-w-lg bg-white rounded-2xl border border-stone-200/90 shadow-sm p-8">
        <div class="text-center mb-7">
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5 font-bold text-lg text-[#141A18]">
                <span class="w-8 h-8 rounded-lg bg-[#102F15] text-[#D8CBB7] flex items-center justify-center text-xs font-bold">TK</span>
                Tak Kasirin POS
            </a>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-[#141A18]">
                Daftarkan Coffee Shop <span class="font-serif-editorial italic font-normal text-[#102F15]">Anda.</span>
            </h1>
            <p class="mt-1.5 text-xs text-stone-500">Otomatis aktif trial gratis 14 hari tanpa kartu kredit.</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1.5">Nama Coffee Shop / Kafe</label>
                <input type="text" name="shop_name" value="{{ old('shop_name') }}" required placeholder="Contoh: Kopi Senja"
                       class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1.5">Nama Owner</label>
                    <input type="text" name="owner_name" value="{{ old('owner_name') }}" required placeholder="Nama lengkap"
                           class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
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
                    <input type="tel" name="owner_phone" x-model="phone" @input="formatPhone($event.target.value)" placeholder="0812-3456-7890"
                           class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-[#141A18] tabular-nums focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1.5">Email Login</label>
                <input type="email" name="owner_email" value="{{ old('owner_email') }}" required placeholder="owner@kafeanda.com"
                       class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
            </div>
            @php $selectedCycle = request('cycle', 'monthly') === 'yearly' ? 'yearly' : 'monthly'; @endphp
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1.5">Paket Dipilih ({{ $selectedCycle === 'yearly' ? 'Tahunan' : 'Bulanan' }})</label>
                <input type="hidden" name="billing_cycle" value="{{ $selectedCycle }}">
                <select name="plan_id" class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
                    @foreach ($plans as $plan)
                        @php
                            $price = $selectedCycle === 'yearly' && $plan->price_yearly ? (float) $plan->price_yearly : (float) $plan->price_monthly;
                            $unit = $selectedCycle === 'yearly' ? '/tahun' : '/bulan';
                        @endphp
                        <option value="{{ $plan->id }}" @selected(old('plan_id', request('plan')) == $plan->id || (! old('plan_id') && ! request('plan') && $plan->slug === 'starter'))>
                            {{ $plan->name }} — {{ $plan->slug === 'starter' ? 'Gratis 14 Hari (lalu Rp ' . number_format($price, 0, ',', '.') . $unit . ')' : 'Rp ' . number_format($price, 0, ',', '.') . $unit }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1.5">Password</label>
                    <input type="password" name="password" required minlength="8" placeholder="Min. 8 karakter"
                           class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1.5">Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi password"
                           class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
                </div>
            </div>
            <button type="submit"
                    class="w-full py-3 rounded-xl bg-[#102F15] hover:bg-[#194320] text-white text-sm font-semibold transition-colors cursor-pointer">
                Buat Akun &amp; Mulai Trial
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-stone-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-[#102F15] hover:underline">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
