<?php

namespace App\Services;

use App\Models\Income;
use Illuminate\Support\Facades\Http;

class BotTelegramService
{
    private function showCommand($chatId)
    {
        $income = Income::query();

    }

    private function sendMessage($chatId, $message)
    {
        $token = env('API_SERVICE_BOT');

        Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $message,
        ]);
    }
}
