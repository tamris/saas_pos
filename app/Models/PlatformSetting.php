<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    public const KEY_SUPPORT_WHATSAPP = 'support_whatsapp';

    public const KEY_SUPPORT_NAME = 'support_name';

    public const KEY_SUPPORT_EMAIL = 'support_email';

    public const KEY_TRIAL_PLAN_ID = 'trial_plan_id';

    public const KEY_TRIAL_DAYS = 'trial_days';

    public const KEY_REGISTRATION_OPEN = 'registration_open';

    public const KEY_ANNOUNCEMENT_ENABLED = 'announcement_enabled';

    public const KEY_ANNOUNCEMENT_TEXT = 'announcement_text';

    public const KEY_FOLLOWUP_WARNING_DAYS = 'followup_warning_days';

    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function normalizeWhatsapp(?string $raw): string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return $digits;
    }

    public static function supportWhatsapp(): string
    {
        return static::adminWhatsapp();
    }

    public static function adminWhatsapp(): string
    {
        $raw = static::getValue(self::KEY_SUPPORT_WHATSAPP)
            ?: static::getValue('admin_whatsapp')
            ?: (string) env('PLATFORM_SUPPORT_WHATSAPP', '6281234567890');

        return static::normalizeWhatsapp($raw) ?: '6281234567890';
    }

    public static function trialDays(): int
    {
        $val = (int) (static::getValue(self::KEY_TRIAL_DAYS, '14') ?? 14);

        return max(1, min(90, $val));
    }

    public static function trialPlan(): ?Plan
    {
        $planId = static::getValue(self::KEY_TRIAL_PLAN_ID);
        if ($planId) {
            $plan = Plan::query()->where('is_active', true)->find((int) $planId);
            if ($plan) {
                return $plan;
            }
        }

        return Plan::query()->where('slug', 'starter')->first()
            ?? Plan::query()->where('is_active', true)->orderBy('price_monthly')->first();
    }

    public static function supportEmail(): string
    {
        return trim((string) (static::getValue(self::KEY_SUPPORT_EMAIL, 'takkasirin.official@gmail.com') ?: 'takkasirin.official@gmail.com'));
    }

    public static function isRegistrationOpen(): bool
    {
        return static::getValue(self::KEY_REGISTRATION_OPEN, '1') !== '0';
    }

    public static function announcementText(): ?string
    {
        if (static::getValue(self::KEY_ANNOUNCEMENT_ENABLED, '0') !== '1') {
            return null;
        }

        $text = trim((string) static::getValue(self::KEY_ANNOUNCEMENT_TEXT, ''));

        return $text !== '' ? $text : null;
    }

    public static function followupWarningDays(): int
    {
        $val = (int) (static::getValue(self::KEY_FOLLOWUP_WARNING_DAYS, '7') ?? 7);

        return max(1, min(30, $val));
    }
}
