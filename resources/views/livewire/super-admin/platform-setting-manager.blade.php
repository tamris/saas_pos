<div class="max-w-3xl space-y-6">
    <div>
        <h1 class="text-xl font-bold text-stone-900 dark:text-white tracking-tight">Pengaturan Platform</h1>
        <p class="text-xs sm:text-sm text-stone-500 dark:text-stone-400 mt-1">
            Atur kontak WhatsApp Admin untuk konfirmasi pembayaran langganan tenant secara dinamis.
        </p>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-900/20 px-4 py-3 text-xs sm:text-sm font-medium text-emerald-800 dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="save" class="rounded-2xl bg-white dark:bg-[#141A18] border border-stone-200/80 dark:border-white/10 shadow-sm overflow-hidden">
        <div class="p-5 sm:p-6 space-y-5">
            <div>
                <label for="support_whatsapp" class="block text-xs font-semibold text-stone-700 dark:text-stone-200 mb-1.5">
                    Nomor WhatsApp Admin (Konfirmasi Billing)
                </label>
                <input
                    id="support_whatsapp"
                    type="text"
                    wire:model.live="support_whatsapp"
                    placeholder="Contoh: 081234567890 atau 6281234567890"
                    class="w-full rounded-xl border border-stone-300 dark:border-white/15 bg-white dark:bg-[#0F1412] px-3.5 py-2.5 text-sm text-stone-900 dark:text-white focus:border-[#102F15] dark:focus:border-[#D8CBB7] focus:outline-none"
                >
                @error('support_whatsapp')
                    <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-[11px] text-stone-500 dark:text-stone-400">
                    Boleh ketik mulai dari <code class="font-mono">08...</code> atau <code class="font-mono">628...</code>, sistem otomatis menormalisasi ke format internasional <code class="font-mono">628...</code>.
                </p>

                @if ($normalizedPreview !== '')
                    <div class="mt-2.5 inline-flex items-center gap-2 rounded-lg bg-stone-100 dark:bg-white/5 border border-stone-200/80 dark:border-white/10 px-3 py-1.5 text-[11px] text-stone-600 dark:text-stone-300">
                        <span class="font-semibold">Link tujuan:</span>
                        <a href="https://wa.me/{{ $normalizedPreview }}" target="_blank" class="font-mono text-[#102F15] dark:text-[#D8CBB7] hover:underline">
                            https://wa.me/{{ $normalizedPreview }}
                        </a>
                    </div>
                @endif
            </div>

            <div>
                <label for="support_name" class="block text-xs font-semibold text-stone-700 dark:text-stone-200 mb-1.5">
                    Nama Admin / Support
                </label>
                <input
                    id="support_name"
                    type="text"
                    wire:model="support_name"
                    placeholder="Admin TakKasirin"
                    class="w-full rounded-xl border border-stone-300 dark:border-white/15 bg-white dark:bg-[#0F1412] px-3.5 py-2.5 text-sm text-stone-900 dark:text-white focus:border-[#102F15] dark:focus:border-[#D8CBB7] focus:outline-none"
                >
                @error('support_name')
                    <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="px-5 sm:px-6 py-3.5 bg-stone-50 dark:bg-white/[0.03] border-t border-stone-200/80 dark:border-white/10 flex items-center justify-end">
            <button
                type="submit"
                wire:loading.attr="disabled"
                class="px-5 py-2.5 rounded-xl bg-[#102F15] hover:bg-[#194420] dark:bg-[#D8CBB7] dark:hover:bg-white text-white dark:text-[#0D1A0F] text-xs sm:text-sm font-semibold transition cursor-pointer disabled:opacity-60"
            >
                <span wire:loading.remove wire:target="save">Simpan Pengaturan</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
