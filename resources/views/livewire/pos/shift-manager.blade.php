<div class="space-y-6">
    @if (session('status'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    @if (! $activeShift)
        <div class="bg-white rounded-2xl border border-stone-200 p-6 max-w-md">
            <h2 class="text-lg font-bold text-stone-900">Buka Shift Kasir</h2>
            <form wire:submit="openShift" class="mt-4 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Kas Awal (Rp)</label>
                    <input type="number" wire:model="opening_cash" min="0" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 text-white text-sm font-semibold">Buka Shift</button>
            </form>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-stone-200 p-6 space-y-4">
                <h2 class="text-lg font-bold text-stone-900">Shift Aktif (#{{ $activeShift->id }})</h2>
                <div class="text-sm text-stone-600 space-y-1">
                    <div>Dibuka: {{ $activeShift->opened_at->format('d M Y H:i') }}</div>
                    <div>Kas Awal: Rp {{ number_format((float) $activeShift->opening_cash, 0, ',', '.') }}</div>
                    <div>Kas Masuk: Rp {{ number_format((float) $activeShift->cash_in_total, 0, ',', '.') }}</div>
                    <div>Kas Keluar: Rp {{ number_format((float) $activeShift->cash_out_total, 0, ',', '.') }}</div>
                </div>

                <form wire:submit="closeShift" class="pt-4 border-t border-stone-200 space-y-3">
                    <label class="block text-sm font-medium text-stone-700">Kas Aktual di Laci (Rp)</label>
                    <input type="number" wire:model="actual_cash" min="0" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-semibold">Tutup Shift</button>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-stone-200 p-6 space-y-4">
                <h2 class="text-lg font-bold text-stone-900">Catat Kas Masuk / Keluar</h2>
                <form wire:submit="addMovement" class="space-y-3">
                    <select wire:model="movement_type" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                        <option value="out">Kas Keluar (Pengeluaran)</option>
                        <option value="in">Kas Masuk</option>
                    </select>
                    <input type="number" wire:model="movement_amount" min="1" required placeholder="Nominal (Rp)" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    <input type="text" wire:model="movement_description" required placeholder="Keterangan" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-stone-900 text-white text-sm font-semibold">Simpan Mutasi</button>
                </form>
            </div>
        </div>
    @endif
</div>
