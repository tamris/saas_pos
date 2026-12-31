<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Plan;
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
    public string $support_email = '';
    public ?int $trial_plan_id = null;
    public int $trial_days = 14;
    public bool $registration_open = true;
    public bool $announcement_enabled = false;
    public string $announcement_text = '';
    public int $followup_warning_days = 7;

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

        $this->support_email = PlatformSetting::supportEmail();
        $this->trial_plan_id = PlatformSetting::trialPlan()?->id;
        $this->trial_days = PlatformSetting::trialDays();
        $this->registration_open = PlatformSetting::isRegistrationOpen();
        $this->announcement_enabled = PlatformSetting::getValue(PlatformSetting::KEY_ANNOUNCEMENT_ENABLED, '0') === '1';
        $this->announcement_text = PlatformSetting::getValue(PlatformSetting::KEY_ANNOUNCEMENT_TEXT, '') ?? '';
        $this->followup_warning_days = PlatformSetting::followupWarningDays();
    }

    public function save(): void
    {
        $this->validate([
            'support_whatsapp' => ['required', 'string', 'min:9', 'max:25'],
            'support_name' => ['required', 'string', 'max:80'],
            'support_email' => ['required', 'email', 'max:120'],
            'trial_plan_id' => ['required', 'integer', 'exists:plans,id'],
            'trial_days' => ['required', 'integer', 'min:1', 'max:90'],
            'registration_open' => ['boolean'],
            'announcement_enabled' => ['boolean'],
            'announcement_text' => ['nullable', 'string', 'max:240'],
            'followup_warning_days' => ['required', 'integer', 'min:1', 'max:30'],
        ], [
            'support_whatsapp.required' => 'Nomor WhatsApp admin wajib diisi.',
            'support_whatsapp.min' => 'Nomor WhatsApp minimal 9 digit.',
            'support_name.required' => 'Nama admin / support wajib diisi.',
            'support_email.required' => 'Email support resmi wajib diisi.',
            'support_email.email' => 'Format email support tidak valid.',
            'trial_plan_id.required' => 'Paket default trial wajib dipilih.',
            'trial_days.required' => 'Durasi masa trial wajib diisi.',
            'trial_days.min' => 'Durasi trial minimal 1 hari.',
            'trial_days.max' => 'Durasi trial maksimal 90 hari.',
            'followup_warning_days.min' => 'Batas hari pengingat minimal 1 hari.',
            'followup_warning_days.max' => 'Batas hari pengingat maksimal 30 hari.',
        ]);

        $normalized = PlatformSetting::normalizeWhatsapp($this->support_whatsapp);
        if (strlen($normalized) < 10 || strlen($normalized) > 16) {
            $this->addError('support_whatsapp', 'Format nomor WhatsApp tidak valid (contoh: 081234567890 atau 6281234567890).');
            return;
        }

        PlatformSetting::setValue(PlatformSetting::KEY_SUPPORT_WHATSAPP, $normalized);
        PlatformSetting::setValue(PlatformSetting::KEY_SUPPORT_NAME, $this->support_name);
        PlatformSetting::setValue(PlatformSetting::KEY_SUPPORT_EMAIL, trim($this->support_email));
        PlatformSetting::setValue(PlatformSetting::KEY_TRIAL_PLAN_ID, (string) $this->trial_plan_id);
        PlatformSetting::setValue(PlatformSetting::KEY_TRIAL_DAYS, (string) $this->trial_days);
        PlatformSetting::setValue(PlatformSetting::KEY_REGISTRATION_OPEN, $this->registration_open ? '1' : '0');
        PlatformSetting::setValue(PlatformSetting::KEY_ANNOUNCEMENT_ENABLED, $this->announcement_enabled ? '1' : '0');
        PlatformSetting::setValue(PlatformSetting::KEY_ANNOUNCEMENT_TEXT, trim($this->announcement_text));
        PlatformSetting::setValue(PlatformSetting::KEY_FOLLOWUP_WARNING_DAYS, (string) $this->followup_warning_days);

        $this->support_whatsapp = $this->formatWhatsappDisplay($normalized);

        $this->dispatch('platform-settings-saved', message: 'Pengaturan platform berhasil disimpan.');
    }

    private function formatWhatsappDisplay(string $digits): string
    {
        $d = preg_replace('/\D+/', '', $digits);
        if (strlen($d) > 8) {
            return substr($d, 0, 4) . '-' . substr($d, 4, 4) . '-' . substr($d, 8);
        }
        if (strlen($d) > 4) {
            return substr($d, 0, 4) . '-' . substr($d, 4);
        }

        return $d;
    }

    public function render(): View
    {
        $normalizedPreview = PlatformSetting::normalizeWhatsapp($this->support_whatsapp);
        $plans = Plan::query()->where('is_active', true)->orderBy('price_monthly')->get();

        return view('livewire.super-admin.platform-setting-manager', [
            'normalizedPreview' => $normalizedPreview,
            'plans' => $plans,
        ]);
    }
}
