<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    protected string $baseUrl;

    public function __construct(
        protected ?string $token = null
    ) {
        $this->token = $token ?: (string) config('services.telegram.token');
        $this->baseUrl = "https://api.telegram.org/bot{$this->token}";
    }

    /**
     * Check if bot token is configured.
     */
    public function hasToken(): bool
    {
        return ! empty($this->token);
    }

    /**
     * Send a text message to a Telegram chat.
     *
     * @param  string|int  $chatId
     * @param  string  $text
     * @param  string  $parseMode
     * @param  array<string, mixed>|null  $replyMarkup
     * @return bool
     */
    public function sendMessage(
        string|int $chatId,
        string $text,
        string $parseMode = 'Markdown',
        ?array $replyMarkup = null
    ): bool {
        if (! $this->hasToken()) {
            Log::warning('Telegram bot token is not configured.');
            return false;
        }

        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => $parseMode,
        ];

        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        /** @var Response $response */
        $response = Http::post("{$this->baseUrl}/sendMessage", $payload);

        if (! $response->successful()) {
            Log::error('Failed to send Telegram message', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            return false;
        }

        return true;
    }

    /**
     * Set the webhook URL for the bot.
     *
     * @param  string  $url
     * @return array<string, mixed>
     */
    public function setWebhook(string $url): array
    {
        /** @var Response $response */
        $response = Http::post("{$this->baseUrl}/setWebhook", [
            'url' => $url,
            'drop_pending_updates' => false,
        ]);

        return (array) $response->json();
    }

    /**
     * Get current webhook status from Telegram.
     *
     * @return array<string, mixed>
     */
    public function getWebhookInfo(): array
    {
        /** @var Response $response */
        $response = Http::get("{$this->baseUrl}/getWebhookInfo");

        return (array) $response->json();
    }

    /**
     * Delete the active webhook.
     *
     * @return array<string, mixed>
     */
    public function deleteWebhook(): array
    {
        /** @var Response $response */
        $response = Http::post("{$this->baseUrl}/deleteWebhook");

        return (array) $response->json();
    }

    /**
     * Get basic info about the Telegram bot.
     *
     * @return array<string, mixed>
     */
    public function getMe(): array
    {
        /** @var Response $response */
        $response = Http::get("{$this->baseUrl}/getMe");

        return (array) $response->json();
    }
}
