@extends('layouts.marketing')

@section('title', 'Masuk — Tak Kasirin POS')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md bg-white rounded-2xl border border-stone-200 shadow-sm p-8">
        <div class="text-center mb-8">
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-2 font-bold text-xl text-stone-900">
                <span class="w-8 h-8 rounded-lg bg-amber-600 text-white flex items-center justify-center text-sm">TK</span>
                Tak Kasirin POS
            </a>
            <p class="mt-2 text-sm text-stone-600">Masuk ke dashboard kafe atau panel admin Anda.</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1">Password</label>
                <input type="password" name="password" required
                       class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
            </div>
            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-2 text-stone-600">
                    <input type="checkbox" name="remember" class="rounded border-stone-300">
                    Ingat saya
                </label>
            </div>
            <button type="submit"
                    class="w-full py-2.5 rounded-xl bg-amber-600 text-white font-semibold hover:bg-amber-700 transition">
                Masuk
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-stone-600">
            Belum punya akun kafe?
            <a href="{{ route('register') }}" class="font-semibold text-amber-700 hover:underline">Daftar Gratis 14 Hari</a>
        </p>
    </div>
</div>
@endsection
