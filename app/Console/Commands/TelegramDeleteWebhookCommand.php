<?php

namespace App\Console\Commands;

use App\Services\TelegramService;
use Illuminate\Console\Command;

class TelegramDeleteWebhookCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:delete-webhook';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete the active Telegram bot webhook';

    /**
     * Execute the console command.
     */
    public function handle(TelegramService $telegramService): int
    {
        if (! $telegramService->hasToken()) {
            $this->error('Telegram Bot Token is not set in .env.');
            return Command::FAILURE;
        }

        $this->info('Deleting webhook...');
        $response = $telegramService->deleteWebhook();

        if (! empty($response['ok'])) {
            $this->info('Webhook deleted successfully!');
            return Command::SUCCESS;
        }

        $this->error('Failed to delete webhook.');
        $this->line(json_encode($response, JSON_PRETTY_PRINT));

        return Command::FAILURE;
    }
}
