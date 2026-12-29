<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-stone-900">Kelola Tenant (Coffee Shop)</h1>
            <p class="text-sm text-stone-600">Pantau status langganan, perpanjang masa aktif, atau onboarding kafe baru.</p>
        </div>
        <button wire:click="openCreateModal"
                class="px-4 py-2.5 rounded-xl bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700 transition">
            + Tambah Kafe Baru
        </button>
    </div>

    @if (session('status'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <!-- Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-5 rounded-2xl bg-white border border-stone-200">
            <div class="text-xs font-medium text-stone-500 uppercase">Total Kafe</div>
            <div class="mt-1 text-2xl font-bold text-stone-900">{{ $stats['total'] }}</div>
        </div>
        <div class="p-5 rounded-2xl bg-white border border-stone-200">
            <div class="text-xs font-medium text-stone-500 uppercase">Aktif / Trial</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $stats['active'] }}</div>
        </div>
        <div class="p-5 rounded-2xl bg-white border border-stone-200">
            <div class="text-xs font-medium text-stone-500 uppercase">Suspended</div>
            <div class="mt-1 text-2xl font-bold text-red-600">{{ $stats['suspended'] }}</div>
        </div>
    </div>

    <!-- Filters -->
    <div class="flex flex-col sm:flex-row gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama kafe, slug, atau email owner..."
               class="flex-1 rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
        <select wire:model.live="statusFilter"
                class="rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
            <option value="">Semua Status</option>
            <option value="trial">Trial</option>
            <option value="active">Active</option>
            <option value="suspended">Suspended</option>
            <option value="expired">Expired</option>
        </select>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200 text-sm">
            <thead class="bg-stone-50 text-left text-xs font-semibold text-stone-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Kafe</th>
                    <th class="px-4 py-3">Owner</th>
                    <th class="px-4 py-3">Paket</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Berlaku Hingga</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($tenants as $tenant)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-stone-900">{{ $tenant->name }}</div>
                            <div class="text-xs text-stone-500">/order/{{ $tenant->slug }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-stone-900">{{ $tenant->owner_name }}</div>
                            <div class="text-xs text-stone-500">{{ $tenant->owner_email }}</div>
                        </td>
                        <td class="px-4 py-3 text-stone-700">{{ $tenant->plan?->name ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold
                                {{ match($tenant->status) {
                                    'active' => 'bg-emerald-100 text-emerald-800',
                                    'trial' => 'bg-amber-100 text-amber-800',
                                    'suspended' => 'bg-red-100 text-red-800',
                                    default => 'bg-stone-200 text-stone-700',
                                } }}">
                                {{ strtoupper($tenant->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-stone-600">
                            @if ($tenant->status === 'trial' && $tenant->trial_ends_at)
                                {{ $tenant->trial_ends_at->format('d M Y') }} (Trial)
                            @elseif ($tenant->expires_at)
                                {{ $tenant->expires_at->format('d M Y') }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <button wire:click="extendSubscription({{ $tenant->id }}, 30)"
                                    class="px-2.5 py-1 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-medium">
                                +30 Hari
                            </button>
                            <button wire:click="toggleStatus({{ $tenant->id }})"
                                    class="px-2.5 py-1 rounded-lg text-xs font-medium {{ $tenant->status === 'suspended' ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-red-100 text-red-700 hover:bg-red-200' }}">
                                {{ $tenant->status === 'suspended' ? 'Aktifkan' : 'Suspend' }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-stone-500">Belum ada tenant terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $tenants->links() }}
    </div>

    <!-- Modal Tambah Tenant -->
    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-lg bg-white rounded-2xl p-6 shadow-xl">
                <h2 class="text-lg font-bold text-stone-900">Onboarding Kafe Baru</h2>
                <form wire:submit="createTenant" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1">Nama Kafe</label>
                        <input type="text" wire:model="shop_name" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                        @error('shop_name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Nama Owner</label>
                            <input type="text" wire:model="owner_name" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                            @error('owner_name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">No. HP / WA</label>
                            <input type="text" wire:model="owner_phone" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Email Owner</label>
                            <input type="email" wire:model="owner_email" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                            @error('owner_email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Password Awal</label>
                            <input type="password" wire:model="password" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                            @error('password') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Paket</label>
                            <select wire:model="plan_id" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Status Awal</label>
                            <select wire:model="status" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                                <option value="trial">Trial (14 Hari)</option>
                                <option value="active">Active (30 Hari)</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" wire:click="$set('showCreateModal', false)"
                                class="px-4 py-2 rounded-lg border border-stone-300 text-sm text-stone-700 hover:bg-stone-50">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-2 rounded-lg bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700">
                            Simpan Tenant
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
