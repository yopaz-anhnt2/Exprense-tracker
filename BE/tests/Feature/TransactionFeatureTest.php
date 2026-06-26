<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function registerUser(): array
    {
        return $this->postJson('/api/register', [
            'name' => 'User',
            'email' => 'user@example.com',
            'password' => 'secret123',
        ])->assertCreated()->json();
    }

    public function test_amount_over_ten_billion_is_rejected(): void
    {
        $user = $this->registerUser();

        $this->withToken($user['token'])->postJson('/api/transactions', [
            'type' => 'expense',
            'amount' => 10_000_000_001,
            'date' => '2026-06-26',
        ])->assertStatus(422)->assertJsonValidationErrors('amount');
    }

    public function test_amount_at_ten_billion_is_accepted(): void
    {
        $user = $this->registerUser();

        $this->withToken($user['token'])->postJson('/api/transactions', [
            'type' => 'income',
            'amount' => 10_000_000_000,
            'date' => '2026-06-26',
        ])->assertCreated();
    }
}
