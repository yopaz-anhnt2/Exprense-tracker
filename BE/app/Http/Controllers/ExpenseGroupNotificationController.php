<?php

namespace App\Http\Controllers;

use App\Models\ExpenseGroup;
use App\Models\ExpenseGroupNotification;
use App\Services\ExpenseGroupNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpenseGroupNotificationController extends Controller
{
    public function index(Request $request)
    {
        $group = $this->currentGroup($request);
        $limit = max(1, min((int) $request->integer('limit', 20), 50));

        $query = ExpenseGroupNotification::query()
            ->select('expense_group_notifications.*', 'expense_group_notification_user.read_at')
            ->join(
                'expense_group_notification_user',
                'expense_group_notification_user.expense_group_notification_id',
                '=',
                'expense_group_notifications.id'
            )
            ->where('expense_group_notification_user.user_id', $request->user()->id)
            ->where('expense_group_notifications.expense_group_id', $group->id)
            ->with('actor:id,name')
            ->latest('expense_group_notifications.id');

        if ($request->filled('after_id')) {
            $query->where('expense_group_notifications.id', '>', (int) $request->input('after_id'));
        }

        $items = $query->limit($limit)->get()->map(fn (ExpenseGroupNotification $notification) => [
            'id' => $notification->id,
            'type' => $notification->type,
            'title' => $notification->title,
            'message' => $notification->message,
            'payload' => $notification->payload,
            'actor' => $notification->actor ? [
                'id' => $notification->actor->id,
                'name' => $notification->actor->name,
            ] : null,
            'read_at' => $notification->read_at,
            'created_at' => $notification->created_at?->toISOString(),
        ])->values();

        return response()->json([
            'items' => $items,
            'unread_count' => $this->unreadCount($request->user()->id, $group->id),
        ]);
    }

    public function markAllRead(Request $request)
    {
        $group = $this->currentGroup($request);

        DB::table('expense_group_notification_user')
            ->join(
                'expense_group_notifications',
                'expense_group_notifications.id',
                '=',
                'expense_group_notification_user.expense_group_notification_id'
            )
            ->where('expense_group_notification_user.user_id', $request->user()->id)
            ->where('expense_group_notifications.expense_group_id', $group->id)
            ->whereNull('expense_group_notification_user.read_at')
            ->update([
                'expense_group_notification_user.read_at' => now(),
                'expense_group_notification_user.updated_at' => now(),
            ]);

        return response()->json(['message' => 'Da danh dau da doc.']);
    }

    public function remindFund(Request $request, ExpenseGroupNotificationService $service)
    {
        $group = $this->currentGroup($request);

        $service->notifyFundReminder($group, $request->user());

        return response()->json(['message' => 'Đã gửi nhắc góp quỹ tới nhóm.']);
    }

    private function unreadCount(int $userId, int $groupId): int
    {
        return DB::table('expense_group_notification_user')
            ->join(
                'expense_group_notifications',
                'expense_group_notifications.id',
                '=',
                'expense_group_notification_user.expense_group_notification_id'
            )
            ->where('expense_group_notification_user.user_id', $userId)
            ->where('expense_group_notifications.expense_group_id', $groupId)
            ->whereNull('expense_group_notification_user.read_at')
            ->count();
    }

    private function currentGroup(Request $request): ExpenseGroup
    {
        $group = $request->user()->currentExpenseGroup;

        abort_unless($group, 422, 'Ban chua chon nhom so thu chi.');

        return $group;
    }
}
