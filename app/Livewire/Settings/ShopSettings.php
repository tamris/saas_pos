<?php

namespace App\Livewire\Settings;

use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Pengaturan Kafe & Integrasi')]
class ShopSettings extends Component
{
    public string $shop_name = '';

    public ?string $shop_phone = null;

    public ?string $shop_address = null;

    public bool $tax_enabled = false;

    public float $tax_rate = 0;

    public float $takeaway_fee = 0;

    public float $hpp_overhead_percent = 0;

    public bool $is_online_order_active = false;

    public ?string $midtrans_server_key = null;

    public ?string $midtrans_client_key = null;

    public ?string $telegram_bot_token = null;

    public ?string $telegram_owner_chat_id = null;

    public function mount(): void
    {
        $setting = Setting::query()->first();

        if ($setting) {
            $this->shop_name = $setting->shop_name;
            $this->shop_phone = $setting->shop_phone;
            $this->shop_address = $setting->shop_address;
            $this->tax_enabled = $setting->tax_enabled;
            $this->tax_rate = (float) $setting->tax_rate;
            $this->takeaway_fee = (float) $setting->takeaway_fee;
            $this->hpp_overhead_percent = (float) $setting->hpp_overhead_percent;
            $this->is_online_order_active = $setting->is_online_order_active;
            $this->midtrans_server_key = $setting->midtrans_server_key;
            $this->midtrans_client_key = $setting->midtrans_client_key;
            $this->telegram_bot_token = $setting->telegram_bot_token;
            $this->telegram_owner_chat_id = $setting->telegram_owner_chat_id;
        }
    }

    public function save(): void
    {
        $this->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'tax_rate' => ['numeric', 'min:0', 'max:100'],
            'takeaway_fee' => ['numeric', 'min:0'],
            'hpp_overhead_percent' => ['numeric', 'min:0', 'max:100'],
        ]);

        Setting::query()->updateOrCreate(
            ['tenant_id' => current_tenant_id()],
            [
                'shop_name' => $this->shop_name,
                'shop_phone' => $this->shop_phone,
                'shop_address' => $this->shop_address,
                'tax_enabled' => $this->tax_enabled,
                'tax_rate' => $this->tax_rate,
                'takeaway_fee' => $this->takeaway_fee,
                'hpp_overhead_percent' => $this->hpp_overhead_percent,
                'is_online_order_active' => $this->is_online_order_active,
                'midtrans_server_key' => $this->midtrans_server_key ?: null,
                'midtrans_client_key' => $this->midtrans_client_key ?: null,
                'telegram_bot_token' => $this->telegram_bot_token ?: null,
                'telegram_owner_chat_id' => $this->telegram_owner_chat_id ?: null,
            ]
        );

        session()->flash('status', 'Pengaturan kafe & integrasi berhasil disimpan (credential terenkripsi).');
    }

    public function render(): View
    {
        return view('livewire.settings.shop-settings');
    }
}
