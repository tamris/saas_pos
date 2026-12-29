<div class="space-y-6">
    @if (session('status'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="bg-white rounded-2xl border border-stone-200 p-6 max-w-lg">
        <h2 class="text-lg font-bold text-stone-900">Tambah Pelanggan Member</h2>
        <form wire:submit="createCustomer" class="mt-4 space-y-3">
            <input type="text" wire:model="name" required placeholder="Nama pelanggan" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            <input type="text" wire:model="phone" required placeholder="No. HP / WhatsApp" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            <input type="email" wire:model="email" placeholder="Email (opsional)" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 text-white text-sm font-semibold">Simpan Pelanggan</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200 text-sm">
            <thead class="bg-stone-50 text-left text-xs font-semibold text-stone-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Telepon</th>
                    <th class="px-4 py-3">Poin Loyalti</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($customers as $customer)
                    <tr>
                        <td class="px-4 py-3 font-medium text-stone-900">{{ $customer->name }}</td>
                        <td class="px-4 py-3 text-stone-600">{{ $customer->phone }}</td>
                        <td class="px-4 py-3 font-semibold text-amber-700">{{ $customer->points_balance }} poin</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
