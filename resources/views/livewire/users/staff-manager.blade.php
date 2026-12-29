<div class="space-y-6 max-w-[1680px] mx-auto">
    <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 p-6 max-w-2xl">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-stone-900 dark:text-white">Tambah Staf Kafe</h2>
            <span class="text-xs text-stone-500 dark:text-stone-400">Kuota: {{ $users->count() }} / {{ $maxUsers }} user</span>
        </div>

        <form wire:submit="createStaff" class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <input type="text" wire:model="name" required placeholder="Nama lengkap" class="rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50/70 dark:bg-[#1B2220] px-3 py-2 text-sm">
            <input type="email" wire:model="email" required placeholder="Email login" class="rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50/70 dark:bg-[#1B2220] px-3 py-2 text-sm">
            <input type="password" wire:model="password" required minlength="8" placeholder="Password (min 8 karakter)" class="rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50/70 dark:bg-[#1B2220] px-3 py-2 text-sm">
            <select wire:model="role" class="rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50/70 dark:bg-[#1B2220] px-3 py-2 text-sm">
                <option value="cashier">Kasir</option>
                <option value="manager">Manager</option>
                <option value="kitchen">Kitchen / Bar</option>
            </select>
            <input type="text" wire:model="pin" placeholder="PIN Kasir (opsional)" class="rounded-lg border border-stone-200 dark:border-white/10 bg-stone-50/70 dark:bg-[#1B2220] px-3 py-2 text-sm">
            <button type="submit" class="rounded-lg bg-[#102F15] hover:bg-[#194320] dark:bg-[#D8CBB7] dark:text-[#0D1A0F] text-white text-sm font-semibold py-2 px-4 transition">
                Simpan Staf
            </button>
        </form>
    </div>

    <div class="bg-white dark:bg-[#141A18] rounded-xl border border-stone-200/80 dark:border-white/10 overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200/80 dark:divide-white/10 text-sm">
            <thead class="bg-stone-50 dark:bg-white/[0.02] text-left text-[11px] font-semibold text-stone-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 dark:divide-white/[0.06]">
                @foreach ($users as $staff)
                    <tr>
                        <td class="px-4 py-3 font-medium text-stone-900 dark:text-white">{{ $staff->name }}</td>
                        <td class="px-4 py-3 text-xs text-stone-600 dark:text-stone-300">{{ $staff->email }}</td>
                        <td class="px-4 py-3 text-xs capitalize">{{ $staff->role }}</td>
                        <td class="px-4 py-3 text-xs">
                            <span class="px-2 py-0.5 rounded-md font-semibold {{ $staff->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                                {{ $staff->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if ($staff->id !== auth()->id())
                                <button wire:click="toggleActive({{ $staff->id }})" class="text-xs font-medium text-stone-600 dark:text-stone-300 hover:underline">
                                    {{ $staff->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            @else
                                <span class="text-xs text-stone-400">Anda</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
