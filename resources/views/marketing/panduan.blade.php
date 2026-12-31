@extends('layouts.marketing')

@section('title', 'Panduan Penggunaan - Tak Kasirin')

@section('content')
@php
    $adminWa = \App\Models\PlatformSetting::adminWhatsapp();
    $sections = [
        ['id' => 'mulai-cepat', 'num' => '01', 'title' => 'Mulai Cepat & Toko'],
        ['id' => 'menu-produk', 'num' => '02', 'title' => 'Menu, Kategori & Add-ons'],
        ['id' => 'bahan-hpp', 'num' => '03', 'title' => 'Bahan Baku, Resep & HPP'],
        ['id' => 'akun-kasir', 'num' => '04', 'title' => 'Akun & PIN Kasir'],
        ['id' => 'apps-kasir', 'num' => '05', 'title' => 'Apps Kasir Android'],
        ['id' => 'member-poin', 'num' => '06', 'title' => 'Member & Cek Poin'],
        ['id' => 'telegram-owner', 'num' => '07', 'title' => 'Notifikasi Telegram Owner'],
        ['id' => 'langganan', 'num' => '08', 'title' => 'Langganan & Tagihan'],
    ];
@endphp

<div class="min-h-screen bg-[#F7F7F5] text-[#141A18]">
    {{-- Sticky Top Bar --}}
    <header class="sticky top-0 z-30 bg-[#F7F7F5]/90 backdrop-blur-md border-b border-stone-200/80">
        <div class="max-w-6xl mx-auto px-4 sm:px-8 h-14 sm:h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-2 font-bold text-sm sm:text-base text-[#141A18] whitespace-nowrap shrink-0">
                    <img src="{{ asset('images/logo-icon.png') }}" alt="Tak Kasirin" class="w-7 h-7 rounded-lg object-cover">
                    <span>Tak Kasirin</span>
                </a>
                <span class="hidden sm:inline text-stone-300">/</span>
                <span class="hidden sm:inline text-xs font-semibold text-stone-600 whitespace-nowrap">Panduan</span>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @auth
                    <a href="{{ auth()->user()->isSuperAdmin() ? route('admin.dashboard') : route('app.dashboard') }}"
                       class="px-3 sm:px-3.5 py-2 rounded-lg bg-[#102F15] hover:bg-[#194320] text-white text-xs font-semibold transition whitespace-nowrap">
                        <span class="hidden sm:inline">Kembali ke </span>Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-2.5 py-2 text-xs font-semibold text-stone-600 hover:text-[#141A18] transition whitespace-nowrap">Masuk</a>
                    <a href="{{ route('register') }}" class="px-3 sm:px-3.5 py-2 rounded-lg bg-[#102F15] hover:bg-[#194320] text-white text-xs font-semibold transition whitespace-nowrap">Coba Gratis</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Main Docs Layout --}}
    <div class="max-w-6xl mx-auto px-5 sm:px-8 py-10 lg:py-14 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        {{-- Left Sticky Table of Contents --}}
        <aside class="lg:col-span-3 lg:sticky lg:top-24 space-y-6">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-[0.14em] text-stone-400 mb-3">Daftar Isi</div>
                <nav class="space-y-1">
                    @foreach ($sections as $sec)
                        <a href="#{{ $sec['id'] }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-stone-600 hover:text-[#102F15] hover:bg-stone-200/60 transition">
                            <span class="font-mono text-[10px] text-stone-400">{{ $sec['num'] }}</span>
                            <span>{{ $sec['title'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="hidden lg:block p-4 rounded-xl bg-white border border-stone-200/80 space-y-2.5">
                <div class="text-xs font-bold text-[#141A18]">Butuh bantuan langsung?</div>
                <p class="text-[11px] text-stone-500 leading-relaxed">Tim kami siap bantu setup menu, printer thermal, atau instalasi tablet kasir.</p>
                <a href="https://wa.me/{{ $adminWa }}?text={{ urlencode('Halo Admin Tak Kasirin, saya butuh bantuan terkait penggunaan aplikasi.') }}"
                   target="_blank"
                   class="inline-flex items-center justify-center w-full py-2 px-3 rounded-lg bg-[#102F15] hover:bg-[#194320] text-white text-xs font-semibold transition">
                    Chat WhatsApp Admin
                </a>
            </div>
        </aside>

        {{-- Right Content Column --}}
        <main class="lg:col-span-9 space-y-10">
            {{-- Intro --}}
            <div class="pb-8 border-b border-stone-200/80">
                <div class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#102F15] mb-2">Buku Panduan Resmi</div>
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-[#141A18] leading-tight">
                    Panduan Penggunaan <span class="font-display font-extrabold text-[#102F15]">Tak Kasirin.</span>
                </h1>
                <p class="mt-3 text-sm text-stone-600 leading-relaxed max-w-2xl">
                    Pelajari langkah demi langkah menyiapkan outlet, mengatur menu &amp; resep HPP, hingga menghubungkan Aplikasi Kasir Android di tablet Anda.
                </p>
            </div>

            {{-- 01. Mulai Cepat --}}
            <section id="mulai-cepat" class="scroll-mt-24 bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-4">
                <div class="text-[11px] font-mono font-bold text-stone-400">01 / MULAI CEPAT</div>
                <h2 class="text-xl font-bold text-[#141A18] tracking-tight">Pengaturan Outlet &amp; Identitas Struk</h2>
                <p class="text-sm text-stone-600 leading-relaxed">
                    Langkah pertama setelah masuk ke Web Back Office adalah melengkapi identitas outlet di menu <strong>Pengaturan Toko</strong>. Data ini otomatis dipakai sebagai header struk thermal pelanggan.
                </p>
                <ol class="list-decimal list-inside space-y-2 text-sm text-stone-700 leading-relaxed pl-1">
                    <li>Buka menu <strong>Pengaturan Toko</strong> di sidebar kiri.</li>
                    <li>Unggah <strong>Logo Struk</strong> (format PNG/JPG kontras tinggi agar hasil cetak thermal tajam) dan nyalakan toggle <em>Cetak Logo</em>.</li>
                    <li>Isi <strong>Nama Outlet</strong>, <strong>No. WhatsApp</strong>, <strong>Alamat Lengkap</strong>, serta <strong>WiFi &amp; Pesan Footer Struk</strong>.</li>
                    <li><em>Opsional:</em> Nyalakan <strong>QR Code di Struk</strong> lalu tempel link <strong>Google Maps Review</strong> atau <strong>Instagram</strong> outlet agar pelanggan bisa scan langsung dari struk.</li>
                    <li>Klik <strong>Simpan Pengaturan</strong>.</li>
                </ol>
            </section>

            {{-- 02. Menu, Kategori & Add-ons --}}
            <section id="menu-produk" class="scroll-mt-24 bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-4">
                <div class="text-[11px] font-mono font-bold text-stone-400">02 / KATALOG</div>
                <h2 class="text-xl font-bold text-[#141A18] tracking-tight">Kelola Menu, Kategori &amp; Add-ons</h2>
                <p class="text-sm text-stone-600 leading-relaxed">
                    Sebelum kasir bisa bertransaksi, buat kategori terlebih dahulu lalu masukkan daftar menu Anda.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                    <div class="p-4 rounded-xl bg-[#F7F7F5] border border-stone-200/70 space-y-1.5">
                        <div class="text-xs font-bold text-[#141A18]">1. Buat Kategori</div>
                        <p class="text-xs text-stone-600 leading-relaxed">Buka menu <strong>Kategori</strong> lalu kelompokkan menu (misal: <em>Espresso, Non-Coffee, Makanan Utama, Snack</em>) agar kasir cepat mencari item saat jam ramai.</p>
                    </div>
                    <div class="p-4 rounded-xl bg-[#F7F7F5] border border-stone-200/70 space-y-1.5">
                        <div class="text-xs font-bold text-[#141A18]">2. Tambah Menu Produk</div>
                        <p class="text-xs text-stone-600 leading-relaxed">Buka <strong>Menu Produk</strong>, isi nama menu, pilih kategori, harga jual, dan foto (opsional). Kuota menu mengikuti paket aktif (Starter: 35, Pro: 75, Enterprise: Unlimited).</p>
                    </div>
                </div>
                <p class="text-xs text-stone-500 leading-relaxed">
                    <strong>Khusus Paket Pro &amp; Enterprise:</strong> Anda dapat menambahkan <strong>Add-ons &amp; Topping</strong> (seperti <em>Oat Milk +Rp 7.000</em> atau <em>Extra Shot +Rp 5.000</em>) di menu <strong>Add-ons &amp; Topping</strong> lalu mengaitkannya ke menu terkait.
                </p>
            </section>

            {{-- 03. Bahan Baku, Resep & HPP --}}
            <section id="bahan-hpp" class="scroll-mt-24 bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-mono font-bold text-stone-400">03 / INVENTORY &amp; HPP</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-800">KHUSUS PRO &amp; ENTERPRISE</span>
                </div>
                <h2 class="text-xl font-bold text-[#141A18] tracking-tight">Alur Bahan Baku &rarr; Resep &rarr; HPP Otomatis</h2>
                <p class="text-sm text-stone-600 leading-relaxed">
                    Fitur HPP bekerja secara otomatis menghitung modal per porsi dan memotong stok bahan baku setiap kali kasir menyelesaikan transaksi. Urutan pengisiannya cukup 3 tahap:
                </p>

                <div class="space-y-3 text-sm text-stone-700">
                    <div class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-[#102F15] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">1</span>
                        <div>
                            <strong>Input Bahan Baku &amp; Harga Beli</strong> di menu <strong>Bahan Baku</strong>. Gunakan satuan terkecil yang dipakai di resep (misal: <code class="px-1.5 py-0.5 rounded bg-stone-100 text-xs">gram</code>, <code class="px-1.5 py-0.5 rounded bg-stone-100 text-xs">ml</code>, atau <code class="px-1.5 py-0.5 rounded bg-stone-100 text-xs">pcs</code>).
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-[#102F15] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">2</span>
                        <div>
                            <strong>Hubungkan ke Resep Menu</strong> di menu <strong>Menu Produk</strong> (atau langsung di halaman <strong>HPP &amp; Margin</strong>). Tentukan takaran masing-masing bahan untuk 1 porsi menu.
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-[#102F15] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">3</span>
                        <div>
                            <strong>Pantau Margin &amp; Potongan Stok Otomatis</strong>. Setiap kali menu terjual di Apps Kasir, stok bahan baku otomatis berkurang sesuai takaran resep dan profit bersih langsung tercatat di Dashboard.
                        </div>
                    </div>
                </div>

                {{-- Concrete Example --}}
                <div class="rounded-xl border border-stone-200/80 overflow-hidden">
                    <div class="px-4 py-2.5 bg-[#F7F7F5] border-b border-stone-200/80 text-xs font-bold text-[#141A18]">
                        Contoh Nyata: Resep 1 Cup "Es Kopi Susu" (Harga Jual Rp 22.000)
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="text-[11px] text-stone-500 border-b border-stone-100">
                                <tr>
                                    <th class="px-4 py-2.5 font-semibold">Bahan Baku</th>
                                    <th class="px-4 py-2.5 font-semibold">Takaran / Porsi</th>
                                    <th class="px-4 py-2.5 font-semibold text-right">Biaya Bahan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100 text-stone-700">
                                <tr><td class="px-4 py-2">Biji Kopi House Blend</td><td class="px-4 py-2">18 gr</td><td class="px-4 py-2 text-right tabular-nums">Rp 3.600</td></tr>
                                <tr><td class="px-4 py-2">Susu UHT Full Cream</td><td class="px-4 py-2">150 ml</td><td class="px-4 py-2 text-right tabular-nums">Rp 2.700</td></tr>
                                <tr><td class="px-4 py-2">Sirup Gula Aren</td><td class="px-4 py-2">25 ml</td><td class="px-4 py-2 text-right tabular-nums">Rp 1.200</td></tr>
                                <tr><td class="px-4 py-2">Cup + Tutup + Sedotan</td><td class="px-4 py-2">1 pcs</td><td class="px-4 py-2 text-right tabular-nums">Rp 1.000</td></tr>
                                <tr class="bg-[#EBF2EC]/60 font-bold text-[#102F15]">
                                    <td class="px-4 py-2.5" colspan="2">Total HPP (Modal) &rarr; Profit Kotor Rp 13.500 (Margin 61,4%)</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">Rp 8.500</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- 04. Akun & PIN Kasir --}}
            <section id="akun-kasir" class="scroll-mt-24 bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-4">
                <div class="text-[11px] font-mono font-bold text-stone-400">04 / STAF KASIR</div>
                <h2 class="text-xl font-bold text-[#141A18] tracking-tight">Membuat Akun &amp; PIN Kasir</h2>
                <p class="text-sm text-stone-600 leading-relaxed">
                    Kasir login ke Aplikasi Tablet menggunakan <strong>PIN 6 digit</strong> agar pergantian shift lebih cepat tanpa mengetik email dan password berulang kali.
                </p>
                <ol class="list-decimal list-inside space-y-2 text-sm text-stone-700 leading-relaxed pl-1">
                    <li>Buka menu <strong>Pengguna</strong> di Back Office.</li>
                    <li>Klik <strong>+ Tambah Pengguna</strong>, isi nama staf kasir, email, dan buat <strong>PIN 6 angka</strong>.</li>
                    <li>Pastikan status akun <strong>Aktif</strong>, lalu klik Simpan.</li>
                    <li>Akun kasir tersebut akan langsung muncul di layar pemilihan kasir pada Apps Kasir Android.</li>
                </ol>
            </section>

            {{-- 05. Apps Kasir Android --}}
            <section id="apps-kasir" class="scroll-mt-24 bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-4">
                <div class="text-[11px] font-mono font-bold text-stone-400">05 / APLIKASI KASIR</div>
                <h2 class="text-xl font-bold text-[#141A18] tracking-tight">Install &amp; Login Apps Kasir Android</h2>
                <p class="text-sm text-stone-600 leading-relaxed">
                    Web Back Office digunakan oleh Owner untuk manajemen &amp; laporan, sedangkan transaksi harian dilakukan melalui <strong>Aplikasi Kasir Android</strong> di tablet/HP kasir.
                </p>
                <ol class="list-decimal list-inside space-y-2 text-sm text-stone-700 leading-relaxed pl-1">
                    <li>Buka <strong>Pengaturan Toko</strong> di Back Office. Di bagian paling atas terdapat <strong>Kode Outlet</strong> dan <strong>QR Code Download APK</strong>.</li>
                    <li>Scan QR Code menggunakan kamera tablet Android kasir untuk mengunduh file APK.</li>
                    <li>Buka file APK yang terunduh. Jika Android meminta izin, aktifkan <strong>Izinkan install dari sumber ini</strong>.</li>
                    <li>Buka aplikasi <strong>Tak Kasirin POS</strong>, masukkan <strong>Kode Outlet</strong> Anda (contoh: <code class="px-1.5 py-0.5 rounded bg-stone-100 text-xs">kopi-senja</code>).</li>
                    <li>Pilih nama kasir lalu masukkan <strong>PIN 6 digit</strong> untuk mulai membuka shift dan bertransaksi.</li>
                </ol>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1 text-xs">
                    <div class="p-3.5 rounded-xl bg-[#F7F7F5] border border-stone-200/70">
                        <div class="font-bold text-[#141A18]">Mode Offline &amp; Auto-Sync</div>
                        <p class="text-stone-600 mt-1 leading-relaxed">Jika WiFi outlet putus, kasir tetap bisa mencatat transaksi &amp; cetak struk. Data otomatis tersinkron ke cloud begitu internet kembali nyala.</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-[#F7F7F5] border border-stone-200/70">
                        <div class="font-bold text-[#141A18]">Cetak Multi-Printer</div>
                        <p class="text-stone-600 mt-1 leading-relaxed">Mendukung cetak paralel ke printer kasir (struk pelanggan), printer bar (tiket minuman), dan printer dapur (tiket makanan) via Bluetooth atau LAN.</p>
                    </div>
                </div>
            </section>

            {{-- 06. Member & Cek Poin Pelanggan --}}
            <section id="member-poin" class="scroll-mt-24 bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-mono font-bold text-stone-400">06 / LOYALTY MEMBER</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-800">KHUSUS PRO &amp; ENTERPRISE</span>
                </div>
                <h2 class="text-xl font-bold text-[#141A18] tracking-tight">Program Member &amp; Kartu Cek Poin Digital</h2>
                <p class="text-sm text-stone-600 leading-relaxed">
                    Pelanggan dapat mengumpulkan poin otomatis setiap transaksi dan mengecek saldo poin mereka sendiri dari HP melalui link khusus outlet Anda.
                </p>
                <ol class="list-decimal list-inside space-y-2 text-sm text-stone-700 leading-relaxed pl-1">
                    <li>Buka <strong>Pengaturan Toko</strong> &rarr; tab <strong>Pajak &amp; Loyalty</strong>, lalu nyalakan <strong>Loyalty &amp; Poin Member</strong>.</li>
                    <li>Atur nominal belanja per 1 poin, nilai tukar 1 poin (Rp), dan minimal penukaran poin.</li>
                    <li>Salin <strong>Link Cek Poin Pelanggan</strong> (<code class="px-1.5 py-0.5 rounded bg-stone-100 text-xs">/member/kode-outlet</code>) lalu taruh di Bio Instagram atau pasang sebagai <strong>QR Code di Struk</strong>.</li>
                    <li>Pelanggan cukup memasukkan nomor HP di link tersebut untuk melihat Kartu Member Digital, saldo poin, nilai potongan, dan riwayat transaksi terakhir.</li>
                </ol>
            </section>

            {{-- 07. Notifikasi Telegram Owner --}}
            <section id="telegram-owner" class="scroll-mt-24 bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-mono font-bold text-stone-400">07 / NOTIFIKASI TELEGRAM</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-800">KHUSUS ENTERPRISE</span>
                </div>
                <h2 class="text-xl font-bold text-[#141A18] tracking-tight">Setup Notifikasi Telegram Owner</h2>
                <p class="text-sm text-stone-600 leading-relaxed">
                    Pantau ringkasan tutup shift, omzet harian, dan peringatan stok menipis langsung di Telegram Anda secara real-time. Setiap outlet menggunakan bot Telegram pribadi yang terenkripsi.
                </p>
                <ol class="list-decimal list-inside space-y-2.5 text-sm text-stone-700 leading-relaxed pl-1">
                    <li>Buka aplikasi <strong>Telegram</strong>, cari <strong>@BotFather</strong>, lalu kirim perintah <code class="px-1.5 py-0.5 rounded bg-stone-100 text-xs">/newbot</code>.</li>
                    <li>Ikuti instruksi untuk memberi nama dan username bot (akhiran <code class="px-1.5 py-0.5 rounded bg-stone-100 text-xs">bot</code>), lalu salin <strong>HTTP API Token</strong> yang diberikan.</li>
                    <li>Klik link bot baru Anda di pesan BotFather lalu tekan tombol <strong>Start</strong> agar bot diizinkan mengirim pesan ke Anda.</li>
                    <li>Cari <strong>@userinfobot</strong> di Telegram lalu tekan <strong>Start</strong> untuk melihat angka <strong>Id (Chat ID)</strong> akun Telegram Anda.</li>
                    <li>Buka Back Office &rarr; <strong>Pengaturan Toko</strong> &rarr; tab <strong>Telegram Owner</strong>, tempel <strong>Bot Token</strong> dan <strong>Owner Chat ID</strong>, lalu klik <strong>Simpan Pengaturan</strong>.</li>
                    <li>Klik tombol <strong>Kirim Tes Notifikasi</strong> untuk memastikan pesan berhasil masuk ke Telegram Anda.</li>
                </ol>
            </section>

            {{-- 08. Langganan & Tagihan --}}
            <section id="langganan" class="scroll-mt-24 bg-white rounded-2xl border border-stone-200/80 p-6 sm:p-8 space-y-4">
                <div class="text-[11px] font-mono font-bold text-stone-400">08 / LANGGANAN</div>
                <h2 class="text-xl font-bold text-[#141A18] tracking-tight">Perpanjang, Upgrade &amp; Konfirmasi Pembayaran</h2>
                <ol class="list-decimal list-inside space-y-2 text-sm text-stone-700 leading-relaxed pl-1">
                    <li>Buka menu <strong>Langganan &amp; Tagihan</strong> di Back Office.</li>
                    <li>Pilih siklus pembayaran (<strong>Bulanan</strong> atau <strong>Tahunan lebih hemat</strong>) lalu klik paket yang diinginkan.</li>
                    <li>Pilih rekening bank tujuan transfer, salin nomor rekening, dan lakukan transfer sesuai nominal invoice.</li>
                    <li>Klik <strong>Konfirmasi via WhatsApp</strong> untuk mengirim bukti transfer ke Admin. Setelah diverifikasi, paket langsung aktif dan <strong>Invoice Lunas</strong> otomatis dikirim ke email Anda.</li>
                </ol>
            </section>

            {{-- Mobile Help Card (paling bawah di layar HP agar user baca panduan dulu) --}}
            <div class="lg:hidden p-5 rounded-2xl bg-white border border-stone-200/80 space-y-3">
                <div class="text-sm font-bold text-[#141A18]">Masih butuh bantuan langsung?</div>
                <p class="text-xs text-stone-500 leading-relaxed">Tim kami siap bantu setup menu, printer thermal, atau instalasi tablet kasir Anda.</p>
                <a href="https://wa.me/{{ $adminWa }}?text={{ urlencode('Halo Admin Tak Kasirin, saya butuh bantuan terkait penggunaan aplikasi.') }}"
                   target="_blank"
                   class="inline-flex items-center justify-center w-full py-2.5 px-4 rounded-xl bg-[#102F15] hover:bg-[#194320] text-white text-xs font-semibold transition">
                    Chat WhatsApp Admin
                </a>
            </div>
        </main>
    </div>
</div>
@endsection
