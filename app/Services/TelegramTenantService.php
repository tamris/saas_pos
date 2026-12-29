<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class TelegramTenantService
{
    public function sendOwnerMessage(string $message): bool
    {
        $setting = Setting::query()->first();

        if (! $setting || empty($setting->telegram_bot_token)) {
            return false;
        }

        $chatId = $setting->telegram_owner_chat_id ?: $setting->telegram_chat_id;

        if (empty($chatId)) {
            return false;
        }

        $response = Http::timeout(10)->post(
            "https://api.telegram.org/bot{$setting->telegram_bot_token}/sendMessage",
            [
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'HTML',
            ]
        );

        return $response->successful();
    }
}
