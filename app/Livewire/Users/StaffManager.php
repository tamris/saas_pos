<?php

namespace App\Livewire\Users;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Staf & Pengguna')]
class StaffManager extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = 'cashier';

    public ?string $pin = null;

    public function createStaff(): void
    {
        $tenant = current_tenant();
        $maxUsers = $tenant?->plan?->max_users ?? 3;
        $currentCount = User::query()->where('tenant_id', $tenant->id)->count();

        if ($currentCount >= $maxUsers) {
            session()->flash('error', "Batas maksimal {$maxUsers} pengguna untuk paket {$tenant->plan?->name} sudah tercapai. Upgrade paket untuk menambah staf.");

            return;
        }

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:manager,cashier,kitchen'],
            'pin' => ['nullable', 'string', 'max:10'],
        ]);

        User::query()->create([
            'tenant_id' => $tenant->id,
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'role' => $this->role,
            'pin' => $this->pin ?: null,
            'is_active' => true,
        ]);

        $this->reset(['name', 'email', 'password', 'pin']);
        session()->flash('status', 'Staf baru berhasil ditambahkan.');
    }

    public function toggleActive(int $userId): void
    {
        $staff = User::query()
            ->where('tenant_id', current_tenant_id())
            ->where('id', '!=', auth()->id())
            ->findOrFail($userId);

        $staff->update(['is_active' => ! $staff->is_active]);
        session()->flash('status', "Status akun {$staff->name} diperbarui.");
    }

    public function render(): View
    {
        $tenant = current_tenant();
        $users = User::query()
            ->where('tenant_id', $tenant->id)
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $maxUsers = $tenant?->plan?->max_users ?? 3;

        return view('livewire.users.staff-manager', compact('users', 'maxUsers'));
    }
}
