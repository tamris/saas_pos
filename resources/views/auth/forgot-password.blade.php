@extends('layouts.marketing')

@section('title', 'Lupa Password - Tak Kasirin')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12 bg-[#F7F7F5]">
    <div class="w-full max-w-md bg-white rounded-2xl border border-stone-200/90 shadow-sm p-8">
        <div class="text-center mb-7">
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5 font-bold text-lg text-[#141A18]">
                <img src="{{ asset('images/logo-icon.png') }}" alt="Tak Kasirin" class="w-8 h-8 rounded-lg object-cover">
                Tak Kasirin
            </a>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-[#141A18]">
                Lupa Password <span class="font-serif-editorial italic font-normal text-[#102F15]">Anda?</span>
            </h1>
            <p class="mt-1.5 text-xs text-stone-500 leading-relaxed">
                Masukkan email terdaftar Anda. Kami akan mengirimkan kode OTP 6 digit untuk mengatur ulang password.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1.5">Email Terdaftar</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="owner@usahaanda.com"
                       class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-[#141A18] focus:bg-white focus:border-[#102F15] focus:ring-2 focus:ring-[#102F15]/15 focus:outline-none transition">
            </div>

            <button type="submit"
                    class="w-full py-3 rounded-xl bg-[#102F15] hover:bg-[#194320] text-white text-sm font-semibold transition-colors cursor-pointer">
                Kirim Kode OTP
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-stone-500">
            Ingat password Anda?
            <a href="{{ route('login') }}" class="font-semibold text-[#102F15] hover:underline">Kembali ke Login</a>
        </p>
    </div>
</div>
@endsection
