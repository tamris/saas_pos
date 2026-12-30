<?php

namespace App\Livewire\SuperAdmin;

use App\Models\PlatformSetting;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Pengaturan Platform')]
class PlatformSettingManager extends Component
{
    public string $support_whatsapp = '';
    public string $support_name = '';

    public function mount(): void
    {
        $this->support_whatsapp = PlatformSetting::getValue(
            PlatformSetting::KEY_SUPPORT_WHATSAPP,
            (string) env('PLATFORM_SUPPORT_WHATSAPP', '')
        ) ?? '';

        $this->support_name = PlatformSetting::getValue(
            PlatformSetting::KEY_SUPPORT_NAME,
            'Admin TakKasirin'
        ) ?? 'Admin TakKasirin';
    }

    public function save(): void
    {
        $this->validate([
            'support_whatsapp' => ['required', 'string', 'min:9', 'max:25'],
            'support_name' => ['required', 'string', 'max:80'],
        ], [
            'support_whatsapp.required' => 'Nomor WhatsApp admin wajib diisi.',
            'support_whatsapp.min' => 'Nomor WhatsApp minimal 9 digit.',
            'support_name.required' => 'Nama admin / support wajib diisi.',
        ]);

        $normalized = PlatformSetting::normalizeWhatsapp($this->support_whatsapp);
        if (strlen($normalized) < 10 || strlen($normalized) > 16) {
            $this->addError('support_whatsapp', 'Format nomor WhatsApp tidak valid (contoh: 081234567890 atau 6281234567890).');
            return;
        }

        PlatformSetting::setValue(PlatformSetting::KEY_SUPPORT_WHATSAPP, $normalized);
        PlatformSetting::setValue(PlatformSetting::KEY_SUPPORT_NAME, $this->support_name);

        $this->support_whatsapp = $normalized;

        session()->flash('status', 'Pengaturan platform berhasil disimpan.');
    }

    public function render(): View
    {
        $normalizedPreview = PlatformSetting::normalizeWhatsapp($this->support_whatsapp);

        return view('livewire.super-admin.platform-setting-manager', [
            'normalizedPreview' => $normalizedPreview,
        ]);
    }
}
