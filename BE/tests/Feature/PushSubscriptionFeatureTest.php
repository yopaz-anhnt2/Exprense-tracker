<?php

namespace Tests\Feature;

use App\Jobs\SendPushNotificationJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PushSubscriptionFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $email): array
    {
        return $this->postJson('/api/register', [
            'name' => 'User',
            'email' => $email,
            'password' => 'secret123',
        ])->assertCreated()->json();
    }

    public function test_user_can_store_and_remove_push_subscription(): void
    {
        $user = $this->register('push@example.com');

        $payload = [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/abc-123',
            'keys' => ['p256dh' => 'public-key-value', 'auth' => 'auth-token-value'],
        ];

        $this->withToken($user['token'])->postJson('/api/push/subscriptions', $payload)
            ->assertCreated();

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user['user']['id'],
            'endpoint' => $payload['endpoint'],
        ]);

        // Đăng ký lại cùng endpoint không tạo bản ghi trùng.
        $this->withToken($user['token'])->postJson('/api/push/subscriptions', $payload)
            ->assertCreated();
        $this->assertDatabaseCount('push_subscriptions', 1);

        $this->withToken($user['token'])->deleteJson('/api/push/subscriptions', [
            'endpoint' => $payload['endpoint'],
        ])->assertOk();

        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_creating_transaction_dispatches_push_job_excluding_the_actor(): void
    {
        Queue::fake();

        $owner = $this->register('owner@example.com');
        $member = $this->register('member@example.com');

        $this->withToken($member['token'])->postJson('/api/expense-groups/join', [
            'invite_code' => $owner['user']['current_expense_group']['invite_code'],
        ])->assertOk();

        $this->withToken($owner['token'])->postJson('/api/transactions', [
            'type' => 'expense',
            'amount' => 100000,
            'date' => '2026-06-26',
        ])->assertCreated();

        $notification = \App\Models\ExpenseGroupNotification::firstOrFail();
        $actorId = $notification->actor_user_id;
        $otherMemberId = $actorId === $owner['user']['id'] ? $member['user']['id'] : $owner['user']['id'];

        // Push gửi tới mọi thành viên trừ người vừa thao tác (actor).
        Queue::assertPushed(SendPushNotificationJob::class, function (SendPushNotificationJob $job) use ($actorId, $otherMemberId) {
            return ! in_array($actorId, $job->recipientIds, true)
                && in_array($otherMemberId, $job->recipientIds, true);
        });
    }
}
