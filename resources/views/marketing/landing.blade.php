@extends('layouts.marketing')

@section('title', 'Tak Kasirin POS — Sistem POS, Resep & HPP untuk Coffee Shop, Restoran & F&B')

@section('content')
<div class="min-h-screen flex flex-col">

    {{-- Minimalist Top Navigation --}}
    <header class="sticky top-0 z-40 bg-[#F7F7F5]/85 backdrop-blur-md border-b border-stone-200/80">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5 group">
                <span class="w-8 h-8 rounded-lg bg-[#102F15] text-[#D8CBB7] font-bold text-xs tracking-tight flex items-center justify-center">TK</span>
                <span class="font-bold text-[15px] tracking-tight text-[#141A18]">Tak Kasirin</span>
            </a>

            <nav class="hidden md:flex items-center gap-8 text-[13px] font-medium text-stone-500">
                <a href="#aplikasi" class="hover:text-[#141A18] transition-colors">Apps Kasir</a>
                <a href="#fitur" class="hover:text-[#141A18] transition-colors">Back Office</a>
                <a href="#cara-kerja" class="hover:text-[#141A18] transition-colors">Cara Kerja</a>
                <a href="#harga" class="hover:text-[#141A18] transition-colors">Harga</a>
            </nav>

            <div class="flex items-center gap-3 text-[13px] font-semibold">
                @auth
                    <a href="{{ auth()->user()->isSuperAdmin() ? route('admin.dashboard') : route('dashboard') }}"
                       class="px-4 py-2 rounded-lg bg-[#102F15] text-white hover:bg-[#194320] transition-colors">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-2 text-stone-600 hover:text-[#141A18] transition-colors">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                       class="px-4 py-2 rounded-lg bg-[#102F15] text-white hover:bg-[#194320] transition-colors">
                        Coba Gratis
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Asymmetric Editorial Hero --}}
    <section class="pt-16 pb-20 sm:pt-24 sm:pb-28">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-center">
            {{-- Left Copy --}}
            <div class="lg:col-span-6 space-y-6">
                <!-- <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full border border-stone-300/80 bg-white text-[11px] font-semibold tracking-wide text-stone-600 uppercase">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                    Teruji di Operasional Coffee Shop &amp; F&amp;B Harian
                </div> -->

                <h1 class="text-4xl sm:text-[52px] font-extrabold tracking-[-0.03em] text-[#141A18] leading-[1.08]">
                    Kasir cepat, resep akurat, margin
                    <span class="font-serif-editorial italic font-normal text-[#102F15] text-[46px] sm:text-[60px]">terkontrol.</span>
                </h1>

                <p class="text-[15px] sm:text-base text-stone-600 leading-relaxed max-w-lg">
                    Kebanyakan POS cuma mencatat omzet, lalu membiarkan owner menebak-nebak profit.
                    <strong class="font-semibold text-[#141A18]">Tak Kasirin</strong> menghubungkan setiap pesanan di coffee shop maupun restoran langsung ke takaran bahan baku, HPP otomatis, kontrol shift, hingga laporan Telegram owner.
                </p>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2">
                    <a href="{{ route('register') }}"
                       class="px-6 py-3.5 rounded-xl bg-[#102F15] hover:bg-[#194320] text-white text-sm font-semibold text-center transition-colors inline-flex items-center justify-center gap-2">
                        <span>Mulai Trial 14 Hari</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                    </a>
                    <a href="#harga"
                       class="px-6 py-3.5 rounded-xl bg-white hover:bg-stone-100 text-[#141A18] text-sm font-semibold border border-stone-200/90 text-center transition-colors">
                        Lihat Paket Harga
                    </a>
                </div>

                <p class="text-xs text-stone-500 pt-1">
                    Tanpa kartu kredit &middot; Setup kurang dari 5 menit &middot; Data terisolasi per kafe
                </p>
            </div>

            {{-- Right Live Product Preview (Real Craft, Zero Stock Illustrations) --}}
            <div class="lg:col-span-6">
                <div class="bg-[#121716] text-white rounded-2xl p-5 sm:p-6 border border-stone-800 shadow-2xl space-y-4">
                    {{-- Window Bar --}}
                    <div class="flex items-center justify-between border-b border-white/10 pb-3.5">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-white/20"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-white/20"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-white/20"></span>
                            <span class="ml-2 text-[11px] font-mono text-stone-400">app / hpp-margin</span>
                        </div>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-300 border border-emerald-500/20">
                            Live Sync
                        </span>
                    </div>

                    {{-- HPP Card Preview --}}
                    <div class="bg-[#18201E] rounded-xl p-4 border border-white/10 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-[11px] text-[#D8CBB7] font-medium">Kalkulasi HPP Otomatis</div>
                                <div class="text-base font-bold text-white mt-0.5">Kopi Susu Gula Aren</div>
                            </div>
                            <div class="text-right">
                                <div class="text-[11px] text-stone-400">Harga Jual</div>
                                <div class="text-base font-bold tabular-nums text-white">Rp 24.000</div>
                            </div>
                        </div>

                        <div class="space-y-1.5 pt-2 border-t border-white/10 text-xs">
                            <div class="flex justify-between text-stone-300">
                                <span>Espresso House Blend (18 gr)</span>
                                <span class="tabular-nums text-stone-400">Rp 3.960</span>
                            </div>
                            <div class="flex justify-between text-stone-300">
                                <span>Fresh Milk (150 ml)</span>
                                <span class="tabular-nums text-stone-400">Rp 3.300</span>
                            </div>
                            <div class="flex justify-between text-stone-300">
                                <span>Cup + Lid + Straw (1 pcs)</span>
                                <span class="tabular-nums text-stone-400">Rp 1.150</span>
                            </div>
                        </div>

                        <div class="pt-2.5 border-t border-dashed border-white/15 flex items-center justify-between">
                            <div>
                                <span class="text-[11px] text-stone-400 block">Total HPP</span>
                                <span class="text-sm font-bold tabular-nums text-[#D8CBB7]">Rp 8.410</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] text-stone-400 block">Profit Bersih / Cup</span>
                                <span class="text-sm font-bold tabular-nums text-emerald-400">Rp 15.590 (65%)</span>
                            </div>
                        </div>
                    </div>

                    {{-- Bottom Two Mini Status Cards --}}
                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-[#18201E] rounded-xl p-3.5 border border-white/10">
                            <div class="text-[10px] uppercase tracking-wider text-stone-400">Shift Kasir #01</div>
                            <div class="mt-1 text-sm font-bold tabular-nums text-white">Rp 3.480.000</div>
                            <div class="mt-0.5 text-[11px] text-emerald-400">Selisih laci: Rp 0</div>
                        </div>
                        <div class="bg-[#18201E] rounded-xl p-3.5 border border-white/10">
                            <div class="text-[10px] uppercase tracking-wider text-stone-400">Telegram Owner</div>
                            <div class="mt-1 text-xs font-medium text-stone-200 leading-snug">&ldquo;Shift pagi tutup. Omzet +18% vs kemarin.&rdquo;</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Interactive Tablet POS App Showcase (Apps di Bar + Web Back Office) --}}
    <section id="aplikasi" class="py-20 bg-[#121716] text-white border-t border-stone-800" x-data="{ activeTab: 'order' }">
        <div class="max-w-6xl mx-auto px-5 sm:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-end">
                <div class="lg:col-span-7">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#D8CBB7]">Ekosistem Terpisah, Kerja Lebih Fokus</p>
                    <h2 class="mt-2.5 text-3xl sm:text-4xl font-extrabold tracking-[-0.025em] leading-tight">
                        Apps khusus kasir di meja bar.
                        <span class="font-serif-editorial italic font-normal text-[#D8CBB7]">Web Back Office</span> khusus owner.
                    </h2>
                </div>
                <div class="lg:col-span-5 text-sm text-stone-400 leading-relaxed">
                    Barista tidak perlu buka browser yang berat — cukup pakai <strong class="text-white font-semibold">Aplikasi Tablet Kasir</strong> yang responsif dan tersambung printer thermal. Sementara Owner bebas atur resep, HPP, dan pantau profit dari <strong class="text-white font-semibold">Web Back Office</strong>.
                </div>
            </div>

            {{-- Interactive Switcher + Mockup Stage --}}
            <div class="mt-12 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                {{-- Left: 3 Interactive Feature Tabs --}}
                <div class="lg:col-span-4 space-y-3">
                    <button type="button" @click="activeTab = 'order'"
                        class="w-full text-left p-5 rounded-2xl border transition-all cursor-pointer"
                        :class="activeTab === 'order' ? 'bg-[#1A2421] border-[#D8CBB7]/50' : 'bg-white/[0.02] border-white/10 hover:bg-white/[0.05]'">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-[11px]" :class="activeTab === 'order' ? 'text-[#D8CBB7]' : 'text-stone-500'">01 / APPS KASIR</span>
                            <span x-show="activeTab === 'order'" class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        </div>
                        <h3 class="mt-1.5 font-bold text-base text-white">Input Pesanan Secepat Ketukan</h3>
                        <p class="mt-1 text-xs text-stone-400 leading-relaxed">
                            Kategori rapi, pilih meja Dine In / Take Away, simpan Open Bill, sampai tukar poin member langsung di tablet.
                        </p>
                    </button>

                    <button type="button" @click="activeTab = 'success'"
                        class="w-full text-left p-5 rounded-2xl border transition-all cursor-pointer"
                        :class="activeTab === 'success' ? 'bg-[#1A2421] border-[#D8CBB7]/50' : 'bg-white/[0.02] border-white/10 hover:bg-white/[0.05]'">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-[11px]" :class="activeTab === 'success' ? 'text-[#D8CBB7]' : 'text-stone-500'">02 / STRUK &amp; POIN</span>
                            <span x-show="activeTab === 'success'" class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        </div>
                        <h3 class="mt-1.5 font-bold text-base text-white">Multi-Printer Kasir, Bar &amp; Dapur Otomatis</h3>
                        <p class="mt-1 text-xs text-stone-400 leading-relaxed">
                            Begitu QRIS atau tunai lunas, cetak otomatis ke banyak printer sekaligus — struk pelanggan di kasir, tiket kopi di bar, dan tiket makanan di dapur.
                        </p>
                    </button>

                    <button type="button" @click="activeTab = 'history'"
                        class="w-full text-left p-5 rounded-2xl border transition-all cursor-pointer"
                        :class="activeTab === 'history' ? 'bg-[#1A2421] border-[#D8CBB7]/50' : 'bg-white/[0.02] border-white/10 hover:bg-white/[0.05]'">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-[11px]" :class="activeTab === 'history' ? 'text-[#D8CBB7]' : 'text-stone-500'">03 / RIWAYAT SHIFT</span>
                            <span x-show="activeTab === 'history'" class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        </div>
                        <h3 class="mt-1.5 font-bold text-base text-white">Riwayat Transaksi &amp; Cetak Ulang</h3>
                        <p class="mt-1 text-xs text-stone-400 leading-relaxed">
                            Filter transaksi selesai, Open Bill, atau dibatalkan per metode bayar — semua tersinkron real-time ke Web Back Office.
                        </p>
                    </button>
                </div>

                {{-- Right: Real Tablet App Mockup Display (Zero-Jump Crossfade Stage) --}}
                <div class="lg:col-span-8">
                    <div class="rounded-2xl bg-gradient-to-b from-white/[0.06] to-white/[0.01] p-4 sm:p-6 border border-white/10">
                        <div class="relative w-full aspect-[4/3] overflow-hidden rounded-xl">
                            <img x-show="activeTab === 'order'"
                                 x-transition:enter="transition ease-out duration-300"
                                 x-transition:enter-start="opacity-0 scale-[0.99]"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-200"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-[0.99]"
                                 src="{{ asset('images/showcase/pos-order.png') }}"
                                 alt="Tampilan Layar Kasir Tablet Tak Kasirin POS"
                                 class="absolute inset-0 w-full h-full object-contain">
                            <img x-show="activeTab === 'success'" x-cloak
                                 x-transition:enter="transition ease-out duration-300"
                                 x-transition:enter-start="opacity-0 scale-[0.99]"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-200"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-[0.99]"
                                 src="{{ asset('images/showcase/pos-success.png') }}"
                                 alt="Tampilan Pembayaran Berhasil & Cetak Struk Dapur"
                                 class="absolute inset-0 w-full h-full object-contain">
                            <img x-show="activeTab === 'history'" x-cloak
                                 x-transition:enter="transition ease-out duration-300"
                                 x-transition:enter-start="opacity-0 scale-[0.99]"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-200"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-[0.99]"
                                 src="{{ asset('images/showcase/pos-history.png') }}"
                                 alt="Tampilan Riwayat Transaksi Hari Ini di Tablet Kasir"
                                 class="absolute inset-0 w-full h-full object-contain">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Bento Grid Features --}}
    <section id="fitur" class="py-20 bg-white border-t border-stone-200/80">
        <div class="max-w-6xl mx-auto px-5 sm:px-8">
            <div class="max-w-xl">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#102F15]">Dirancang dari Lantai Bar</p>
                <h2 class="mt-2.5 text-3xl sm:text-4xl font-extrabold tracking-[-0.025em] text-[#141A18] leading-tight">
                    Semua yang dibutuhkan bisnis F&amp;B,
                    <span class="font-serif-editorial italic font-normal text-[#102F15]">tanpa fitur pajangan.</span>
                </h2>
            </div>

            <div class="mt-12 grid grid-cols-1 md:grid-cols-12 gap-5">
                {{-- Bento 1 (Wide) --}}
                <div class="md:col-span-7 p-7 rounded-2xl bg-[#F7F7F5] border border-stone-200/80 flex flex-col justify-between">
                    <div>
                        <span class="text-[11px] font-mono text-stone-500">01 / INVENTORY &amp; HPP</span>
                        <h3 class="mt-2 text-xl font-bold text-[#141A18]">Stok Bahan Baku Terpotong Otomatis per Gelas</h3>
                        <p class="mt-2 text-sm text-stone-600 leading-relaxed">
                            Atur resep menu, <em>prep recipe</em> (sirup/base racikan sendiri), hingga add-on espresso shot.
                            Setiap kali kasir menekan bayar, gramasi biji kopi dan mililiter susu langsung berkurang dengan riwayat mutasi yang jelas.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-stone-200/80 flex flex-wrap gap-2 text-xs font-medium text-stone-700">
                        <span class="px-2.5 py-1 rounded-md bg-white border border-stone-200">Resep per Menu</span>
                        <span class="px-2.5 py-1 rounded-md bg-white border border-stone-200">Prep Recipe</span>
                        <span class="px-2.5 py-1 rounded-md bg-white border border-stone-200">Overhead HPP %</span>
                        <span class="px-2.5 py-1 rounded-md bg-white border border-stone-200">Mutasi Stok</span>
                    </div>
                </div>

                {{-- Bento 2 (Narrow Dark Pine) --}}
                <div class="md:col-span-5 p-7 rounded-2xl bg-[#102F15] text-white flex flex-col justify-between">
                    <div>
                        <span class="text-[11px] font-mono text-[#D8CBB7]">02 / KONTROL KASIR &amp; MULTI-PRINTER</span>
                        <h3 class="mt-2 text-xl font-bold">Shift Anti-Selisih &amp; Cetak Multi-Printer</h3>
                        <p class="mt-2 text-sm text-stone-300 leading-relaxed">
                            Catat modal awal, arus kas, hingga tutup shift akurat. Sekali bayar, pesanan otomatis tercetak ke beberapa printer terpisah: Kasir, Station Bar, dan Station Dapur.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-white/15 flex items-center justify-between text-xs">
                        <span class="text-stone-300">Bluetooth / LAN / USB Thermal</span>
                        <span class="font-semibold text-[#D8CBB7]">Multi-Station</span>
                    </div>
                </div>

                {{-- Bento 3 (Narrow: Offline-First & Auto-Sync) --}}
                <div class="md:col-span-5 p-7 rounded-2xl bg-[#F7F7F5] border border-stone-200/80 flex flex-col justify-between">
                    <div>
                        <span class="text-[11px] font-mono text-stone-500">03 / OFFLINE-FIRST SYNC</span>
                        <h3 class="mt-2 text-xl font-bold text-[#141A18]">Internet Mati, Kasir Tetap Jalan Normal</h3>
                        <p class="mt-2 text-sm text-stone-600 leading-relaxed">
                            Wi-Fi kafe putus saat jam ramai? Semua transaksi tetap bisa diproses dan tersimpan aman di penyimpanan lokal tablet. Begitu internet kembali aktif, seluruh data otomatis tersinkronisasi ke Web Back Office.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-stone-200/80 flex items-center justify-between text-xs font-medium text-stone-700">
                        <span>Simpan Lokal &rarr; Auto-Sync</span>
                        <span class="text-emerald-700 font-semibold">Zero Data Loss</span>
                    </div>
                </div>

                {{-- Bento 4 (Wide) --}}
                <div class="md:col-span-7 p-7 rounded-2xl bg-[#F7F7F5] border border-stone-200/80 flex flex-col justify-between">
                    <div>
                        <span class="text-[11px] font-mono text-stone-500">04 / OWNER MONITORING &amp; LOYALTI</span>
                        <h3 class="mt-2 text-xl font-bold text-[#141A18]">Pantau dari Telegram, Jaga Pelanggan Tetap Kembali</h3>
                        <p class="mt-2 text-sm text-stone-600 leading-relaxed">
                            Tidak perlu nongkrong di kafe seharian. Terima laporan omzet &amp; tutup shift langsung di Telegram pribadi owner,
                            sambil kumpulkan poin loyalti pelanggan otomatis setiap transaksi.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-stone-200/80 flex flex-wrap gap-2 text-xs font-medium text-stone-700">
                        <span class="px-2.5 py-1 rounded-md bg-white border border-stone-200">Bot Telegram Owner</span>
                        <span class="px-2.5 py-1 rounded-md bg-white border border-stone-200">Poin Membership</span>
                        <span class="px-2.5 py-1 rounded-md bg-white border border-stone-200">Export Laporan Excel</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 3-Step Workflow Strip --}}
    <section id="cara-kerja" class="py-16 bg-[#F7F7F5] border-t border-stone-200/80">
        <div class="max-w-6xl mx-auto px-5 sm:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="space-y-2">
                    <span class="font-mono text-xs text-stone-400">LANGKAH 01</span>
                    <h3 class="font-bold text-base text-[#141A18]">Daftar &amp; Aktifkan Kafe</h3>
                    <p class="text-sm text-stone-600 leading-relaxed">Buat akun owner dalam 30 detik. Ruang kerja kafe Anda langsung terisolasi dan aktif trial 14 hari.</p>
                </div>
                <div class="space-y-2">
                    <span class="font-mono text-xs text-stone-400">LANGKAH 02</span>
                    <h3 class="font-bold text-base text-[#141A18]">Masukkan Menu &amp; Resep</h3>
                    <p class="text-sm text-stone-600 leading-relaxed">Input daftar menu, bahan baku, dan tambah akun kasir/barista sesuai kebutuhan shift Anda.</p>
                </div>
                <div class="space-y-2">
                    <span class="font-mono text-xs text-stone-400">LANGKAH 03</span>
                    <h3 class="font-bold text-base text-[#141A18]">Mulai Transaksi &amp; Pantau Profit</h3>
                    <p class="text-sm text-stone-600 leading-relaxed">Kasir langsung berjualan dari tablet/laptop, stok terpotong otomatis, owner pantau profit real-time.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Pricing Section --}}
    <section id="harga" class="py-20 bg-white border-t border-stone-200/80" x-data="{ cycle: 'monthly' }">
        <div class="max-w-6xl mx-auto px-5 sm:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#102F15]">Harga Transparan</p>
                    <h2 class="mt-2 text-3xl sm:text-4xl font-extrabold tracking-[-0.025em] text-[#141A18]">
                        Mulai gratis, bayar saat
                        <span class="font-serif-editorial italic font-normal text-[#102F15]">kafe bertumbuh.</span>
                    </h2>
                </div>

                <div class="inline-flex p-1 rounded-xl bg-stone-100 border border-stone-200/90 self-start md:self-auto">
                    <button type="button" @click="cycle = 'monthly'"
                            class="px-4 py-2 rounded-lg text-xs font-semibold transition cursor-pointer"
                            :class="cycle === 'monthly' ? 'bg-[#102F15] text-white shadow-sm' : 'text-stone-600 hover:text-[#141A18]'">
                        Bulanan
                    </button>
                    <button type="button" @click="cycle = 'yearly'"
                            class="px-4 py-2 rounded-lg text-xs font-semibold transition cursor-pointer"
                            :class="cycle === 'yearly' ? 'bg-[#102F15] text-white shadow-sm' : 'text-stone-600 hover:text-[#141A18]'">
                        Tahunan
                    </button>
                </div>
            </div>

            <div class="mt-12 grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach ($plans as $plan)
                    @php
                        $isPro = $plan->slug === 'pro';
                        $monthlyPrice = (float) $plan->price_monthly;
                        $yearlyNormal = $monthlyPrice * 12;
                        $yearlyPrice = (float) ($plan->price_yearly ?? $yearlyNormal);
                    @endphp
                    <div class="p-7 rounded-2xl flex flex-col justify-between border transition-all {{ $isPro ? 'bg-[#102F15] text-white border-[#102F15] shadow-xl' : 'bg-[#F7F7F5] text-[#141A18] border-stone-200/90' }}">
                        <div>
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-bold">{{ $plan->name }}</h3>
                                @if ($isPro)
                                    <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-[#D8CBB7] text-[#0D1A0F]">Paling Dipilih</span>
                                @endif
                            </div>

                            <div class="mt-5">
                                @if ($plan->slug === 'starter')
                                    <div x-show="cycle === 'monthly'">
                                        <div class="text-xs line-through tabular-nums text-stone-400">
                                            Rp {{ number_format($monthlyPrice, 0, ',', '.') }}/bulan
                                        </div>
                                        <div class="flex items-baseline gap-1.5">
                                            <span class="text-3xl font-extrabold tracking-tight text-[#102F15]">Gratis</span>
                                            <span class="text-xs font-semibold text-emerald-700">14 hari pertama</span>
                                        </div>
                                    </div>
                                    <div x-show="cycle === 'yearly'" x-cloak>
                                        <div class="text-xs line-through tabular-nums text-stone-400">
                                            Rp {{ number_format($yearlyNormal, 0, ',', '.') }}/tahun
                                        </div>
                                        <div class="flex items-baseline gap-1">
                                            <span class="text-3xl font-extrabold tracking-tight tabular-nums">Rp {{ number_format($yearlyPrice, 0, ',', '.') }}</span>
                                            <span class="text-xs text-stone-500">/tahun</span>
                                        </div>
                                        <div class="mt-1 text-[11px] font-semibold text-emerald-700">Termasuk gratis 14 hari pertama</div>
                                    </div>
                                @else
                                    <div x-show="cycle === 'yearly'" x-cloak class="text-xs line-through tabular-nums {{ $isPro ? 'text-stone-400' : 'text-stone-400' }}">
                                        Rp {{ number_format($yearlyNormal, 0, ',', '.') }}
                                    </div>
                                    <div class="flex items-baseline gap-1">
                                        <span x-show="cycle === 'monthly'" class="text-3xl font-extrabold tracking-tight tabular-nums">Rp {{ number_format($monthlyPrice, 0, ',', '.') }}</span>
                                        <span x-show="cycle === 'yearly'" x-cloak class="text-3xl font-extrabold tracking-tight tabular-nums">Rp {{ number_format($yearlyPrice, 0, ',', '.') }}</span>
                                        <span class="text-xs {{ $isPro ? 'text-stone-300' : 'text-stone-500' }}" x-text="cycle === 'yearly' ? '/tahun' : '/bulan'">/bulan</span>
                                    </div>
                                @endif
                            </div>

                            @php
                                $planFeatures = [
                                    ["Maksimal {$plan->max_users} akun user / kasir", true],
                                    [$plan->max_products ? "Maksimal {$plan->max_products} menu aktif" : 'Menu aktif unlimited', true],
                                    ['POS Kasir, Shift & Arus Kas', true],
                                    ['Mode Offline & Auto-Sync Cloud', true],
                                    ['Cetak Multi-Printer (Kasir, Bar, Dapur)', true],
                                    ['Add-ons, Bahan Baku, Resep & HPP Otomatis', $plan->hasFeature('inventory_hpp')],
                                    ['Pajak (PB1/PPN), Member Card & Poin Loyalti', $plan->hasFeature('loyalty')],
                                    ['Notifikasi Telegram Owner', $plan->hasFeature('telegram')],
                                ];
                            @endphp

                            <ul class="mt-6 space-y-3 text-sm">
                                @foreach ($planFeatures as [$label, $included])
                                    <li class="flex items-center gap-2.5 {{ $included ? '' : ($isPro ? 'text-white/35 line-through' : 'text-stone-400 line-through') }}">
                                        @if ($included)
                                            <svg class="w-4 h-4 shrink-0 {{ $isPro ? 'text-[#D8CBB7]' : 'text-[#102F15]' }}" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                        @else
                                            <svg class="w-4 h-4 shrink-0 opacity-40" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                        @endif
                                        <span>{{ $label }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <a :href="'{{ route('register', ['plan' => $plan->id]) }}&cycle=' + cycle"
                           class="mt-8 block text-center py-3 px-4 rounded-xl text-sm font-semibold transition-colors {{ $isPro ? 'bg-[#D8CBB7] hover:bg-white text-[#0D1A0F]' : 'bg-[#141A18] hover:bg-[#102F15] text-white' }}">
                            {{ $plan->slug === 'starter' ? 'Coba Gratis 14 Hari' : 'Mulai dengan ' . $plan->name }}
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Minimalist Final CTA --}}
    <section class="py-16 sm:py-20 bg-[#F7F7F5] border-t border-stone-200/80">
        <div class="max-w-5xl mx-auto px-5 sm:px-8">
            <div class="rounded-3xl bg-[#102F15] text-white px-6 py-12 sm:px-12 sm:py-16 text-center shadow-xl border border-white/10">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#D8CBB7]">Mulai Sekarang</p>
                <h2 class="mt-3 text-2xl sm:text-4xl font-extrabold tracking-[-0.025em] leading-tight max-w-2xl mx-auto">
                    Siap rapikan operasional coffee shop &amp; resto Anda
                    <span class="font-serif-editorial italic font-normal text-[#D8CBB7]">hari ini?</span>
                </h2>
                <p class="mt-4 text-sm sm:text-[15px] text-stone-300 max-w-lg mx-auto leading-relaxed">
                    Coba langsung Apps Kasir Offline-First, cetak multi-printer, Web Back Office, resep, dan HPP selama 14 hari gratis.
                </p>
                <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                    <a href="{{ route('register') }}"
                       class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-[#D8CBB7] hover:bg-white text-[#0D1A0F] text-sm font-semibold transition-colors inline-flex items-center justify-center gap-2">
                        <span>Buat Akun Kafe Gratis</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                    </a>
                    <a href="{{ route('login') }}"
                       class="w-full sm:w-auto px-6 py-3.5 rounded-xl bg-white/10 hover:bg-white/15 text-white text-sm font-semibold transition-colors">
                        Sudah Punya Akun? Masuk
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Clean Footer --}}
    <footer class="mt-auto py-8 bg-white border-t border-stone-200/80 text-xs text-stone-500">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-md bg-[#102F15] text-[#D8CBB7] font-bold text-[10px] flex items-center justify-center">TK</span>
                <span class="font-semibold text-[#141A18]">Tak Kasirin POS</span>
            </div>
            <p class="leading-relaxed">&copy; {{ date('Y') }} Tak Kasirin. Dibangun khusus untuk Coffee Shop &amp; F&amp;B Indonesia.</p>
        </div>
    </footer>

</div>
@endsection
