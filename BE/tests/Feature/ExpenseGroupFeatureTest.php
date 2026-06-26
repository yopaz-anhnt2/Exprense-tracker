<?php

namespace Tests\Feature;

use App\Models\ExpenseGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseGroupFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_personal_group_and_returns_group_payload(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => 'secret123',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('user.name', 'Alice')
            ->assertJsonPath('user.current_expense_group.name', 'Sổ riêng của Alice');

        $this->assertCount(1, $response->json('user.expense_groups'));
        $this->assertNotEmpty($response->json('user.current_expense_group.invite_code'));
    }

    public function test_user_can_join_group_and_transactions_are_scoped_by_current_group(): void
    {
        $owner = $this->postJson('/api/register', [
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => 'secret123',
        ])->assertCreated()->json();

        $member = $this->postJson('/api/register', [
            'name' => 'Member',
            'email' => 'member@example.com',
            'password' => 'secret123',
        ])->assertCreated()->json();

        $ownerToken = $owner['token'];
        $memberToken = $member['token'];
        $ownerGroup = $owner['user']['current_expense_group'];

        $this->withToken($ownerToken)->postJson('/api/transactions', [
            'type' => 'expense',
            'amount' => 150000,
            'note' => 'Đi siêu thị',
            'date' => '2026-06-26',
        ])->assertCreated();

        $this->withToken($memberToken)->postJson('/api/expense-groups/join', [
            'invite_code' => $ownerGroup['invite_code'],
        ])->assertOk();

        $transactions = $this->withToken($memberToken)->getJson('/api/transactions')
            ->assertOk()
            ->assertJsonCount(1)
            ->json();

        $transactionId = $transactions[0]['id'];

        $this->withToken($memberToken)->deleteJson("/api/transactions/{$transactionId}")
            ->assertOk();
    }

    public function test_creating_new_group_seeds_default_categories_for_that_group(): void
    {
        $user = $this->postJson('/api/register', [
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => 'secret123',
        ])->assertCreated()->json();

        $response = $this->withToken($user['token'])->postJson('/api/expense-groups', [
            'name' => 'Gia dinh Alice',
        ])->assertCreated();

        $groupId = $response->json('group.id');

        $categories = $this->withToken($user['token'])->getJson('/api/categories')
            ->assertOk()
            ->json();

        $this->assertCount(count(config('categories.defaults')), $categories);
        $this->assertSame($groupId, $categories[0]['expense_group_id']);
    }

    public function test_join_seeds_default_categories_only_when_group_has_none(): void
    {
        $owner = $this->postJson('/api/register', [
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => 'secret123',
        ])->assertCreated()->json();

        $member = $this->postJson('/api/register', [
            'name' => 'Member',
            'email' => 'member@example.com',
            'password' => 'secret123',
        ])->assertCreated()->json();

        $group = ExpenseGroup::findOrFail($owner['user']['current_expense_group']['id']);
        $group->categories()->delete();

        $this->assertSame(0, $group->categories()->count());

        $this->withToken($member['token'])->postJson('/api/expense-groups/join', [
            'invite_code' => $group->invite_code,
        ])->assertOk();

        $this->assertSame(count(config('categories.defaults')), $group->fresh()->categories()->count());
    }
}
