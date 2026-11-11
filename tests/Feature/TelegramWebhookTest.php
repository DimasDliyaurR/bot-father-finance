<?php

namespace Tests\Feature;

use App\Models\Income;
use App\Models\User;
use App\Services\TelegramService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class TelegramWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_telegram_webhook_returns_ok_on_empty_payload(): void
    {
        $response = $this->postJson('/api/telegram/webhook', []);

        $response->assertStatus(200);
        $response->assertJson(['ok' => true]);
    }

    public function test_start_command_creates_user_and_sends_welcome(): void
    {
        $this->mock(TelegramService::class, function (MockInterface $mock) {
            $mock->shouldReceive('sendMessage')
                ->once()
                ->withArgs(function ($chatId, $text) {
                    return $chatId === '987654321' && str_contains($text, 'Halo, John Doe');
                })
                ->andReturn(true);
        });

        $payload = [
            'update_id' => 10001,
            'message' => [
                'message_id' => 1,
                'from' => [
                    'id' => 987654321,
                    'is_bot' => false,
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'username' => 'johndoe',
                ],
                'chat' => [
                    'id' => 987654321,
                    'type' => 'private',
                ],
                'date' => time(),
                'text' => '/start',
            ],
        ];

        $response = $this->postJson('/api/telegram/webhook', $payload);

        $response->assertStatus(200);
        $this->assertDatabaseHas('users', [
            'chat_id' => '987654321',
            'name' => 'John Doe',
        ]);
    }

    public function test_records_income_via_slash_command(): void
    {
        $this->mock(TelegramService::class, function (MockInterface $mock) {
            $mock->shouldReceive('sendMessage')
                ->once()
                ->withArgs(function ($chatId, $text) {
                    return $chatId === '11223344'
                        && str_contains($text, 'Pemasukan Berhasil Dicatat')
                        && str_contains($text, 'Rp 150.000')
                        && str_contains($text, 'Freelance Logo');
                })
                ->andReturn(true);
        });

        $payload = [
            'update_id' => 10002,
            'message' => [
                'message_id' => 2,
                'from' => [
                    'id' => 11223344,
                    'first_name' => 'Alice',
                ],
                'chat' => [
                    'id' => 11223344,
                    'type' => 'private',
                ],
                'date' => time(),
                'text' => '/in 150k Freelance Logo',
            ],
        ];

        $response = $this->postJson('/api/telegram/webhook', $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('incomes', [
            'price' => 150000,
            'note' => 'Freelance Logo',
        ]);
    }

    public function test_records_income_via_natural_text(): void
    {
        $this->mock(TelegramService::class, function (MockInterface $mock) {
            $mock->shouldReceive('sendMessage')
                ->once()
                ->withArgs(function ($chatId, $text) {
                    return $chatId === '55667788'
                        && str_contains($text, 'Rp 50.000')
                        && str_contains($text, 'Jual Pulsa');
                })
                ->andReturn(true);
        });

        $payload = [
            'update_id' => 10003,
            'message' => [
                'message_id' => 3,
                'from' => [
                    'id' => 55667788,
                    'first_name' => 'Bob',
                ],
                'chat' => [
                    'id' => 55667788,
                    'type' => 'private',
                ],
                'date' => time(),
                'text' => '50000 Jual Pulsa',
            ],
        ];

        $response = $this->postJson('/api/telegram/webhook', $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('incomes', [
            'price' => 50000,
            'note' => 'Jual Pulsa',
        ]);
    }

    public function test_today_command_shows_summary(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'today@test.local',
            'password' => bcrypt('password'),
            'chat_id' => '12345',
        ]);

        Income::create([
            'user_id' => $user->id,
            'price' => 75000,
            'transaction_at' => now(),
            'note' => 'Catering Snack',
        ]);

        $this->mock(TelegramService::class, function (MockInterface $mock) {
            $mock->shouldReceive('sendMessage')
                ->once()
                ->withArgs(function ($chatId, $text) {
                    return $chatId === '12345'
                        && str_contains($text, 'Rekap Pemasukan Hari Ini')
                        && str_contains($text, 'Rp 75.000');
                })
                ->andReturn(true);
        });

        $payload = [
            'update_id' => 10004,
            'message' => [
                'message_id' => 4,
                'from' => ['id' => 12345, 'first_name' => 'Test User'],
                'chat' => ['id' => 12345, 'type' => 'private'],
                'date' => time(),
                'text' => '/today',
            ],
        ];

        $response = $this->postJson('/api/telegram/webhook', $payload);

        $response->assertStatus(200);
    }

    public function test_hapus_command_deletes_income(): void
    {
        $user = User::create([
            'name' => 'Deleter',
            'email' => 'delete@test.local',
            'password' => bcrypt('password'),
            'chat_id' => '99999',
        ]);

        $income = Income::create([
            'user_id' => $user->id,
            'price' => 30000,
            'transaction_at' => now(),
            'note' => 'Salah catat',
        ]);

        $this->mock(TelegramService::class, function (MockInterface $mock) use ($income) {
            $mock->shouldReceive('sendMessage')
                ->once()
                ->withArgs(function ($chatId, $text) use ($income) {
                    return $chatId === '99999'
                        && str_contains($text, 'Transaksi Berhasil Dihapus')
                        && str_contains($text, "#{$income->id}");
                })
                ->andReturn(true);
        });

        $payload = [
            'update_id' => 10005,
            'message' => [
                'message_id' => 5,
                'from' => ['id' => 99999, 'first_name' => 'Deleter'],
                'chat' => ['id' => 99999, 'type' => 'private'],
                'date' => time(),
                'text' => "/hapus {$income->id}",
            ],
        ];

        $response = $this->postJson('/api/telegram/webhook', $payload);

        $response->assertStatus(200);
        $this->assertDatabaseMissing('incomes', ['id' => $income->id]);
    }
}
