<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseFundFeatureTest extends TestCase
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

    public function test_new_group_has_a_default_daily_fund(): void
    {
        $user = $this->registerUser();

        $funds = $this->withToken($user['token'])->getJson('/api/funds')->assertOk()->json('funds');

        $this->assertCount(1, $funds);
        $this->assertSame('daily', $funds[0]['type']);
        $this->assertTrue($funds[0]['is_default']);
    }

    public function test_transactions_and_goal_progress_are_scoped_per_fund(): void
    {
        $user = $this->registerUser();
        $token = $user['token'];

        $purpose = $this->withToken($token)->postJson('/api/funds', [
            'name' => 'Đi Sapa',
            'target_amount' => 8000000,
            'due_date' => '2026-08-07',
        ])->assertCreated()->json();

        // Góp 5tr vào quỹ Sapa.
        $this->withToken($token)->postJson('/api/transactions', [
            'type' => 'income', 'amount' => 5000000, 'date' => '2026-06-01', 'fund_id' => $purpose['id'],
        ])->assertCreated();

        // Một khoản chi ở quỹ mặc định (không liên quan Sapa).
        $this->withToken($token)->postJson('/api/transactions', [
            'type' => 'expense', 'amount' => 300000, 'date' => '2026-06-02',
        ])->assertCreated();

        $funds = collect($this->withToken($token)->getJson('/api/funds')->assertOk()->json('funds'))
            ->keyBy('name');

        // Quỹ Sapa: số dư 5tr, còn thiếu 3tr.
        $sapa = $funds['Đi Sapa'];
        $this->assertEquals(5000000, $sapa['balance']);
        $this->assertEquals(3000000, $sapa['remaining']);
        $this->assertSame(63, $sapa['percent']); // 5tr/8tr = 62,5% → làm tròn 63
        $this->assertFalse($sapa['reached']);

        // Quỹ mặc định: chỉ có khoản chi 300k => -300k, không lẫn tiền Sapa.
        $daily = $funds['Chi tiêu hằng ngày'];
        $this->assertEquals(-300000, $daily['balance']);

        // Danh sách giao dịch lọc đúng theo quỹ.
        $sapaTx = $this->withToken($token)->getJson("/api/transactions?fund_id={$sapa['id']}")->json();
        $this->assertCount(1, $sapaTx);
        $this->assertEquals(5000000, $sapaTx[0]['amount']);

        $dailyTx = $this->withToken($token)->getJson('/api/transactions')->json();
        $this->assertCount(1, $dailyTx);
        $this->assertSame('expense', $dailyTx[0]['type']);
    }

    public function test_default_fund_cannot_be_deleted(): void
    {
        $user = $this->registerUser();
        $token = $user['token'];

        $defaultFund = $this->withToken($token)->getJson('/api/funds')->json('funds.0');

        $this->withToken($token)->deleteJson("/api/funds/{$defaultFund['id']}")
            ->assertStatus(422);
    }
}
