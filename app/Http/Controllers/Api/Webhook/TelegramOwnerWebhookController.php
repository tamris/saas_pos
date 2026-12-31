<?php

namespace App\Http\Controllers\Api\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\TelegramOwnerBotService;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelegramOwnerWebhookController extends Controller
{
    protected TelegramOwnerBotService $ownerBotService;
    protected TelegramService $telegramService;

    public function __construct(TelegramOwnerBotService $ownerBotService, TelegramService $telegramService)
    {
        $this->ownerBotService = $ownerBotService;
        $this->telegramService = $telegramService;
    }

    /**
     * Handle incoming webhook updates from Telegram for Owner Bot (Per-Tenant).
     * POST /api/webhooks/telegram-owner/{tenant:slug}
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
            'services.telegram_owner.bot_token' => $setting->telegram_bot_token,
            'services.telegram_owner.chat_id' => $setting->telegram_owner_chat_id ?: $setting->telegram_chat_id,
            'services.telegram_owner.admin_ids' => (string) ($setting->telegram_owner_chat_id ?: $setting->telegram_chat_id),
        ]);

        $update = $request->all();

        if (empty($update)) {
            return response()->json(['ok' => false, 'message' => 'Empty payload'], 400);
        }

        // Process message / callback query via TelegramOwnerBotService
        $this->ownerBotService->handleWebhookUpdate($update);

        return response()->json(['ok' => true]);
    }

    /**
     * Get webhook status for the owner bot.
     * GET /api/telegram/owner/webhook-info
     */
    public function getWebhookInfo(): JsonResponse
    {
        $token = $this->ownerBotService->getBotToken();
        $info = $this->telegramService->getWebhookInfo($token);

        return response()->json([
            'success' => $info['success'] ?? false,
            'data' => $info['data'] ?? null,
            'bot_configured' => !empty($token),
        ]);
    }
}
