<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    public const KEY_SUPPORT_WHATSAPP = 'support_whatsapp';

    public const KEY_SUPPORT_NAME = 'support_name';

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
}
