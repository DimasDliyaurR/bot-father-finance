<?php

namespace App\Console\Commands;

use App\Services\TelegramService;
use Illuminate\Console\Command;

class TelegramSetWebhookCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:set-webhook {url? : The HTTPS webhook URL}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Set or update the Telegram Bot webhook URL';

    /**
     * Execute the console command.
     */
    public function handle(TelegramService $telegramService): int
    {
        if (! $telegramService->hasToken()) {
            $this->error('Telegram Bot Token is not set in .env (TELEGRAM_BOT_TOKEN or API_SERVICE_BOT).');
            return Command::FAILURE;
        }

        $url = $this->argument('url') ?: config('services.telegram.webhook_url');

        if (empty($url)) {
            $url = url('/api/telegram/webhook');
        }

        $this->info("Setting webhook URL to: {$url}");

        $response = $telegramService->setWebhook($url);

        if (! empty($response['ok'])) {
            $this->info('Webhook set successfully!');
            $this->line(json_encode($response, JSON_PRETTY_PRINT));
            return Command::SUCCESS;
        }

        $this->error('Failed to set webhook.');
        $this->line(json_encode($response, JSON_PRETTY_PRINT));

        return Command::FAILURE;
    }
}
