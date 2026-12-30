@php $autoOpen = (bool) ($autoOpen ?? false); @endphp
<div x-data="{ open: {{ $autoOpen ? 'true' : 'false' }} }" class="space-y-2">
    <div class="flex items-center justify-end">
        <button type="button" @click="open = !open"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white dark:bg-[#141A18] border border-stone-200/80 dark:border-white/10 text-xs font-medium text-stone-600 dark:text-stone-300 hover:border-[#102F15] dark:hover:border-[#D8CBB7] transition cursor-pointer">
            <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z" /></svg>
            <span x-text="open ? 'Tutup Panduan HPP' : 'Cara Kerja Bahan Baku & HPP'">Cara Kerja Bahan Baku &amp; HPP</span>
        </button>
    </div>

    <div x-show="open" x-cloak class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 p-4 sm:p-5">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <div class="flex items-start gap-3">
                <span class="w-6 h-6 rounded-full bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] text-[11px] font-bold flex items-center justify-center shrink-0">1</span>
                <div>
                    <div class="font-semibold text-stone-900 dark:text-white">Input Bahan Baku &amp; Harga Beli</div>
                    <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-0.5 leading-relaxed">Masukkan semua bahan (biji kopi, susu, sirup, cup) beserta satuan pakai (gram/ml/pcs) dan harga belinya.</p>
                </div>
            </div>
            <div class="flex items-start gap-3">
                <span class="w-6 h-6 rounded-full bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] text-[11px] font-bold flex items-center justify-center shrink-0">2</span>
                <div>
                    <div class="font-semibold text-stone-900 dark:text-white">Pasang Resep di Menu Produk</div>
                    <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-0.5 leading-relaxed">Buka <a href="{{ route('products.index') }}" class="font-semibold text-[#102F15] dark:text-[#D8CBB7] hover:underline">Menu Produk</a>, lalu tentukan takaran bahan per porsi untuk setiap menu.</p>
                </div>
            </div>
            <div class="flex items-start gap-3">
                <span class="w-6 h-6 rounded-full bg-[#102F15] dark:bg-[#D8CBB7] text-white dark:text-[#0D1A0F] text-[11px] font-bold flex items-center justify-center shrink-0">3</span>
                <div>
                    <div class="font-semibold text-stone-900 dark:text-white">HPP &amp; Stok Otomatis Berjalan</div>
                    <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-0.5 leading-relaxed">Modal resep &amp; margin langsung terhitung di <a href="{{ route('hpp.index') }}" class="font-semibold text-[#102F15] dark:text-[#D8CBB7] hover:underline">HPP &amp; Margin</a>, dan stok otomatis terpotong setiap transaksi.</p>
                </div>
            </div>
        </div>
    </div>
</div>
