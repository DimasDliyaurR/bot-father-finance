<?php

namespace Tests\Feature;

use App\Models\Income;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncomeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_incomes(): void
    {
        $user = User::create([
            'name' => 'API Tester',
            'email' => 'api@test.local',
            'password' => bcrypt('password'),
        ]);

        Income::create([
            'user_id' => $user->id,
            'price' => 100000,
            'transaction_at' => now(),
            'note' => 'Income 1',
        ]);

        $response = $this->getJson('/api/income');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => ['id', 'user_id', 'price', 'transaction_at', 'note', 'created_at', 'updated_at'],
            ],
        ]);
    }

    public function test_can_create_income(): void
    {
        $user = User::create([
            'name' => 'Creator',
            'email' => 'create@test.local',
            'password' => bcrypt('password'),
        ]);

        $payload = [
            'user_id' => $user->id,
            'price' => 250000,
            'transaction_at' => now()->toDateTimeString(),
            'note' => 'Consulting fee',
        ];

        $response = $this->postJson('/api/income', $payload);

        $response->assertStatus(201);
        $response->assertJsonPath('data.price', 250000);
        $response->assertJsonPath('data.note', 'Consulting fee');
        $this->assertDatabaseHas('incomes', ['price' => 250000, 'note' => 'Consulting fee']);
    }

    public function test_can_update_income(): void
    {
        $user = User::create([
            'name' => 'Updater',
            'email' => 'update@test.local',
            'password' => bcrypt('password'),
        ]);

        $income = Income::create([
            'user_id' => $user->id,
            'price' => 50000,
            'transaction_at' => now(),
            'note' => 'Old note',
        ]);

        $response = $this->putJson("/api/income/{$income->id}", [
            'note' => 'Updated note',
            'price' => 75000,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.price', 75000);
        $response->assertJsonPath('data.note', 'Updated note');
        $this->assertDatabaseHas('incomes', ['id' => $income->id, 'price' => 75000, 'note' => 'Updated note']);
    }

    public function test_can_delete_income(): void
    {
        $user = User::create([
            'name' => 'Deleter',
            'email' => 'del@test.local',
            'password' => bcrypt('password'),
        ]);

        $income = Income::create([
            'user_id' => $user->id,
            'price' => 30000,
            'transaction_at' => now(),
            'note' => 'To delete',
        ]);

        $response = $this->deleteJson("/api/income/{$income->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('incomes', ['id' => $income->id]);
    }
}
