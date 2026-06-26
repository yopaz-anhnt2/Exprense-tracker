<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseGroupNotificationFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_members_receive_notification_when_transaction_is_created(): void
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

        $this->withToken($member['token'])->postJson('/api/expense-groups/join', [
            'invite_code' => $owner['user']['current_expense_group']['invite_code'],
        ])->assertOk();

        $this->assertDatabaseHas('expense_group_user', [
            'expense_group_id' => $owner['user']['current_expense_group']['id'],
            'user_id' => $member['user']['id'],
        ]);

        $this->withToken($owner['token'])->postJson('/api/transactions', [
            'type' => 'expense',
            'amount' => 250000,
            'note' => 'Mua do an',
            'date' => '2026-06-26',
        ])->assertCreated();

        $this->assertDatabaseCount('expense_group_notifications', 1);
        $this->assertDatabaseCount('expense_group_notification_user', 2);
        $this->assertDatabaseHas('expense_group_notification_user', ['user_id' => $member['user']['id']]);
        $this->assertDatabaseHas('expense_group_notification_user', ['user_id' => $owner['user']['id']]);

        $notifications = $this->withToken($member['token'])->getJson('/api/expense-group-notifications')
            ->assertOk()
            ->json();

        $this->assertSame(1, $notifications['unread_count']);
        $this->assertCount(1, $notifications['items']);
        $this->assertSame('transaction.created', $notifications['items'][0]['type']);
    }

    public function test_member_can_send_fund_reminder_to_group(): void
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

        $this->withToken($member['token'])->postJson('/api/expense-groups/join', [
            'invite_code' => $owner['user']['current_expense_group']['invite_code'],
        ])->assertOk();

        $this->withToken($owner['token'])->postJson('/api/expense-group-notifications/remind-fund')
            ->assertOk();

        $this->assertDatabaseHas('expense_group_notifications', ['type' => 'fund.reminder']);

        // Thành viên khác nhận được thông báo nhắc góp quỹ.
        $notifications = $this->withToken($member['token'])->getJson('/api/expense-group-notifications')
            ->assertOk()
            ->json();

        $this->assertSame(1, $notifications['unread_count']);
        $this->assertSame('fund.reminder', $notifications['items'][0]['type']);
    }

    public function test_mark_all_read_updates_unread_count(): void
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

        $this->withToken($member['token'])->postJson('/api/expense-groups/join', [
            'invite_code' => $owner['user']['current_expense_group']['invite_code'],
        ])->assertOk();

        $this->assertDatabaseHas('expense_group_user', [
            'expense_group_id' => $owner['user']['current_expense_group']['id'],
            'user_id' => $member['user']['id'],
        ]);

        $this->withToken($owner['token'])->postJson('/api/transactions', [
            'type' => 'expense',
            'amount' => 250000,
            'note' => 'Mua do an',
            'date' => '2026-06-26',
        ])->assertCreated();

        $this->assertDatabaseCount('expense_group_notifications', 1);
        $this->assertDatabaseCount('expense_group_notification_user', 2);
        $this->assertDatabaseHas('expense_group_notification_user', ['user_id' => $member['user']['id']]);
        $this->assertDatabaseHas('expense_group_notification_user', ['user_id' => $owner['user']['id']]);

        $this->withToken($member['token'])->postJson('/api/expense-group-notifications/read-all')
            ->assertOk();

        $notifications = $this->withToken($member['token'])->getJson('/api/expense-group-notifications')
            ->assertOk()
            ->json();

        $this->assertSame(0, $notifications['unread_count']);
        $this->assertNotNull($notifications['items'][0]['read_at']);
    }
}
