<?php

namespace App\Http\Controllers\Telegram;

use App\Enums\TelegramBotConnectionStatus;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\TelegramBot;
use App\Telegram\TelegramBotWebhookService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Public Telegram webhook endpoint — secret header verified; never echoes tokens.
 */
class TelegramWebhookController extends Controller
{
    public function __construct(
        private readonly TelegramBotWebhookService $webhooks,
    ) {}

    public function __invoke(Request $request, string $webhookPublicId): Response
    {
        if (! preg_match('/^[0-9a-fA-F-]{36}$/', $webhookPublicId)) {
            return response('Not Found', 404);
        }

        $bot = TelegramBot::query()
            ->where('webhook_public_id', $webhookPublicId)
            ->where('connection_status', TelegramBotConnectionStatus::Connected)
            ->first();

        if ($bot === null || ! $bot->hasWebhookSecret() || ! $bot->hasStoredToken()) {
            return response('Not Found', 404);
        }

        $provided = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');
        $expected = (string) ($bot->plaintextWebhookSecret() ?? '');
        if ($expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
            return response('Unauthorized', 401);
        }

        $store = Store::query()->find($bot->store_id);
        if ($store === null) {
            return response('Not Found', 404);
        }

        $payload = $request->json()->all();
        if (! is_array($payload) || $payload === []) {
            return response('OK', 200);
        }

        try {
            $this->webhooks->handle($bot, $store, $payload);
        } catch (\Throwable) {
            Log::warning('telegram.webhook_handle_failed', [
                'store_id' => $store->id,
            ]);
        }

        return response('OK', 200);
    }
}
