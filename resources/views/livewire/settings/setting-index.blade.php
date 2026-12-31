<div class="min-h-screen bg-[#F7F7F5] dark:bg-[#0D1110] transition-colors duration-200">
    @include('livewire.includes.sidebar')

    <div class="main-content-layout flex flex-col min-h-screen">
        @include('livewire.includes.header', [
            'title' => 'Pengaturan Toko',
            'subtitle' => 'Identitas outlet, struk thermal, dan loyalty member',
        ])

        <main class="p-4 sm:p-6 space-y-5 flex-1 max-w-[1600px] w-full mx-auto">

            @include('livewire.includes.flash-toast')

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

                {{-- KOLOM KIRI: FORM PENGATURAN --}}
                @php
                    $previewRate = max(0, min(100, is_numeric($tax_rate) ? (float) $tax_rate : 0));
                    $previewTaxLabel = trim((string) $tax_name) ?: 'PB1';
                    $previewRateFmt = \App\Services\TaxService::formatRate($previewRate);
                @endphp
                <div class="xl:col-span-7 2xl:col-span-8" x-data="{ activeTab: 'store' }">
                    <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 overflow-hidden transition-colors">

                        <div class="px-3 sm:px-6 pt-2 pb-0 border-b border-stone-200/80 dark:border-white/10">
                            {{-- 3-Tab Navigation --}}
                            <div class="flex items-center gap-0.5 sm:gap-1 overflow-x-auto -mb-px [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                                <button type="button" @click="activeTab = 'store'"
                                    :class="activeTab === 'store' ? 'border-[#102F15] dark:border-[#D8CBB7] text-stone-900 dark:text-white font-semibold' : 'border-transparent text-stone-500 dark:text-stone-400 hover:text-stone-800 dark:hover:text-stone-200'"
                                    class="px-2.5 sm:px-3.5 py-2.5 text-[11px] sm:text-xs border-b-2 transition-colors whitespace-nowrap cursor-pointer">
                                    Toko &amp; Struk
                                </button>
                                <button type="button" @click="activeTab = 'tax_loyalty'"
                                    :class="activeTab === 'tax_loyalty' ? 'border-[#102F15] dark:border-[#D8CBB7] text-stone-900 dark:text-white font-semibold' : 'border-transparent text-stone-500 dark:text-stone-400 hover:text-stone-800 dark:hover:text-stone-200'"
                                    class="px-2.5 sm:px-3.5 py-2.5 text-[11px] sm:text-xs border-b-2 transition-colors whitespace-nowrap cursor-pointer inline-flex items-center gap-1.5">
                                    <span>Pajak &amp; Loyalty</span>
                                    @if(! (current_tenant()?->hasFeature('loyalty') ?? false))
                                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">PRO</span>
                                    @endif
                                </button>
                                <button type="button" @click="activeTab = 'telegram'"
                                    :class="activeTab === 'telegram' ? 'border-[#102F15] dark:border-[#D8CBB7] text-stone-900 dark:text-white font-semibold' : 'border-transparent text-stone-500 dark:text-stone-400 hover:text-stone-800 dark:hover:text-stone-200'"
                                    class="px-2.5 sm:px-3.5 py-2.5 text-[11px] sm:text-xs border-b-2 transition-colors whitespace-nowrap cursor-pointer inline-flex items-center gap-1.5">
                                    <span>Telegram</span>
                                    <span class="hidden sm:inline">Owner</span>
                                    @if(! (current_tenant()?->hasFeature('telegram') ?? false))
                                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">PRO</span>
                                    @endif
                                </button>
                            </div>
                        </div>

                        <form wire:submit.prevent="update" class="p-5 sm:p-6">

                            @if ($errors->any())
                                <div class="mb-5 rounded-xl border border-rose-500/30 bg-rose-50 dark:bg-rose-950/35 px-4 py-3 text-xs text-rose-700 dark:text-rose-200 space-y-1">
                                    <div class="font-bold">Gagal menyimpan pengaturan:</div>
                                    <ul class="list-disc list-inside space-y-0.5">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            {{-- TAB 1: TOKO & STRUK --}}
                            <div x-show="activeTab === 'store'" class="space-y-7">

                            {{-- APLIKASI KASIR ANDROID & KODE OUTLET --}}
                            @if(current_tenant())
                            @php
                                $latestApk = \App\Models\AppRelease::latestActive('android');
                                $apkDownloadUrl = rtrim((string) config('app.url'), '/') . '/download/pos-apk';
                            @endphp
                            <div x-data="{ copied: false, showQrModal: false, code: @js(current_tenant()->slug) }"
                                 class="rounded-2xl bg-[#EBF2EC]/60 dark:bg-white/[0.03] border border-[#102F15]/15 dark:border-white/10 overflow-hidden">
                                {{-- Top Row: Kode Outlet --}}
                                <div class="px-4 sm:px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <div class="text-[11px] font-semibold uppercase tracking-wider text-[#102F15] dark:text-[#D8CBB7]">Kode Outlet (Login Apps Kasir)</div>
                                        <p class="text-xs text-stone-600 dark:text-stone-400 mt-0.5">Masukkan kode ini di layar awal Aplikasi Tablet Kasir sebelum login PIN.</p>
                                    </div>
                                    <div class="flex items-center gap-2 w-full sm:w-auto shrink-0">
                                        <code class="flex-1 sm:flex-none text-center px-3.5 py-2 rounded-lg bg-white dark:bg-[#1B2220] border border-stone-200 dark:border-white/10 font-mono text-xs font-bold text-[#102F15] dark:text-[#D8CBB7] tracking-wide" x-text="code"></code>
                                        <button type="button"
                                                @click="navigator.clipboard.writeText(code); copied = true; setTimeout(() => copied = false, 2000)"
                                                class="px-4 py-2 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:hover:bg-white dark:text-[#0D1A0F] text-white text-xs font-semibold transition cursor-pointer shrink-0">
                                            <span x-text="copied ? 'Tersalin!' : 'Salin'">Salin</span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Bottom Row: Download APK & Scannable QR --}}
                                <div class="px-4 sm:px-5 py-4 border-t border-[#102F15]/10 dark:border-white/10 bg-white/50 dark:bg-white/[0.02]">
                                    @if($latestApk && $latestApk->hasDownloadSource())
                                        <div class="flex flex-col sm:flex-row items-center sm:items-center gap-4 sm:gap-5 text-center sm:text-left">
                                            <button type="button"
                                                    @click="showQrModal = true"
                                                    title="Klik untuk memperbesar QR Code"
                                                    class="group relative p-2 rounded-xl bg-white border border-stone-200/90 shadow-xs hover:border-[#102F15]/40 transition shrink-0 cursor-pointer">
                                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=6&data={{ urlencode($apkDownloadUrl) }}"
                                                     alt="QR Download APK Kasir"
                                                     class="w-28 h-28 rounded-lg"
                                                     loading="lazy">
                                                <span class="absolute inset-x-2 bottom-2 py-0.5 rounded-md bg-stone-900/80 text-white text-[10px] font-medium text-center opacity-0 group-hover:opacity-100 transition">
                                                    Perbesar QR
                                                </span>
                                            </button>

                                            <div class="flex-1 min-w-0 w-full space-y-2.5">
                                                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                                                    <span class="text-sm font-semibold text-stone-900 dark:text-white">Download Aplikasi Kasir (Android)</span>
                                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#102F15]/10 dark:bg-[#D8CBB7]/15 text-[#102F15] dark:text-[#D8CBB7]">
                                                        v{{ $latestApk->version }}@if($latestApk->formattedFileSize()) · {{ $latestApk->formattedFileSize() }}@endif
                                                    </span>
                                                </div>
                                                <p class="text-xs text-stone-600 dark:text-stone-400 leading-relaxed max-w-xl mx-auto sm:mx-0">
                                                    Scan QR pakai kamera tablet kasir, atau klik tombol di bawah. Izinkan <strong class="text-stone-800 dark:text-stone-200">Install dari sumber tidak dikenal</strong>, lalu masukkan Kode Outlet &amp; PIN kasir.
                                                </p>
                                                <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2 pt-1">
                                                    <a href="{{ $apkDownloadUrl }}"
                                                       class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:hover:bg-white text-white dark:text-[#0D1A0F] text-xs font-semibold transition">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                                        Download APK v{{ $latestApk->version }}
                                                    </a>
                                                    <button type="button"
                                                            @click="showQrModal = true"
                                                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-lg border border-stone-200 dark:border-white/15 bg-white dark:bg-white/5 hover:bg-stone-50 dark:hover:bg-white/10 text-stone-700 dark:text-stone-200 text-xs font-semibold transition cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path></svg>
                                                        Perbesar QR
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Modal Perbesar QR Code --}}
                                        <div x-show="showQrModal"
                                             x-cloak
                                             @keydown.escape.window="showQrModal = false"
                                             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
                                            <div @click.outside="showQrModal = false"
                                                 class="w-full max-w-sm rounded-2xl bg-white dark:bg-[#141918] border border-stone-200 dark:border-white/10 shadow-2xl p-6 text-center space-y-4">
                                                <div class="flex items-center justify-between">
                                                    <div class="text-left">
                                                        <h4 class="text-sm font-bold text-stone-900 dark:text-white">Scan QR Download APK</h4>
                                                        <p class="text-[11px] text-stone-500 dark:text-stone-400">Tak Kasirin POS v{{ $latestApk->version }}@if($latestApk->formattedFileSize()) · {{ $latestApk->formattedFileSize() }}@endif</p>
                                                    </div>
                                                    <button type="button" @click="showQrModal = false"
                                                            class="p-1.5 rounded-lg text-stone-400 hover:text-stone-700 dark:hover:text-white hover:bg-stone-100 dark:hover:bg-white/10 transition cursor-pointer">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                    </button>
                                                </div>

                                                <div class="inline-block p-3 rounded-2xl bg-white border border-stone-200 shadow-xs">
                                                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=320x320&margin=8&data={{ urlencode($apkDownloadUrl) }}"
                                                         alt="QR Download APK Kasir Besar"
                                                         class="w-64 h-64 rounded-lg">
                                                </div>

                                                <div class="rounded-xl bg-stone-50 dark:bg-white/5 border border-stone-200/80 dark:border-white/10 px-3.5 py-2.5 flex items-center justify-between gap-2">
                                                    <span class="text-[11px] font-medium text-stone-500 dark:text-stone-400">Kode Outlet</span>
                                                    <code class="font-mono text-xs font-bold text-[#102F15] dark:text-[#D8CBB7]" x-text="code"></code>
                                                </div>

                                                <p class="text-[11px] text-stone-500 dark:text-stone-400">
                                                    Arahkan kamera tablet Android kasir ke QR Code di atas untuk langsung mengunduh file APK.
                                                </p>
                                            </div>
                                        </div>
                                    @else
                                        <div class="text-xs text-stone-500 dark:text-stone-400">
                                            File APK Aplikasi Kasir belum dirilis oleh admin. Hubungi tim Tak Kasirin untuk link instalasi.
                                        </div>
                                    @endif
                                </div>
                            </div>
                            @endif

                            {{-- SECTION 1: LOGO STRUK --}}
                            <section class="space-y-4">
                                <div class="flex items-center justify-between gap-4">
                                    <div>
                                        <h3 class="text-xs font-semibold text-stone-900 dark:text-white uppercase tracking-wider">Logo Struk</h3>
                                        <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">Logo monokrom untuk dicetak di bagian atas struk thermal</p>
                                    </div>
                                    <label class="inline-flex items-center gap-2 cursor-pointer shrink-0" title="Aktifkan/Nonaktifkan cetak logo pada struk">
                                        <span class="text-xs font-medium text-stone-600 dark:text-stone-300 hidden sm:inline">Cetak Logo</span>
                                        <div class="relative inline-flex items-center">
                                            <input type="checkbox" wire:model.live="show_logo_receipt" class="sr-only peer">
                                            <div class="w-11 h-6 bg-stone-300 peer-focus:outline-none rounded-full peer dark:bg-white/20 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white dark:peer-checked:after:bg-[#0D1A0F] after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#102F15] dark:peer-checked:bg-[#D8CBB7]"></div>
                                        </div>
                                    </label>
                                </div>

                                <div class="p-4 rounded-xl border border-stone-200/80 dark:border-white/10 bg-stone-50/60 dark:bg-white/[0.02]">
                                    <div class="flex flex-col sm:flex-row items-center gap-4">
                                        {{-- Thumbnail --}}
                                        <div class="relative w-24 h-24 rounded-xl border border-dashed border-stone-300 dark:border-white/15 bg-white dark:bg-[#1B2220] flex items-center justify-center p-2 overflow-hidden shrink-0">
                                            @if ($new_logo)
                                                <img src="{{ $new_logo->temporaryUrl() }}" alt="Preview Logo Baru" class="w-full h-full object-contain filter grayscale contrast-150">
                                                <span class="absolute top-1 right-1 bg-[#102F15] text-white text-[9px] font-semibold px-1.5 py-0.5 rounded">Baru</span>
                                            @elseif ($shop_logo)
                                                <img src="{{ asset('storage/' . $shop_logo) }}" alt="Logo Saat Ini" class="w-full h-full object-contain filter grayscale contrast-150">
                                            @else
                                                <div class="text-center text-stone-400 dark:text-stone-500">
                                                    <svg class="w-7 h-7 mx-auto stroke-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                    </svg>
                                                    <span class="text-[10px] block mt-1 font-medium">Kosong</span>
                                                </div>
                                            @endif

                                            <div wire:loading.flex wire:target="new_logo" class="absolute inset-0 bg-stone-950/75 backdrop-blur-xs flex-col items-center justify-center gap-1.5 text-white text-[10px] font-medium">
                                                <svg class="animate-spin w-5 h-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                                <span>Mengunggah...</span>
                                            </div>
                                        </div>

                                        {{-- Upload Controls --}}
                                        <div class="flex-1 w-full space-y-2.5 text-center sm:text-left">
                                            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                                                <label for="shop_logo_input"
                                                    class="cursor-pointer inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:hover:bg-white text-white dark:text-[#0D1A0F] text-xs font-semibold transition-colors">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                                    </svg>
                                                    <span>{{ ($shop_logo || $new_logo) ? 'Ganti Logo' : 'Upload Logo' }}</span>
                                                </label>
                                                <input id="shop_logo_input" type="file" wire:model="new_logo" accept="image/*" class="sr-only"
                                                    wire:key="logo-input-{{ $new_logo ? 'selected' : ($shop_logo ? 'has-logo' : 'empty') }}">

                                                @if ($new_logo)
                                                    <button type="button" wire:click="cancelNewLogo"
                                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-stone-200 dark:border-white/10 bg-white dark:bg-transparent text-stone-700 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/5 text-xs font-medium transition-colors cursor-pointer">
                                                        Batal
                                                    </button>
                                                @elseif ($shop_logo)
                                                    <button type="button" onclick="confirmRemoveLogo()"
                                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-rose-200 dark:border-rose-500/30 bg-white dark:bg-transparent text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 text-xs font-medium transition-colors cursor-pointer">
                                                        Hapus Logo
                                                    </button>
                                                @endif
                                            </div>

                                            <p class="text-[11px] text-stone-500 dark:text-stone-400 leading-relaxed">
                                                Format PNG, JPG, atau WebP (maks. 5MB). Gunakan logo berlatar transparan atau putih dengan kontras tegas agar hasil cetak thermal tajam.
                                            </p>

                                            @error('new_logo')
                                                <span class="text-rose-600 dark:text-rose-400 text-xs font-medium block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </section>

                            {{-- SECTION 2: INFORMASI OUTLET --}}
                            <section class="space-y-4 pt-6 border-t border-stone-100 dark:border-white/[0.06]">
                                <div>
                                    <h3 class="text-xs font-semibold text-stone-900 dark:text-white uppercase tracking-wider">Informasi Outlet</h3>
                                    <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">Nama, kontak, dan alamat yang dicetak pada struk pelanggan</p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">
                                            Nama Outlet <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="text" wire:model.live="shop_name"
                                            class="w-full px-3.5 py-2 text-sm border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white placeholder-stone-400 transition-colors"
                                            placeholder="Contoh: Kopi Nusantara">
                                        @error('shop_name') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">
                                            Nomor WhatsApp / Telepon
                                        </label>
                                        <input type="text" wire:model.live="phone"
                                            class="w-full px-3.5 py-2 text-sm border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white placeholder-stone-400 transition-colors"
                                            placeholder="Contoh: 0812-3456-7890">
                                        @error('phone') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">
                                            Alamat Outlet <span class="text-rose-500">*</span>
                                        </label>
                                        <textarea wire:model.live="address" rows="2"
                                            class="w-full px-3.5 py-2 text-sm border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white placeholder-stone-400 transition-colors"
                                            placeholder="Jl. Merdeka No. 12"></textarea>
                                        @error('address') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                            </section>

                            {{-- SECTION 3: WIFI & FOOTER STRUK --}}
                            <section class="space-y-4 pt-6 border-t border-stone-100 dark:border-white/[0.06]">
                                <div>
                                    <h3 class="text-xs font-semibold text-stone-900 dark:text-white uppercase tracking-wider">WiFi &amp; Pesan Bawah Struk</h3>
                                    <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">Dicetak di bagian bawah setiap struk pelanggan</p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">Nama WiFi (SSID)</label>
                                        <input type="text" wire:model.live="wifi_name"
                                            class="w-full px-3.5 py-2 text-sm border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white placeholder-stone-400 transition-colors"
                                            placeholder="Contoh: Cafe_Free_WiFi">
                                        @error('wifi_name') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">Password WiFi</label>
                                        <input type="text" wire:model.live="wifi_password"
                                            class="w-full px-3.5 py-2 text-sm border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white placeholder-stone-400 transition-colors"
                                            placeholder="Contoh: ngopidulu2026">
                                        @error('wifi_password') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">Pesan Footer Struk</label>
                                        <input type="text" wire:model.live="receipt_footer"
                                            class="w-full px-3.5 py-2 text-sm border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white placeholder-stone-400 transition-colors"
                                            placeholder="Contoh: Terima kasih atas kunjungannya!">
                                        @error('receipt_footer') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                            </section>

                            {{-- SECTION 3B: QR CODE KUSTOM DI STRUK (GOOGLE MAPS / INSTAGRAM) --}}
                            <section class="space-y-4 pt-6 border-t border-stone-100 dark:border-white/[0.06]">
                                <div class="flex items-center justify-between gap-4">
                                    <div>
                                        <h3 class="text-xs font-semibold text-stone-900 dark:text-white uppercase tracking-wider">QR Code di Struk</h3>
                                        <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">Cetak QR link Google Maps Review, Instagram, atau WhatsApp di bagian bawah struk pelanggan</p>
                                    </div>
                                    <label class="inline-flex items-center gap-2 cursor-pointer shrink-0">
                                        <span class="text-xs font-medium text-stone-600 dark:text-stone-300 hidden sm:inline">{{ $receipt_qr_enabled ? 'Aktif' : 'Nonaktif' }}</span>
                                        <div class="relative inline-flex items-center">
                                            <input type="checkbox" wire:model.live="receipt_qr_enabled" class="sr-only peer">
                                            <div class="w-11 h-6 bg-stone-300 peer-focus:outline-none rounded-full peer dark:bg-white/20 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white dark:peer-checked:after:bg-[#0D1A0F] after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#102F15] dark:peer-checked:bg-[#D8CBB7]"></div>
                                        </div>
                                    </label>
                                </div>

                                @if ($receipt_qr_enabled)
                                    <div class="p-4 rounded-xl border border-stone-200/80 dark:border-white/10 bg-stone-50/60 dark:bg-white/[0.02] space-y-3.5">
                                        <div>
                                            <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">
                                                Link Tujuan QR <span class="text-rose-500">*</span>
                                            </label>
                                            <input type="url" wire:model.live="receipt_qr_url"
                                                   class="w-full px-3.5 py-2 text-sm border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white placeholder-stone-400 transition-colors"
                                                   placeholder="https://g.page/r/... atau https://instagram.com/namaoutlet">
                                            @error('receipt_qr_url') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                                        </div>

                                        <div>
                                            <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">
                                                Teks di Bawah QR
                                            </label>
                                            <input type="text" wire:model.live="receipt_qr_label" maxlength="80"
                                                   class="w-full px-3.5 py-2 text-sm border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white placeholder-stone-400 transition-colors"
                                                   placeholder="Contoh: Scan untuk Ulasan Google Maps">
                                            @error('receipt_qr_label') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                                        </div>
                                    </div>
                                @endif
                            </section>

                            {{-- SECTION 4: OTOMATISASI CETAK --}}
                            <section class="space-y-4 pt-6 border-t border-stone-100 dark:border-white/[0.06]">
                                <div>
                                    <h3 class="text-xs font-semibold text-stone-900 dark:text-white uppercase tracking-wider">Otomatisasi Cetak</h3>
                                    <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">Langsung cetak struk atau tiket dapur setelah pembayaran selesai di kasir</p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div class="p-4 rounded-xl border border-stone-200/80 dark:border-white/10 bg-stone-50/60 dark:bg-white/[0.02] flex items-center justify-between gap-3">
                                        <div>
                                            <span class="block text-xs font-semibold text-stone-900 dark:text-white">Struk Pelanggan</span>
                                            <span class="text-[11px] text-stone-500 dark:text-stone-400">Otomatis cetak bukti bayar</span>
                                        </div>
                                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                            <input type="checkbox" wire:model.live="auto_print_receipt" class="sr-only peer">
                                            <div class="w-11 h-6 bg-stone-300 peer-focus:outline-none rounded-full peer dark:bg-white/20 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white dark:peer-checked:after:bg-[#0D1A0F] after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#102F15] dark:peer-checked:bg-[#D8CBB7]"></div>
                                        </label>
                                    </div>

                                    <div class="p-4 rounded-xl border border-stone-200/80 dark:border-white/10 bg-stone-50/60 dark:bg-white/[0.02] flex items-center justify-between gap-3">
                                        <div>
                                            <span class="block text-xs font-semibold text-stone-900 dark:text-white">Tiket Barista &amp; Dapur</span>
                                            <span class="text-[11px] text-stone-500 dark:text-stone-400">Otomatis cetak tiket pesanan</span>
                                        </div>
                                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                            <input type="checkbox" wire:model.live="auto_print_kitchen" class="sr-only peer">
                                            <div class="w-11 h-6 bg-stone-300 peer-focus:outline-none rounded-full peer dark:bg-white/20 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white dark:peer-checked:after:bg-[#0D1A0F] after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#102F15] dark:peer-checked:bg-[#D8CBB7]"></div>
                                        </label>
                                    </div>
                                </div>
                            </section>

                            </div>{{-- END TAB 1 --}}

                            {{-- TAB 2: PAJAK & LOYALTY --}}
                            <div x-show="activeTab === 'tax_loyalty'" x-cloak style="display: none;" class="space-y-7">

                            {{-- SECTION: PAJAK (TAX) --}}
                            @php $canUseTaxLoyalty = current_tenant()?->hasFeature('loyalty') ?? false; @endphp
                            <section class="space-y-4">
                                <div class="flex items-center justify-between gap-4">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <h3 class="text-xs font-semibold text-stone-900 dark:text-white uppercase tracking-wider">Pajak (Tax)</h3>
                                            @if(! $canUseTaxLoyalty)
                                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">PRO</span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">
                                            {{ $canUseTaxLoyalty ? 'Otomatis diterapkan di Kasir POS sesuai tarif dan mode yang dipilih' : 'Upgrade ke paket Pro untuk mengaktifkan Pajak PB1/PPN & Biaya Take Away.' }}
                                        </p>
                                    </div>
                                    @if($canUseTaxLoyalty)
                                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                            <input type="checkbox" wire:model.live="tax_enabled" class="sr-only peer">
                                            <div class="w-11 h-6 bg-stone-300 peer-focus:outline-none rounded-full peer dark:bg-white/20 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white dark:peer-checked:after:bg-[#0D1A0F] after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#102F15] dark:peer-checked:bg-[#D8CBB7]"></div>
                                        </label>
                                    @else
                                        <a href="{{ route('app.billing') }}"
                                           class="px-3 py-1.5 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:text-[#0D1A0F] text-white text-xs font-semibold transition shrink-0">
                                            Upgrade Pro
                                        </a>
                                    @endif
                                </div>

                                <div class="space-y-4 p-4 rounded-xl border border-stone-200/80 dark:border-white/10 bg-stone-50/60 dark:bg-white/[0.02] transition-opacity {{ ($canUseTaxLoyalty && $tax_enabled) ? '' : 'opacity-50 pointer-events-none select-none' }}">
                                    {{-- Nama Pajak & Tarif % --}}
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                        <div>
                                            <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">Label Pajak</label>
                                            <input type="text" wire:model.live="tax_name" maxlength="50"
                                                class="w-full px-3 py-2 text-xs sm:text-sm font-medium border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white placeholder-stone-400"
                                                placeholder="PB1 / PPN / Pajak Restoran">
                                            @error('tax_name') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                                        </div>

                                        <div>
                                            <div class="flex items-center justify-between mb-1.5">
                                                <label class="block text-xs font-medium text-stone-700 dark:text-stone-300">Tarif Pajak (%)</label>
                                                <div class="flex items-center gap-1">
                                                    @foreach ([5, 10, 11] as $preset)
                                                        <button type="button" wire:click="setTaxRatePreset({{ $preset }})"
                                                            class="px-1.5 py-0.5 rounded text-[10px] font-semibold tabular-nums transition-colors cursor-pointer {{ (float)$tax_rate === (float)$preset
                                                                ? 'bg-[#102F15] text-white dark:bg-[#D8CBB7] dark:text-[#0D1A0F]'
                                                                : 'bg-stone-200/70 dark:bg-white/10 text-stone-600 dark:text-stone-300 hover:bg-stone-300/70 dark:hover:bg-white/15' }}">
                                                            {{ $preset }}%
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </div>
                                            <div class="relative">
                                                <input type="number" wire:model.live="tax_rate" min="0" max="100" step="0.5"
                                                    class="w-full pl-3 pr-9 py-2 text-xs sm:text-sm font-semibold tabular-nums border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white"
                                                    placeholder="10">
                                                <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs font-semibold text-stone-400 pointer-events-none">%</span>
                                            </div>
                                            @error('tax_rate') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                                        </div>
                                    </div>

                                    {{-- Biaya Take Away (Flat per Nota) --}}
                                    <div class="pt-3 border-t border-stone-200/70 dark:border-white/10">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                            <div>
                                                <label class="block text-xs font-medium text-stone-700 dark:text-stone-300">Biaya Take Away (Flat / Nota)</label>
                                                <p class="text-[11px] text-stone-400 mt-0.5">Otomatis ditambahkan saat kasir memilih Take Away. Isi 0 untuk menonaktifkan.</p>
                                            </div>
                                            <div class="relative w-full sm:w-44 shrink-0"
                                                 x-data="{
                                                     display: '{{ number_format((float) ($takeaway_fee ?: 0), 0, ',', '.') }}',
                                                     formatInput(val) {
                                                         const digits = String(val || '').replace(/[^0-9]/g, '');
                                                         const num = digits ? parseInt(digits, 10) : 0;
                                                         this.display = num > 0 ? num.toLocaleString('id-ID') : '0';
                                                         $wire.set('takeaway_fee', num, false);
                                                     }
                                                 }">
                                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-xs font-semibold text-stone-400 pointer-events-none">Rp</span>
                                                <input type="text" inputmode="numeric"
                                                    x-model="display"
                                                    @input="formatInput($event.target.value)"
                                                    placeholder="0"
                                                    class="w-full pl-9 pr-3 py-2 text-xs sm:text-sm font-semibold tabular-nums border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white">
                                            </div>
                                        </div>
                                        @error('takeaway_fee') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    {{-- Mode Perhitungan: Exclude vs Include --}}
                                    <div>
                                        <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-2">Mode Perhitungan Pajak</label>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <button type="button" wire:click="setTaxMode('exclude')"
                                                class="p-3 rounded-xl border text-left transition-colors cursor-pointer {{ $tax_mode === 'exclude'
                                                    ? 'border-[#102F15] dark:border-[#D8CBB7] bg-[#102F15]/[0.05] dark:bg-[#D8CBB7]/10'
                                                    : 'border-stone-200 dark:border-white/10 bg-white dark:bg-[#1B2220] hover:border-stone-300 dark:hover:border-white/20' }}">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-xs font-semibold text-stone-900 dark:text-white">Tambah di Checkout</span>
                                                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded {{ $tax_mode === 'exclude' ? 'bg-[#102F15] text-white dark:bg-[#D8CBB7] dark:text-[#0D1A0F]' : 'bg-stone-100 dark:bg-white/10 text-stone-500 dark:text-stone-400' }}">Exclude</span>
                                                </div>
                                                <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-1 leading-relaxed">
                                                    Harga menu tetap dasar, pajak ditambahkan saat bayar.
                                                </p>
                                            </button>

                                            <button type="button" wire:click="setTaxMode('include')"
                                                class="p-3 rounded-xl border text-left transition-colors cursor-pointer {{ $tax_mode === 'include'
                                                    ? 'border-[#102F15] dark:border-[#D8CBB7] bg-[#102F15]/[0.05] dark:bg-[#D8CBB7]/10'
                                                    : 'border-stone-200 dark:border-white/10 bg-white dark:bg-[#1B2220] hover:border-stone-300 dark:hover:border-white/20' }}">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-xs font-semibold text-stone-900 dark:text-white">Langsung ke Harga Produk</span>
                                                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded {{ $tax_mode === 'include' ? 'bg-[#102F15] text-white dark:bg-[#D8CBB7] dark:text-[#0D1A0F]' : 'bg-stone-100 dark:bg-white/10 text-stone-500 dark:text-stone-400' }}">Include</span>
                                                </div>
                                                <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-1 leading-relaxed">
                                                    Harga di POS &amp; Buku Menu otomatis naik (bulat ke atas Rp 500), harga dasar tetap aman.
                                                </p>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Toggle Tampilkan Pajak di Struk --}}
                                    <div class="pt-3 border-t border-stone-200/70 dark:border-white/10 flex items-center justify-between gap-3">
                                        <div>
                                            <span class="block text-xs font-semibold text-stone-900 dark:text-white">Tampilkan Pajak di Struk</span>
                                            <span class="text-[11px] text-stone-500 dark:text-stone-400">Cetak rincian {{ $previewTaxLabel }} ({{ $previewRateFmt }}%) di struk pelanggan. Jika dimatikan, pajak tetap tercatat di laporan.</span>
                                        </div>
                                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                            <input type="checkbox" wire:model.live="show_tax_receipt" class="sr-only peer">
                                            <div class="w-11 h-6 bg-stone-300 peer-focus:outline-none rounded-full peer dark:bg-white/20 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white dark:peer-checked:after:bg-[#0D1A0F] after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#102F15] dark:peer-checked:bg-[#D8CBB7]"></div>
                                        </label>
                                    </div>
                                </div>
                            </section>

                            @php $canUseLoyalty = current_tenant()?->hasFeature('loyalty') ?? false; @endphp
                            <section class="space-y-4 pt-6 border-t border-stone-100 dark:border-white/[0.06]">
                                <div class="flex items-center justify-between gap-4">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <h3 class="text-xs font-semibold text-stone-900 dark:text-white uppercase tracking-wider">Loyalty &amp; Poin Member</h3>
                                            @if(! $canUseLoyalty)
                                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">PRO</span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">
                                            {{ $canUseLoyalty ? 'Atur perolehan dan nilai tukar poin belanja pelanggan' : 'Upgrade ke paket Pro untuk mengaktifkan Member Card & Poin Loyalti.' }}
                                        </p>
                                    </div>
                                    @if($canUseLoyalty)
                                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                            <input type="checkbox" wire:model.live="point_enabled" class="sr-only peer">
                                            <div class="w-11 h-6 bg-stone-300 peer-focus:outline-none rounded-full peer dark:bg-white/20 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white dark:peer-checked:after:bg-[#0D1A0F] after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#102F15] dark:peer-checked:bg-[#D8CBB7]"></div>
                                        </label>
                                    @else
                                        <a href="{{ route('app.billing') }}"
                                           class="px-3 py-1.5 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:text-[#0D1A0F] text-white text-xs font-semibold transition shrink-0">
                                            Upgrade Pro
                                        </a>
                                    @endif
                                </div>

                                @if ($canUseLoyalty && $point_enabled && current_tenant())
                                    @php $memberLookupUrl = rtrim((string) config('app.url'), '/') . '/member/' . current_tenant()->slug; @endphp
                                    <div x-data="{ copied: false, url: @js($memberLookupUrl) }"
                                         class="p-3.5 rounded-xl bg-[#EBF2EC]/70 dark:bg-white/[0.04] border border-[#102F15]/15 dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                        <div class="min-w-0">
                                            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#102F15] dark:text-[#D8CBB7]">Link Cek Poin Pelanggan</div>
                                            <div class="text-xs font-mono text-stone-600 dark:text-stone-300 truncate mt-0.5" x-text="url"></div>
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button type="button"
                                                    @click="navigator.clipboard.writeText(url); copied = true; setTimeout(() => copied = false, 2000)"
                                                    class="px-3 py-1.5 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:text-[#0D1A0F] text-white text-xs font-semibold transition cursor-pointer">
                                                <span x-text="copied ? 'Tersalin!' : 'Salin Link'">Salin Link</span>
                                            </button>
                                            <a :href="url" target="_blank"
                                               class="px-3 py-1.5 rounded-lg border border-stone-200 dark:border-white/15 bg-white dark:bg-white/5 text-stone-700 dark:text-stone-200 text-xs font-semibold hover:bg-stone-50 dark:hover:bg-white/10 transition">
                                                Buka
                                            </a>
                                        </div>
                                    </div>
                                @endif

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 p-4 rounded-xl border border-stone-200/80 dark:border-white/10 bg-stone-50/60 dark:bg-white/[0.02] transition-opacity {{ ($canUseLoyalty && $point_enabled) ? '' : 'opacity-50 pointer-events-none select-none' }}">
                                    <div x-data="{
                                        raw: @entangle('point_spend_per_point').live,
                                        display: '',
                                        format(val) {
                                            let clean = String(val ?? '').replace(/\D/g, '');
                                            this.display = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                            this.raw = clean ? parseInt(clean, 10) : 0;
                                        },
                                        init() {
                                            this.display = this.raw ? new Intl.NumberFormat('id-ID').format(this.raw) : '';
                                            this.$watch('raw', (v) => {
                                                let clean = String(v ?? '').replace(/\D/g, '');
                                                let fmt = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                                if (this.display !== fmt) this.display = fmt;
                                            });
                                        }
                                    }">
                                        <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">Belanja per 1 Poin</label>
                                        <div class="relative">
                                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-xs font-semibold text-stone-400 pointer-events-none">Rp</span>
                                            <input type="text" inputmode="numeric" x-model="display" @input="format($event.target.value)"
                                                class="w-full pl-9 pr-3 py-2 text-xs sm:text-sm font-semibold tabular-nums border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white"
                                                placeholder="10.000">
                                        </div>
                                        <span class="text-[11px] text-stone-500 dark:text-stone-400 mt-1 block tabular-nums">Tiap Rp {{ number_format($point_spend_per_point ?: 10000, 0, ',', '.') }} = 1 poin</span>
                                    </div>

                                    <div x-data="{
                                        raw: @entangle('point_exchange_rate').live,
                                        display: '',
                                        format(val) {
                                            let clean = String(val ?? '').replace(/\D/g, '');
                                            this.display = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                            this.raw = clean ? parseInt(clean, 10) : 0;
                                        },
                                        init() {
                                            this.display = this.raw ? new Intl.NumberFormat('id-ID').format(this.raw) : '';
                                            this.$watch('raw', (v) => {
                                                let clean = String(v ?? '').replace(/\D/g, '');
                                                let fmt = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                                if (this.display !== fmt) this.display = fmt;
                                            });
                                        }
                                    }">
                                        <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">Nilai Tukar 1 Poin</label>
                                        <div class="relative">
                                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-xs font-semibold text-stone-400 pointer-events-none">Rp</span>
                                            <input type="text" inputmode="numeric" x-model="display" @input="format($event.target.value)"
                                                class="w-full pl-9 pr-3 py-2 text-xs sm:text-sm font-semibold tabular-nums border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white"
                                                placeholder="1.000">
                                        </div>
                                        <span class="text-[11px] text-stone-500 dark:text-stone-400 mt-1 block tabular-nums">1 poin = Rp {{ number_format($point_exchange_rate ?: 1000, 0, ',', '.') }}</span>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">Minimal Penukaran</label>
                                        <div class="relative">
                                            <input type="number" wire:model.live="point_min_redeem" min="1" step="1"
                                                class="w-full pl-3 pr-12 py-2 text-xs sm:text-sm font-semibold tabular-nums border border-stone-200 dark:border-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#102F15]/20 focus:border-[#102F15] dark:focus:border-[#D8CBB7] bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white"
                                                placeholder="5">
                                            <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs font-medium text-stone-400 pointer-events-none">poin</span>
                                        </div>
                                        <span class="text-[11px] text-stone-500 dark:text-stone-400 mt-1 block tabular-nums">Min. {{ $point_min_redeem ?: 5 }} poin</span>
                                    </div>
                                </div>
                            </section>

                            </div>{{-- END TAB 2 --}}
                            {{-- TAB 3: TELEGRAM OWNER (PER-TENANT ENCRYPTED) --}}
                            @php $canUseTelegram = current_tenant()?->hasFeature('telegram') ?? false; @endphp
                            <div x-show="activeTab === 'telegram'" x-cloak style="display: none;" class="space-y-6">
                                <section class="space-y-4">
                                    <div class="flex items-center justify-between gap-4">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h3 class="text-xs font-semibold text-stone-900 dark:text-white uppercase tracking-wider">Notifikasi Telegram Owner</h3>
                                                @if(! $canUseTelegram)
                                                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">PRO</span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">
                                                {{ $canUseTelegram ? 'Terima laporan omzet harian dan ringkasan tutup shift langsung di Telegram pribadi Anda.' : 'Upgrade ke paket Pro untuk menghubungkan Bot Telegram pribadi kafe Anda.' }}
                                            </p>
                                        </div>
                                        @if(! $canUseTelegram)
                                            <a href="{{ route('app.billing') }}"
                                               class="px-3 py-1.5 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:text-[#0D1A0F] text-white text-xs font-semibold transition shrink-0">
                                                Upgrade Pro
                                            </a>
                                        @endif
                                    </div>

                                    <div class="space-y-4 p-4 rounded-xl border border-stone-200/80 dark:border-white/10 bg-stone-50/60 dark:bg-white/[0.02] {{ $canUseTelegram ? '' : 'opacity-50 pointer-events-none select-none' }}">
                                        <div>
                                            <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">Telegram Bot Token (Terenkripsi)</label>
                                            <input type="password" wire:model.defer="telegram_bot_token"
                                                   placeholder="Contoh: 1234567890:AAH..."
                                                   class="w-full px-3.5 py-2 text-sm border border-stone-200 dark:border-white/10 rounded-lg bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white placeholder-stone-400 focus:outline-none focus:border-[#102F15] dark:focus:border-[#D8CBB7]">
                                            <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-1">Buat bot baru lewat <strong>@BotFather</strong> di Telegram lalu tempel token-nya di sini.</p>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">Owner Chat ID</label>
                                                <input type="text" wire:model.defer="telegram_owner_chat_id"
                                                       placeholder="Contoh: 512345678"
                                                       class="w-full px-3.5 py-2 text-sm border border-stone-200 dark:border-white/10 rounded-lg bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white placeholder-stone-400 focus:outline-none focus:border-[#102F15] dark:focus:border-[#D8CBB7]">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">Group / Outlet Chat ID (Opsional)</label>
                                                <input type="text" wire:model.defer="telegram_chat_id"
                                                       placeholder="Contoh: -1001234567890"
                                                       class="w-full px-3.5 py-2 text-sm border border-stone-200 dark:border-white/10 rounded-lg bg-white dark:bg-[#1B2220] text-stone-900 dark:text-white placeholder-stone-400 focus:outline-none focus:border-[#102F15] dark:focus:border-[#D8CBB7]">
                                            </div>
                                        </div>

                                        @if($canUseTelegram)
                                            <div class="pt-2 flex items-center justify-between gap-3 border-t border-stone-200/70 dark:border-white/10">
                                                <span class="text-[11px] text-stone-500 dark:text-stone-400">Simpan pengaturan dulu sebelum klik Tes Kirim.</span>
                                                <button type="button" wire:click="testTelegram"
                                                        class="px-3.5 py-1.5 rounded-lg border border-stone-300 dark:border-white/15 bg-white dark:bg-[#1B2220] hover:bg-stone-100 dark:hover:bg-white/10 text-stone-800 dark:text-stone-200 text-xs font-semibold transition cursor-pointer">
                                                    Kirim Tes Pesan
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </section>
                            </div>{{-- END TAB 3 --}}

                            {{-- Submit CTA --}}
                            <div class="mt-6 pt-5 border-t border-stone-100 dark:border-white/[0.06] flex justify-end">
                                <button type="submit"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:hover:bg-white text-white dark:text-[#0D1A0F] font-semibold text-xs sm:text-sm transition-colors cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Simpan Pengaturan</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- KOLOM KANAN: LIVE PREVIEW STRUK --}}
                <div class="xl:col-span-5 2xl:col-span-4">
                    <div class="xl:sticky xl:top-20 bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 overflow-hidden transition-colors">
                        <div class="px-5 py-3.5 border-b border-stone-200/80 dark:border-white/10 flex items-center justify-between">
                            <h3 class="text-xs font-semibold text-stone-900 dark:text-white uppercase tracking-wider">Pratinjau Struk</h3>
                            <span class="text-[11px] bg-stone-100 dark:bg-white/[0.07] text-stone-600 dark:text-stone-300 font-medium px-2 py-0.5 rounded-md">
                                Thermal 58mm
                            </span>
                        </div>

                        <div class="p-5 sm:p-6 bg-[#F2F2EF] dark:bg-[#0D1110] flex justify-center">
                            <div class="receipt-paper w-full max-w-[252px] bg-white shadow-sm rounded-sm px-3.5 py-4 text-stone-950 font-mono select-none border border-stone-200"
                                 style="font-family: 'Consolas', 'Courier Prime', 'Lucida Console', monospace !important;">

                                <style>
                                    .receipt-paper * {
                                        font-family: 'Consolas', 'Courier Prime', 'Lucida Console', monospace !important;
                                        color: #000 !important;
                                        line-height: 1.38;
                                    }
                                    .receipt-paper .divider {
                                        border-bottom: 1px dashed #000;
                                        margin: 7px 0;
                                        width: 100%;
                                    }
                                </style>

                                {{-- 1. HEADER CAFE & LOGO --}}
                                <div class="text-center mb-1.5">
                                    @if ($new_logo || $shop_logo)
                                        <div class="flex justify-center mb-1.5" x-show="$wire.show_logo_receipt">
                                            @if ($new_logo)
                                                <img src="{{ $new_logo->temporaryUrl() }}" alt="Logo Cafe" class="max-h-10 max-w-[130px] object-contain filter grayscale contrast-150">
                                            @elseif ($shop_logo)
                                                <img src="{{ asset('storage/' . $shop_logo) }}" alt="Logo Cafe" class="max-h-10 max-w-[130px] object-contain filter grayscale contrast-150">
                                            @endif
                                        </div>
                                    @endif

                                    <div class="text-[12.5px] font-normal uppercase tracking-wide" x-text="($wire.shop_name || '').trim() || 'POS CAFE'">
                                        {{ $shop_name ?: 'POS CAFE' }}
                                    </div>
                                    <div class="text-[9.5px] leading-tight mt-0.5"
                                         x-show="($wire.address || '').trim() !== ''"
                                         x-text="$wire.address">{{ $address }}</div>
                                    <div class="text-[9.5px] leading-tight mt-0.5"
                                         x-show="($wire.phone || '').trim() !== ''"
                                         x-text="'Telp: ' + $wire.phone">@if(!empty($phone))Telp: {{ $phone }}@endif</div>
                                </div>

                                <div class="divider"></div>

                                {{-- 1B. NOMOR ANTREAN / ORDER CALLOUT --}}
                                <div class="text-center py-0.5">
                                    <div class="text-[8.5px] tracking-[1.2px] uppercase">NO. ORDER</div>
                                    <div class="text-[20px] font-bold tracking-wider leading-tight">#016</div>
                                </div>

                                <div class="divider"></div>

                                {{-- 2. METADATA --}}
                                <div class="text-[10.5px] space-y-0.5 my-1">
                                    <div class="flex justify-between">
                                        <span>No. Nota</span>
                                        <span class="font-bold">{{ current_tenant()?->invoicePrefix() ?? 'TK' }}-{{ date('ymd') }}-016</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>Waktu</span>
                                        <span>{{ date('d/m/Y H:i') }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>Kasir</span>
                                        <span>{{ auth()->user()->name ?? 'Staff' }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>Pesanan</span>
                                        <span class="font-bold uppercase">DINE IN (MEJA 04)</span>
                                    </div>
                                </div>

                                <div class="divider"></div>

                                {{-- 3. ITEMS --}}
                                @php
                                    $previewCfg = [
                                        'enabled' => (bool) $tax_enabled,
                                        'name' => $previewTaxLabel,
                                        'rate' => $previewRate,
                                        'mode' => $tax_mode,
                                    ];
                                    $previewItem1 = \App\Services\TaxService::applyDisplayPrice(24000, $previewCfg);
                                    $previewAddon1 = 7000;
                                    $previewLine1 = $previewItem1 + $previewAddon1;
                                    $previewItem2 = \App\Services\TaxService::applyDisplayPrice(25000, $previewCfg);
                                    $previewSubtotal = $previewLine1 + $previewItem2;
                                    $receiptPreviewCalc = \App\Services\TaxService::calculate($previewSubtotal, 0, 0, $previewCfg);
                                    $previewTotal = $receiptPreviewCalc['total'];
                                    $previewPaid = $previewTotal <= 60000 ? 60000 : (ceil($previewTotal / 10000) * 10000);
                                    $previewChange = max(0, $previewPaid - $previewTotal);
                                @endphp
                                <div class="space-y-1.5 text-[10.5px] my-1">
                                    <div>
                                        <div class="text-[10.5px]">Es Kopi Susu</div>
                                        <div class="text-[9.5px] pl-1.5">+ Oat Milk ({{ number_format($previewAddon1, 0, ',', '.') }})</div>
                                        <div class="flex justify-between text-[10px]">
                                            <span>1 x {{ number_format($previewLine1, 0, ',', '.') }}</span>
                                            <span class="font-bold">{{ number_format($previewLine1, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="text-[9px] italic pl-1.5">* Less Sugar | Normal Ice</div>
                                    </div>
                                    <div>
                                        <div class="text-[10.5px]">Butter Croissant</div>
                                        <div class="flex justify-between text-[10px]">
                                            <span>1 x {{ number_format($previewItem2, 0, ',', '.') }}</span>
                                            <span class="font-bold">{{ number_format($previewItem2, 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="divider"></div>

                                {{-- 4. TOTAL --}}
                                <div class="text-[10.5px] space-y-0.5 my-1">
                                    <div class="flex justify-between">
                                        <span>Subtotal</span>
                                        <span>{{ number_format($previewSubtotal, 0, ',', '.') }}</span>
                                    </div>
                                    @if ($tax_enabled && $show_tax_receipt && $receiptPreviewCalc['tax_amount'] > 0)
                                        <div class="flex justify-between">
                                            <span>{{ $tax_mode === 'include' ? 'Termasuk ' : '' }}<span x-text="($wire.tax_name || '').trim() || 'PB1'">{{ $previewTaxLabel }}</span> ({{ $previewRateFmt }}%)</span>
                                            <span>{{ $tax_mode === 'exclude' ? '+' : '' }}{{ number_format($receiptPreviewCalc['tax_amount'], 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex justify-between text-[13px] font-bold py-1.5 my-1 border-y border-dashed border-black">
                                    <span>TOTAL</span>
                                    <span>Rp {{ number_format($previewTotal, 0, ',', '.') }}</span>
                                </div>

                                <div class="text-[10.5px] space-y-0.5 my-1">
                                    <div class="flex justify-between">
                                        <span>Bayar (TUNAI)</span>
                                        <span>{{ number_format($previewPaid, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex justify-between font-bold">
                                        <span>Kembali</span>
                                        <span>{{ number_format($previewChange, 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                {{-- 4b. QR CODE PREVIEW --}}
                                @if ($receipt_qr_mode !== \App\Models\Setting::QR_MODE_NONE)
                                    <div class="divider"></div>
                                    <div class="text-center my-1.5 space-y-1">
                                        @if ($receipt_qr_mode === \App\Models\Setting::QR_MODE_FEEDBACK)
                                            <div class="text-[9.5px] font-bold">BANTU KAMI JADI LEBIH BAIK!</div>
                                            <div class="text-[8.5px]">Scan QR untuk kasih masukan (30 dtk)</div>
                                        @else
                                            <div class="text-[9.5px] font-bold">KLAIM POIN BELANJAAN INI!</div>
                                            <div class="text-[8.5px]">Scan QR dalam 24 jam kumpulkan poin</div>
                                        @endif
                                        <div class="flex justify-center pt-0.5">
                                            <div class="w-16 h-16 border border-black p-1 bg-white flex items-center justify-center">
                                                <svg viewBox="0 0 24 24" class="w-full h-full" fill="currentColor">
                                                    <path d="M3 3h7v7H3V3zm2 2v3h3V5H5zm9-2h7v7h-7V3zm2 2v3h3V5h-3zM3 14h7v7H3v-7zm2 2v3h3v-3H5zm11-2h2v2h-2v-2zm-2 2h2v2h-2v-2zm4 0h3v2h-3v-2zm-4 3h2v2h-2v-2zm3 0h2v2h-2v-2zm2-1h2v3h-2v-3z"/>
                                                </svg>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- 5. WIFI --}}
                                <div x-show="($wire.wifi_name || '').trim() !== '' || ($wire.wifi_password || '').trim() !== ''">
                                    <div class="divider"></div>
                                    <div class="text-center text-[9.5px] my-1">
                                        <span>WiFi: <strong x-text="($wire.wifi_name || '').trim() || '-'">{{ $wifi_name ?: '-' }}</strong></span>
                                        <span x-show="($wire.wifi_password || '').trim() !== ''"> | Pass: <strong x-text="$wire.wifi_password">{{ $wifi_password }}</strong></span>
                                    </div>
                                </div>

                                <div class="divider"></div>

                                {{-- 6. FOOTER --}}
                                <div class="text-center text-[9.5px] mt-1.5 space-y-1">
                                    <div x-text="($wire.receipt_footer || '').trim() || 'Terima kasih atas kunjungannya!'">{{ $receipt_footer ?: 'Terima kasih atas kunjungannya!' }}</div>
                                    <div class="text-[9px] tracking-tight">-- Have a Good Coffee Day --</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>
</div>

@push('scripts')
<script>
    async function confirmRemoveLogo() {
        const ok = await window.cemaraConfirm({
            title: 'Hapus Logo Struk?',
            message: 'File logo akan dihapus dan struk akan dicetak dalam format teks tanpa logo.',
            confirmText: 'Ya, Hapus Logo',
            cancelText: 'Batal',
            variant: 'danger'
        });
        if (ok) @this.call('removeLogo');
    }
</script>
@endpush
