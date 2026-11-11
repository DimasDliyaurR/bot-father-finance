<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TelegramBotHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramWebhookController extends Controller
{
    public function __construct(
        protected TelegramBotHandler $botHandler
    ) {}

    /**
     * Handle the incoming Telegram webhook request.
     */
    public function handle(Request $request): JsonResponse
    {
        $update = $request->all();

        try {
            $this->botHandler->handle($update);
        } catch (Throwable $e) {
            Log::error('Error handling Telegram webhook update: ' . $e->getMessage(), [
                'exception' => $e,
                'update' => $update,
            ]);
        }

        return response()->json(['ok' => true]);
    }
}
