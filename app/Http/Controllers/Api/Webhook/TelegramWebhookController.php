<?php

namespace App\Http\Controllers\Api\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\TelegramBotCommandService;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelegramWebhookController extends Controller
{
    protected TelegramBotCommandService $commandService;
    protected TelegramService $telegramService;

    public function __construct(TelegramBotCommandService $commandService, TelegramService $telegramService)
    {
        $this->commandService = $commandService;
        $this->telegramService = $telegramService;
    }

    /**
     * Handle incoming webhook updates directly from Telegram Bot API (Per-Tenant).
     * POST /api/webhooks/telegram/{tenant:slug}
     */
    public function handleWebhook(Request $request): JsonResponse
    {
        $setting = Setting::query()->first();

        if (! $setting || empty($setting->telegram_bot_token)) {
            return response()->json(['ok' => false, 'message' => 'Telegram bot belum dikonfigurasi untuk tenant ini.'], 404);
        }

        // Verify Telegram webhook secret token header (prevents forged webhook payloads)
        $expectedSecret = hash_hmac('sha256', (string) $setting->telegram_bot_token, (string) config('app.key'));
        $providedSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');
        if ($providedSecret === '' || ! hash_equals($expectedSecret, $providedSecret)) {
            return response()->json(['ok' => false, 'message' => 'Invalid webhook secret token.'], 403);
        }

        // Bind tenant-isolated credentials to runtime config (never fall back to global .env)
        config([
            'services.telegram.bot_token' => $setting->telegram_bot_token,
            'services.telegram.chat_id' => $setting->telegram_chat_id ?: $setting->telegram_owner_chat_id,
            'services.telegram.admin_ids' => (string) ($setting->telegram_owner_chat_id ?: $setting->telegram_chat_id),
        ]);

        $update = $request->all();

        if (empty($update)) {
            return response()->json(['ok' => false, 'message' => 'Empty payload'], 400);
        }

        // Jalankan pemrosesan command / callback query
        $this->commandService->handleWebhookUpdate($update);

        return response()->json(['ok' => true]);
    }

    /**
     * Cek status webhook bot saat ini.
     * GET /api/telegram/webhook-info
     */
    public function getWebhookInfo(): JsonResponse
    {
        $info = $this->telegramService->getWebhookInfo();

        return response()->json([
            'success' => $info['success'] ?? false,
            'data' => $info['data'] ?? null,
        ]);
    }
}
