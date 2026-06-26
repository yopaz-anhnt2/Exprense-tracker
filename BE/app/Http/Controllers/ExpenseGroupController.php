<?php

namespace App\Http\Controllers;

use App\Models\ExpenseGroup;
use App\Models\User;
use Illuminate\Http\Request;

class ExpenseGroupController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->loadMissing(['expenseGroups.owner', 'currentExpenseGroup']);

        return response()->json([
            'groups' => $user->expenseGroups->map(fn (ExpenseGroup $group) => $this->serializeGroup($group, $user->id)),
            'current_group_id' => $user->current_expense_group_id,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $user = $request->user();

        $group = ExpenseGroup::create([
            'name' => $data['name'],
            'owner_id' => $user->id,
        ]);

        $group->users()->attach($user->id);
        $this->seedDefaultCategories($user, $group);
        $user->forceFill(['current_expense_group_id' => $group->id])->save();

        return response()->json([
            'group' => $this->serializeGroup($group->fresh('owner'), $user->id),
            'message' => 'Đã tạo nhóm sổ thu chi.',
        ], 201);
    }

    public function join(Request $request)
    {
        $data = $request->validate([
            'invite_code' => 'required|string|size:8',
        ]);

        $user = $request->user();
        $group = ExpenseGroup::query()
            ->where('invite_code', strtoupper($data['invite_code']))
            ->firstOrFail();

        $user->expenseGroups()->syncWithoutDetaching([$group->id]);

        if (! $group->categories()->exists()) {
            $this->seedDefaultCategories($user, $group);
        }

        $user->forceFill(['current_expense_group_id' => $group->id])->save();

        return response()->json([
            'group' => $this->serializeGroup($group->loadMissing('owner'), $user->id),
            'message' => 'Đã tham gia nhóm.',
        ]);
    }

    public function switch(Request $request, ExpenseGroup $expenseGroup)
    {
        $user = $request->user();

        abort_unless(
            $user->expenseGroups()->whereKey($expenseGroup->id)->exists(),
            403,
            'Bạn không thuộc nhóm này.'
        );

        $user->forceFill(['current_expense_group_id' => $expenseGroup->id])->save();

        return response()->json([
            'group' => $this->serializeGroup($expenseGroup->loadMissing('owner'), $user->id),
            'message' => 'Đã chuyển nhóm hiện tại.',
        ]);
    }

    private function serializeGroup(ExpenseGroup $group, int $userId): array
    {
        return [
            'id' => $group->id,
            'name' => $group->name,
            'invite_code' => $group->invite_code,
            'owner_id' => $group->owner_id,
            'is_owner' => $group->owner_id === $userId,
            'owner_name' => $group->owner?->name,
        ];
    }

    private function seedDefaultCategories(User $user, ExpenseGroup $group): void
    {
        foreach (config('categories.defaults') as $category) {
            $user->categories()->create([
                ...$category,
                'expense_group_id' => $group->id,
            ]);
        }
    }
}
