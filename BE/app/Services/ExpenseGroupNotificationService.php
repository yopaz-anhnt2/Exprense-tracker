<?php

namespace App\Services;

use App\Jobs\SendPushNotificationJob;
use App\Models\ExpenseGroup;
use App\Models\ExpenseGroupNotification;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ExpenseGroupNotificationService
{
    public function notifyTransactionCreated(ExpenseGroup $group, User $actor, Transaction $transaction): void
    {
        $amount = number_format((float) $transaction->amount, 0, ',', '.').' VND';
        $direction = $transaction->type === 'income' ? 'tăng' : 'giảm';

        $this->createForGroup(
            group: $group,
            actor: $actor,
            type: 'transaction.created',
            title: 'Co giao dich moi',
            message: "{$actor->name} vua nhap {$direction} chi tieu {$amount}.",
            payload: $this->transactionPayload($transaction)
        );
    }

    public function notifyTransactionUpdated(
        ExpenseGroup $group,
        User $actor,
        Transaction $transaction,
        array $changes
    ): void {
        $amount = number_format((float) $transaction->amount, 0, ',', '.').' VND';
        $fields = implode(', ', array_keys($changes));

        $this->createForGroup(
            group: $group,
            actor: $actor,
            type: 'transaction.updated',
            title: 'Giao dich da thay doi',
            message: "{$actor->name} vua cap nhat giao dich {$amount}".($fields ? " ({$fields})" : '.'),
            payload: [
                ...$this->transactionPayload($transaction),
                'changes' => $changes,
            ]
        );
    }

    public function notifyTransactionDeleted(
        ExpenseGroup $group,
        User $actor,
        array $transactionSnapshot
    ): void {
        $amount = number_format((float) ($transactionSnapshot['amount'] ?? 0), 0, ',', '.').' VND';

        $this->createForGroup(
            group: $group,
            actor: $actor,
            type: 'transaction.deleted',
            title: 'Giao dich da bi xoa',
            message: "{$actor->name} vua xoa mot giao dich {$amount}.",
            payload: $transactionSnapshot
        );
    }

    public function notifyFundReminder(ExpenseGroup $group, User $actor): void
    {
        $this->createForGroup(
            group: $group,
            actor: $actor,
            type: 'fund.reminder',
            title: 'Nhắc góp quỹ',
            message: "{$actor->name} nhắc mọi người góp quỹ nhóm.",
            payload: []
        );
    }

    private function createForGroup(
        ExpenseGroup $group,
        User $actor,
        string $type,
        string $title,
        string $message,
        array $payload
    ): void {
        $notification = ExpenseGroupNotification::create([
            'expense_group_id' => $group->id,
            'actor_user_id' => $actor->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'payload' => $payload,
        ]);

        $recipientIds = $group->users()->pluck('users.id');

        if ($recipientIds->isEmpty()) {
            return;
        }

        $now = now();
        DB::table('expense_group_notification_user')->insert(
            $recipientIds->map(fn ($id) => [
                'expense_group_notification_id' => $notification->id,
                'user_id' => $id,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all()
        );

        // Đẩy push qua queue cho mọi thành viên trừ người vừa thao tác.
        $pushRecipientIds = $recipientIds->reject(fn ($id) => $id === $actor->id)->values()->all();

        if ($pushRecipientIds !== []) {
            SendPushNotificationJob::dispatch($notification->id, $pushRecipientIds);
        }
    }

    private function transactionPayload(Transaction $transaction): array
    {
        return [
            'transaction_id' => $transaction->id,
            'type' => $transaction->type,
            'amount' => (float) $transaction->amount,
            'note' => $transaction->note,
            'date' => $transaction->date?->format('Y-m-d'),
            'category_id' => $transaction->category_id,
            'expense_group_id' => $transaction->expense_group_id,
        ];
    }
}
