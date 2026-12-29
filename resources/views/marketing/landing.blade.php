@extends('layouts.marketing')

@section('title', 'Tak Kasirin POS — POS & Operasional Khusus Coffee Shop')

@section('content')
<div class="min-h-screen flex flex-col">
    <!-- Navbar -->
    <header class="sticky top-0 z-30 bg-white/90 backdrop-blur border-b border-stone-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('landing') }}" class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-amber-600 text-white font-bold flex items-center justify-center">TK</span>
                <span class="font-bold text-lg tracking-tight text-stone-900">Tak Kasirin POS</span>
            </a>
            <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-stone-600">
                <a href="#fitur" class="hover:text-stone-900">Fitur</a>
                <a href="#harga" class="hover:text-stone-900">Harga</a>
            </nav>
            <div class="flex items-center gap-3 text-sm font-medium">
                @auth
                    <a href="{{ auth()->user()->isSuperAdmin() ? route('admin.dashboard') : route('app.dashboard') }}"
                       class="px-4 py-2 rounded-lg bg-amber-600 text-white hover:bg-amber-700 transition">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-2 text-stone-700 hover:text-stone-900">Masuk</a>
                    <a href="{{ route('register') }}" class="px-4 py-2 rounded-lg bg-amber-600 text-white hover:bg-amber-700 transition">
                        Coba Gratis 14 Hari
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Hero -->
    <section class="relative overflow-hidden bg-gradient-to-b from-amber-50/70 to-stone-50 py-20 sm:py-28">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 mb-6">
                Teruji di Operasional Coffee Shop Harian
            </span>
            <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-stone-900 leading-tight">
                POS &amp; Operasional Khusus Coffee Shop.<br>
                <span class="text-amber-600">Dari Kasir, HPP Resep, sampai Self-Order QRIS.</span>
            </h1>
            <p class="mt-6 text-lg text-stone-600 max-w-2xl mx-auto">
                Bukan sekadar mesin kasir. Kontrol shift &amp; arus kas, potong stok bahan baku otomatis per resep,
                terima pesanan mandiri via QRIS, dan pantau omzet realtime langsung dari Telegram owner.
            </p>
            <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="{{ route('register') }}"
                   class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-amber-600 text-white font-semibold hover:bg-amber-700 shadow-sm transition">
                    Mulai Trial Gratis 14 Hari
                </a>
                <a href="#harga"
                   class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-white text-stone-800 font-semibold border border-stone-300 hover:bg-stone-100 transition">
                    Lihat Paket Harga
                </a>
            </div>
        </div>
    </section>

    <!-- Fitur Unggulan -->
    <section id="fitur" class="py-20 bg-white border-t border-stone-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto">
                <h2 class="text-3xl font-bold text-stone-900">Dirancang Khusus untuk Alur Kerja Coffee Shop</h2>
                <p class="mt-3 text-stone-600">Semua fitur penting yang biasanya hanya ada di paket mahal, kini dalam satu platform ringan.</p>
            </div>

            <div class="mt-14 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @php
                    $features = [
                        ['Kasir Cepat & Shift Terkontrol', 'Buka/tutup shift, catat kas masuk & keluar, hitung selisih laci otomatis, dan cetak tiket dapur/bar terpisah.'],
                        ['Resep, Prep Recipe & HPP Otomatis', 'Hubungkan menu & add-on ke bahan baku (gr/ml/pcs). HPP dan margin profit terhitung akurat di setiap transaksi.'],
                        ['Self-Order & QRIS / Midtrans', 'Pelanggan scan QR di meja, pesan sendiri, dan bayar langsung pakai Midtrans/QRIS milik kafe Anda sendiri.'],
                        ['Laporan Realtime Telegram Owner', 'Pantau ringkasan omzet, profit, dan notifikasi shift tutup langsung dari Telegram tanpa harus stand-by di kafe.'],
                        ['Membership & Poin Loyalti', 'Simpan data pelanggan tetap, berikan poin otomatis per transaksi, dan tingkatkan repeat order.'],
                        ['Multi-Tenant Aman & Terisolasi', 'Data transaksi, resep, dan credential Midtrans/Telegram tiap kafe terenkripsi dan terisolasi penuh.'],
                    ];
                @endphp

                @foreach ($features as [$title, $desc])
                    <div class="p-6 rounded-2xl bg-stone-50 border border-stone-200">
                        <h3 class="font-semibold text-lg text-stone-900">{{ $title }}</h3>
                        <p class="mt-2 text-sm text-stone-600 leading-relaxed">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Pricing -->
    <section id="harga" class="py-20 bg-stone-50 border-t border-stone-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto">
                <h2 class="text-3xl font-bold text-stone-900">Paket Harga Transparan</h2>
                <p class="mt-3 text-stone-600">Mulai gratis 14 hari tanpa kartu kredit. Upgrade kapan saja sesuai pertumbuhan kafe Anda.</p>
            </div>

            <div class="mt-14 grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach ($plans as $plan)
                    <div class="p-8 rounded-2xl bg-white border {{ $plan->slug === 'pro' ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-stone-200' }} flex flex-col">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xl font-bold text-stone-900">{{ $plan->name }}</h3>
                            @if ($plan->slug === 'pro')
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-100 text-amber-800">Populer</span>
                            @endif
                        </div>
                        <div class="mt-4">
                            <span class="text-3xl font-extrabold text-stone-900">Rp {{ number_format((float) $plan->price_monthly, 0, ',', '.') }}</span>
                            <span class="text-sm text-stone-500">/bulan</span>
                        </div>

                        <ul class="mt-6 space-y-3 text-sm text-stone-600 flex-1">
                            <li>Maksimal {{ $plan->max_users }} user / kasir</li>
                            <li>{{ $plan->max_products ? "Maksimal {$plan->max_products} menu" : 'Menu unlimited' }}</li>
                            <li>{{ $plan->hasFeature('inventory_hpp') ? '✅' : '—' }} Bahan Baku, Resep &amp; HPP</li>
                            <li>{{ $plan->hasFeature('self_order') ? '✅' : '—' }} Self-Order &amp; QRIS Midtrans</li>
                            <li>{{ $plan->hasFeature('loyalty') ? '✅' : '—' }} Membership &amp; Poin Loyalti</li>
                            <li>{{ $plan->hasFeature('telegram') ? '✅' : '—' }} Notifikasi Telegram Owner</li>
                        </ul>

                        <a href="{{ route('register', ['plan' => $plan->id]) }}"
                           class="mt-8 block text-center px-4 py-2.5 rounded-xl font-semibold transition {{ $plan->slug === 'pro' ? 'bg-amber-600 text-white hover:bg-amber-700' : 'bg-stone-900 text-white hover:bg-stone-800' }}">
                            Pilih {{ $plan->name }}
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="mt-auto py-8 bg-stone-900 text-stone-400 text-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <span>&copy; {{ date('Y') }} Tak Kasirin POS. All rights reserved.</span>
            <span>Dibangun khusus untuk operasional Coffee Shop &amp; F&amp;B Indonesia.</span>
        </div>
    </footer>
</div>
@endsection
