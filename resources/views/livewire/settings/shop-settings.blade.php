<div class="max-w-2xl space-y-6">
    @if (session('status'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <form wire:submit="save" class="bg-white rounded-2xl border border-stone-200 p-6 space-y-4">
        <h2 class="text-lg font-bold text-stone-900">Identitas Kafe &amp; Integrasi Per-Tenant</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1">Nama Kafe</label>
                <input type="text" wire:model="shop_name" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1">No. Telepon</label>
                <input type="text" wire:model="shop_phone" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1">Pajak (%)</label>
                <input type="number" step="0.01" wire:model="tax_rate" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1">Biaya Takeaway (Rp)</label>
                <input type="number" wire:model="takeaway_fee" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1">Overhead HPP (%)</label>
                <input type="number" step="0.01" wire:model="hpp_overhead_percent" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div class="flex gap-6 text-sm">
            <label class="inline-flex items-center gap-2"><input type="checkbox" wire:model="tax_enabled"> Aktifkan Pajak</label>
            <label class="inline-flex items-center gap-2"><input type="checkbox" wire:model="is_online_order_active"> Aktifkan Self-Order</label>
        </div>
        <div class="border-t border-stone-200 pt-4 space-y-3">
            <h3 class="font-semibold text-sm text-stone-800">Credential Midtrans &amp; Telegram (Terenkripsi)</h3>
            <input type="password" wire:model="midtrans_server_key" placeholder="Midtrans Server Key" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            <input type="text" wire:model="midtrans_client_key" placeholder="Midtrans Client Key" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            <input type="password" wire:model="telegram_bot_token" placeholder="Telegram Bot Token" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            <input type="text" wire:model="telegram_owner_chat_id" placeholder="Telegram Owner Chat ID" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
        </div>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700">Simpan Pengaturan</button>
    </form>
</div>
