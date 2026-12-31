<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemeliharaan Sistem - Tak Kasirin</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'IBM Plex Sans', sans-serif; }
        .font-display { font-family: 'Bricolage Grotesque', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-[#F7F7F5] text-[#141A18] flex flex-col justify-between antialiased">
    @php
        $supportWa = '6287869012392';
        try {
            $supportWa = \App\Models\PlatformSetting::supportWhatsapp();
        } catch (\Throwable $e) {
            // Fallback when database is unavailable during maintenance
        }
    @endphp

    {{-- Top Brand Bar --}}
    <header class="w-full max-w-2xl mx-auto px-6 pt-8">
        <div class="inline-flex items-center gap-2.5 font-bold text-sm text-[#141A18]">
            <img src="{{ asset('images/logo-icon.png') }}" alt="Tak Kasirin" class="w-7 h-7 rounded-lg object-cover">
            <span>Tak Kasirin</span>
        </div>
    </header>

    {{-- Editorial Content --}}
    <main class="w-full max-w-2xl mx-auto px-6 py-16">
        <div class="space-y-6">
            <div class="text-[11px] font-mono font-semibold uppercase tracking-[0.16em] text-[#102F15]">
                503 / Pemeliharaan Terjadwal
            </div>

            <h1 class="font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-[#141A18] leading-[1.15]">
                Kami sedang merapikan sistem sebentar.
            </h1>

            <p class="text-sm sm:text-[15px] text-stone-600 leading-relaxed max-w-lg">
                Web Back Office sedang dalam pembaruan rutin agar performa tetap stabil.
                <strong class="text-[#141A18] font-semibold">Aplikasi Kasir Android di outlet tetap berjalan normal secara offline</strong> - transaksi akan otomatis tersinkronisasi begitu pemeliharaan selesai.
            </p>

            <div class="pt-4 border-t border-stone-200/80 flex flex-wrap items-center gap-3">
                <button type="button" onclick="window.location.reload()"
                        class="px-5 py-2.5 rounded-xl bg-[#102F15] hover:bg-[#194320] text-white text-xs sm:text-sm font-semibold transition cursor-pointer">
                    Muat Ulang
                </button>
                <a href="https://wa.me/{{ $supportWa }}?text={{ urlencode('Halo Tim Tak Kasirin, saya ingin menanyakan status pemeliharaan sistem.') }}"
                   target="_blank" rel="noopener"
                   class="px-5 py-2.5 rounded-xl border border-stone-300 bg-white hover:border-[#102F15] text-[#141A18] text-xs sm:text-sm font-semibold transition">
                    Hubungi Support WhatsApp
                </a>
            </div>
        </div>
    </main>

    <footer class="w-full max-w-2xl mx-auto px-6 pb-8 text-[11px] text-stone-400">
        &copy; {{ date('Y') }} Tak Kasirin
    </footer>
</body>
</html>
