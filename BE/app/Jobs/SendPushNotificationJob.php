<?php

namespace App\Jobs;

use App\Models\ExpenseGroupNotification;
use App\Models\PushSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class SendPushNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param  array<int>  $recipientIds
     */
    public function __construct(
        public int $notificationId,
        public array $recipientIds,
    ) {
    }

    public function handle(): void
    {
        if (! config('services.webpush.public_key') || ! config('services.webpush.private_key')) {
            return;
        }

        $notification = ExpenseGroupNotification::find($this->notificationId);

        if (! $notification || $this->recipientIds === []) {
            return;
        }

        $subscriptions = PushSubscription::whereIn('user_id', $this->recipientIds)->get();

        if ($subscriptions->isEmpty()) {
            return;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => config('services.webpush.subject'),
                'publicKey' => config('services.webpush.public_key'),
                'privateKey' => config('services.webpush.private_key'),
            ],
        ]);

        $payload = json_encode([
            'title' => $notification->title,
            'body' => $notification->message,
            'tag' => "group-notification-{$notification->id}",
            'url' => '/',
        ]);

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                ]),
                $payload
            );
        }

        // Dọn các subscription đã hết hạn (404/410) để bảng không phình.
        foreach ($webPush->flush() as $report) {
            if (! $report->isSuccess() && $report->isSubscriptionExpired()) {
                PushSubscription::where('endpoint_hash', hash('sha256', $report->getEndpoint()))->delete();
            }
        }
    }
}
