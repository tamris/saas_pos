@extends('layouts.marketing')

@section('title', 'Masuk - Tak Kasirin')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12 bg-[#F7F7F5]">
    <div class="w-full max-w-md bg-white rounded-2xl border border-stone-200/90 shadow-sm p-8">
        <div class="text-center mb-8">
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5 font-bold text-lg text-[#141A18]">
                <img src="{{ asset('images/logo-icon.png') }}" alt="Tak Kasirin" class="w-8 h-8 rounded-lg object-cover">
                Tak Kasirin
            </a>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-[#141A18]">
                Selamat datang <span class="font-display font-extrabold text-[#102F15]">kembali.</span>
            </h1>
            <p class="mt-1.5 text-xs text-stone-500">Masuk ke Web Back Office outlet atau panel Super Admin.</p>
        </div>

        @if (session('status'))
            <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1.5">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="owner@usahaanda.com"
                       class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
            </div>
            <div x-data="{ show: false }">
                <label class="block text-xs font-semibold text-stone-700 mb-1.5">Password</label>
                <div class="relative">
                    <input :type="show ? 'text' : 'password'" name="password" required placeholder="••••••••"
                           class="w-full rounded-xl border border-stone-200 bg-stone-50/70 pl-3.5 pr-10 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
                    <button type="button" @click="show = !show" tabindex="-1" aria-label="Tampilkan atau sembunyikan password"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-stone-400 hover:text-stone-700 transition cursor-pointer">
                        <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        <svg x-show="show" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"></path></svg>
                    </button>
                </div>
            </div>
            <div class="flex items-center justify-between text-xs">
                <label class="inline-flex items-center gap-2 text-stone-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-stone-300 text-[#102F15] focus:ring-[#102F15]">
                    Ingat saya
                </label>
                <a href="{{ route('password.request') }}" class="font-semibold text-[#102F15] hover:underline">Lupa password?</a>
            </div>
            <button type="submit"
                    class="w-full py-3 rounded-xl bg-[#102F15] hover:bg-[#194320] text-white text-sm font-semibold transition-colors cursor-pointer">
                Masuk
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-stone-500">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-semibold text-[#102F15] hover:underline">Daftar Gratis {{ \App\Models\PlatformSetting::trialDays() }} Hari</a>
        </p>
    </div>
</div>
@endsection
