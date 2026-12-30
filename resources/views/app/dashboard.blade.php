@extends('layouts.marketing')

@section('title', $tenant->name . ' - Dashboard POS')

@section('content')
<div class="min-h-screen bg-stone-100">
    <nav class="bg-white border-b border-stone-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="font-bold text-lg text-stone-900">{{ $tenant->name }}</span>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">
                    {{ strtoupper($tenant->status) }} - {{ $tenant->plan?->name ?? 'Default' }}
                </span>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <span class="text-stone-600">{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-stone-200 hover:bg-stone-300 text-stone-800 transition">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        @if (session('status'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-stone-200 p-8">
            <h1 class="text-2xl font-bold text-stone-900">Selamat Datang di {{ $tenant->name }}</h1>
            <p class="mt-2 text-stone-600">
                Fondasi multi-tenant Anda sudah aktif. URL Self-Order Anda nantinya akan tersedia di
                <code class="px-2 py-0.5 rounded bg-stone-100 text-stone-800">/order/{{ $tenant->slug }}</code>.
            </p>
        </div>
    </main>
</div>
@endsection
