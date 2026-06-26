<?php

namespace App\Http\Controllers;

use App\Models\ExpenseFund;
use App\Models\ExpenseGroup;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ExpenseFundController extends Controller
{
    public function index(Request $request)
    {
        $group = $this->currentGroup($request);

        $funds = ExpenseFund::where('expense_group_id', $group->id)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get()
            ->map(fn (ExpenseFund $fund) => $this->serialize($fund));

        return response()->json(['funds' => $funds]);
    }

    public function store(Request $request)
    {
        $group = $this->currentGroup($request);
        $data = $this->validateData($request);

        $fund = ExpenseFund::create([
            ...$data,
            'expense_group_id' => $group->id,
            'type' => 'purpose',
            'is_default' => false,
        ]);

        return response()->json($this->serialize($fund), 201);
    }

    public function update(Request $request, ExpenseFund $fund)
    {
        $this->authorizeFund($request, $fund);
        $data = $this->validateData($request, true);

        // Quỹ mặc định chỉ đổi được tên, không nhận mục tiêu.
        if ($fund->is_default) {
            unset($data['target_amount'], $data['due_date']);
        }

        $fund->update($data);

        return response()->json($this->serialize($fund->fresh()));
    }

    public function destroy(Request $request, ExpenseFund $fund)
    {
        $this->authorizeFund($request, $fund);

        abort_if($fund->is_default, 422, 'Không thể xóa quỹ chi tiêu hằng ngày mặc định.');

        $fund->delete(); // giao dịch trong quỹ bị xóa theo (cascade)

        return response()->json(['message' => 'Đã xóa quỹ.']);
    }

    private function validateData(Request $request, bool $partial = false): array
    {
        $rule = $partial ? 'sometimes|required' : 'required';

        return $request->validate([
            'name' => "$rule|string|max:120",
            'target_amount' => 'nullable|numeric|min:1|max:100000000000',
            'due_date' => 'nullable|date',
        ]);
    }

    private function serialize(ExpenseFund $fund): array
    {
        $balance = $this->fundBalance($fund->id);
        $target = $fund->target_amount !== null ? (float) $fund->target_amount : null;
        $due = $fund->due_date;
        $daysLeft = $due ? (int) Carbon::today()->diffInDays($due->copy()->startOfDay(), false) : null;

        $data = [
            'id' => $fund->id,
            'name' => $fund->name,
            'type' => $fund->type,
            'is_default' => $fund->is_default,
            'target_amount' => $target,
            'due_date' => $due?->format('Y-m-d'),
            'balance' => $balance,
            'is_negative' => $balance < 0,
        ];

        if ($target !== null) {
            $data += [
                'remaining' => $target - $balance, // >0 còn thiếu, <=0 đã đủ/dư
                'reached' => $balance >= $target,
                'percent' => $target > 0 ? min(100, max(0, (int) round($balance / $target * 100))) : 0,
                'days_left' => $daysLeft,
                'overdue' => $due ? $due->startOfDay()->lt(Carbon::today()) : false,
            ];
        }

        return $data;
    }

    private function fundBalance(int $fundId): float
    {
        $income = (float) Transaction::where('expense_fund_id', $fundId)->where('type', 'income')->sum('amount');
        $expense = (float) Transaction::where('expense_fund_id', $fundId)->where('type', 'expense')->sum('amount');

        return $income - $expense;
    }

    private function currentGroup(Request $request): ExpenseGroup
    {
        $group = $request->user()->currentExpenseGroup;

        abort_unless($group, 422, 'Bạn chưa chọn nhóm sổ thu chi.');

        return $group;
    }

    private function authorizeFund(Request $request, ExpenseFund $fund): void
    {
        abort_unless($fund->expense_group_id === $this->currentGroup($request)->id, 403, 'Không có quyền.');
    }
}
