<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Pelanggan & Loyalti')]
class CustomerManager extends Component
{
    public string $name = '';

    public string $phone = '';

    public ?string $email = null;

    public function createCustomer(): void
    {
        $tenantId = current_tenant_id();

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', Rule::unique('customers', 'phone')->where('tenant_id', $tenantId)],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        Customer::query()->create([
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email ?: null,
        ]);

        $this->reset(['name', 'phone', 'email']);
        session()->flash('status', 'Pelanggan berhasil ditambahkan.');
    }

    public function render(): View
    {
        $customers = Customer::query()->latest()->get();

        return view('livewire.customers.customer-manager', compact('customers'));
    }
}
