@extends('layouts.marketing')

@section('title', 'Daftar Kafe Baru — Tak Kasirin POS')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-lg bg-white rounded-2xl border border-stone-200 shadow-sm p-8">
        <div class="text-center mb-8">
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-2 font-bold text-xl text-stone-900">
                <span class="w-8 h-8 rounded-lg bg-amber-600 text-white flex items-center justify-center text-sm">TK</span>
                Tak Kasirin POS
            </a>
            <h1 class="mt-3 text-xl font-bold text-stone-900">Daftarkan Coffee Shop Anda</h1>
            <p class="mt-1 text-sm text-stone-600">Otomatis aktif trial gratis 14 hari tanpa kartu kredit.</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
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
                <label class="block text-sm font-medium text-stone-700 mb-1">Nama Coffee Shop / Kafe</label>
                <input type="text" name="shop_name" value="{{ old('shop_name') }}" required placeholder="Contoh: Kopi Senja"
                       class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Nama Owner</label>
                    <input type="text" name="owner_name" value="{{ old('owner_name') }}" required
                           class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">No. WhatsApp</label>
                    <input type="text" name="owner_phone" value="{{ old('owner_phone') }}" placeholder="0812..."
                           class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1">Email Login</label>
                <input type="email" name="owner_email" value="{{ old('owner_email') }}" required
                       class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1">Paket Langganan</label>
                <select name="plan_id" class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->id }}" @selected(old('plan_id', request('plan')) == $plan->id || (! old('plan_id') && ! request('plan') && $plan->slug === 'pro'))>
                            {{ $plan->name }} — Rp {{ number_format((float) $plan->price_monthly, 0, ',', '.') }}/bulan
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Password</label>
                    <input type="password" name="password" required minlength="8"
                           class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" required minlength="8"
                           class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
                </div>
            </div>
            <button type="submit"
                    class="w-full py-2.5 rounded-xl bg-amber-600 text-white font-semibold hover:bg-amber-700 transition">
                Buat Akun &amp; Mulai Trial
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-stone-600">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-amber-700 hover:underline">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
