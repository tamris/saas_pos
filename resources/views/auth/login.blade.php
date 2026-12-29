@extends('layouts.marketing')

@section('title', 'Masuk — Tak Kasirin POS')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12 bg-[#F7F7F5]">
    <div class="w-full max-w-md bg-white rounded-2xl border border-stone-200/90 shadow-sm p-8">
        <div class="text-center mb-8">
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5 font-bold text-lg text-[#141A18]">
                <span class="w-8 h-8 rounded-lg bg-[#102F15] text-[#D8CBB7] flex items-center justify-center text-xs font-bold">TK</span>
                Tak Kasirin POS
            </a>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-[#141A18]">
                Selamat datang <span class="font-serif-editorial italic font-normal text-[#102F15]">kembali.</span>
            </h1>
            <p class="mt-1.5 text-xs text-stone-500">Masuk ke Web Back Office kafe atau panel Super Admin.</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1.5">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="owner@kafeanda.com"
                       class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
            </div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1.5">Password</label>
                <input type="password" name="password" required placeholder="••••••••"
                       class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
            </div>
            <div class="flex items-center justify-between text-xs">
                <label class="inline-flex items-center gap-2 text-stone-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-stone-300 text-[#102F15] focus:ring-[#102F15]">
                    Ingat saya
                </label>
            </div>
            <button type="submit"
                    class="w-full py-3 rounded-xl bg-[#102F15] hover:bg-[#194320] text-white text-sm font-semibold transition-colors cursor-pointer">
                Masuk
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-stone-500">
            Belum punya akun kafe?
            <a href="{{ route('register') }}" class="font-semibold text-[#102F15] hover:underline">Daftar Gratis 14 Hari</a>
        </p>
    </div>
</div>
@endsection
