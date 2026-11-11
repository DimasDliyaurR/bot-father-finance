<?php

namespace App\Console\Commands;

use App\Services\TelegramService;
use Illuminate\Console\Command;

class TelegramInfoCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:info';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Display Telegram bot status and current webhook info';

    /**
     * Execute the console command.
     */
    public function handle(TelegramService $telegramService): int
    {
        if (! $telegramService->hasToken()) {
            $this->error('Telegram Bot Token is not set in .env.');
            return Command::FAILURE;
        }

        $this->info('Fetching bot info (getMe)...');
        $botInfo = $telegramService->getMe();

        if (! empty($botInfo['ok'])) {
            $result = $botInfo['result'] ?? [];
            $this->table(
                ['Key', 'Value'],
                [
                    ['ID', $result['id'] ?? '-'],
                    ['First Name', $result['first_name'] ?? '-'],
                    ['Username', '@' . ($result['username'] ?? '-')],
                    ['Can Join Groups', ! empty($result['can_join_groups']) ? 'Yes' : 'No'],
                ]
            );
        } else {
            $this->warn('Could not retrieve bot info. Please check your token.');
            $this->line(json_encode($botInfo, JSON_PRETTY_PRINT));
        }

        $this->newLine();
        $this->info('Fetching webhook info (getWebhookInfo)...');
        $webhookInfo = $telegramService->getWebhookInfo();

        if (! empty($webhookInfo['ok'])) {
            $wh = $webhookInfo['result'] ?? [];
            $this->table(
                ['Webhook Parameter', 'Value'],
                [
                    ['URL', ! empty($wh['url']) ? $wh['url'] : '(None / Long polling mode)'],
                    ['Has Custom Certificate', ! empty($wh['has_custom_certificate']) ? 'Yes' : 'No'],
                    ['Pending Update Count', $wh['pending_update_count'] ?? 0],
                    ['Last Error Date', isset($wh['last_error_date']) ? date('Y-m-d H:i:s', $wh['last_error_date']) : '-'],
                    ['Last Error Message', $wh['last_error_message'] ?? '-'],
                ]
            );
        } else {
            $this->warn('Could not retrieve webhook info.');
            $this->line(json_encode($webhookInfo, JSON_PRETTY_PRINT));
        }

        return Command::SUCCESS;
    }
}
