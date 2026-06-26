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

    public function test_trend_returns_monthly_income_and_expense(): void
    {
        $user = $this->registerUser();
        $token = $user['token'];

        $this->withToken($token)->postJson('/api/transactions', [
            'type' => 'income', 'amount' => 1000000, 'date' => '2026-06-10',
        ])->assertCreated();
        $this->withToken($token)->postJson('/api/transactions', [
            'type' => 'expense', 'amount' => 400000, 'date' => '2026-06-12',
        ])->assertCreated();
        $this->withToken($token)->postJson('/api/transactions', [
            'type' => 'income', 'amount' => 500000, 'date' => '2026-05-05',
        ])->assertCreated();

        $months = $this->withToken($token)
            ->getJson('/api/statistics/trend?months=6&month=2026-06')
            ->assertOk()
            ->json('months');

        $this->assertCount(6, $months);

        $this->assertSame('2026-06', $months[5]['month']);
        $this->assertEquals(1000000, $months[5]['income']);
        $this->assertEquals(400000, $months[5]['expense']);
        $this->assertEquals(600000, $months[5]['balance']);

        $this->assertSame('2026-05', $months[4]['month']);
        $this->assertEquals(500000, $months[4]['income']);
    }
}
