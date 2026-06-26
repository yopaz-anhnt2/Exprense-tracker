<?php

namespace App\Http\Controllers;

use App\Models\ExpenseGroup;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $group = $this->createPersonalGroup($user);

        $this->seedDefaultCategories($user, $group);

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'user' => $this->serializeUser($user->fresh(['expenseGroups.owner', 'currentExpenseGroup'])),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email hoặc mật khẩu không đúng.'],
            ]);
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'user' => $this->serializeUser($user->loadMissing(['expenseGroups.owner', 'currentExpenseGroup'])),
            'token' => $token,
        ]);
    }

    public function me(Request $request)
    {
        return response()->json(
            $this->serializeUser($request->user()->loadMissing(['expenseGroups.owner', 'currentExpenseGroup']))
        );
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Đã đăng xuất.']);
    }

    private function createPersonalGroup(User $user): ExpenseGroup
    {
        $group = ExpenseGroup::create([
            'name' => "Sổ riêng của {$user->name}",
            'owner_id' => $user->id,
        ]);

        $group->users()->attach($user->id);
        $user->forceFill(['current_expense_group_id' => $group->id])->save();

        return $group;
    }

    private function seedDefaultCategories(User $user, ExpenseGroup $group): void
    {
        foreach (config('categories.defaults') as $cat) {
            $user->categories()->create([
                ...$cat,
                'expense_group_id' => $group->id,
            ]);
        }
    }

    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'current_expense_group_id' => $user->current_expense_group_id,
            'current_expense_group' => $user->currentExpenseGroup ? [
                'id' => $user->currentExpenseGroup->id,
                'name' => $user->currentExpenseGroup->name,
                'invite_code' => $user->currentExpenseGroup->invite_code,
                'owner_id' => $user->currentExpenseGroup->owner_id,
                'members_count' => $user->currentExpenseGroup->users()->count(),
            ] : null,
            'expense_groups' => $user->expenseGroups->map(fn (ExpenseGroup $group) => [
                'id' => $group->id,
                'name' => $group->name,
                'invite_code' => $group->invite_code,
                'owner_id' => $group->owner_id,
                'owner_name' => $group->owner?->name,
                'is_owner' => $group->owner_id === $user->id,
            ])->values()->all(),
        ];
    }
}
