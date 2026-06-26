<?php

namespace App\Http\Controllers;

use App\Models\ExpenseGroup;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $group = $this->currentGroup($request);

        $query = Transaction::query()
            ->where('expense_group_id', $group->id)
            ->with(['category', 'user:id,name'])
            ->latest('date')
            ->latest('id');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('month')) {
            // month format: YYYY-MM
            [$year, $month] = explode('-', $request->month);
            $query->whereYear('date', $year)->whereMonth('date', $month);
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $group = $this->currentGroup($request);
        $data = $this->validateData($request);

        $transaction = $request->user()->transactions()->create([
            ...$data,
            'expense_group_id' => $group->id,
        ]);

        return response()->json($transaction->load(['category', 'user:id,name']), 201);
    }

    public function update(Request $request, Transaction $transaction)
    {
        $this->authorizeEditor($request, $transaction);

        $data = $this->validateData($request, true);

        $transaction->update($data);

        return response()->json($transaction->load(['category', 'user:id,name']));
    }

    public function destroy(Request $request, Transaction $transaction)
    {
        $this->authorizeEditor($request, $transaction);

        $transaction->delete();

        return response()->json(['message' => 'Đã xóa giao dịch.']);
    }

    /**
     * Thống kê theo tháng: tổng thu, tổng chi, số dư và chi tiết theo danh mục.
     */
    public function statistics(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        [$year, $m] = explode('-', $month);
        $group = $this->currentGroup($request);

        $transactions = Transaction::query()
            ->with('category')
            ->where('expense_group_id', $group->id)
            ->whereYear('date', $year)
            ->whereMonth('date', $m)
            ->get();

        $income = $transactions->where('type', 'income')->sum('amount');
        $expense = $transactions->where('type', 'expense')->sum('amount');

        $byCategory = $transactions->groupBy('category_id')->map(function ($items) {
            $category = $items->first()->category;

            return [
                'category_id' => $category?->id,
                'name' => $category?->name ?? 'Khác',
                'icon' => $category?->icon ?? '❓',
                'color' => $category?->color ?? '#94a3b8',
                'type' => $items->first()->type,
                'total' => (float) $items->sum('amount'),
                'count' => $items->count(),
            ];
        })->values();

        return response()->json([
            'month' => $month,
            'income' => (float) $income,
            'expense' => (float) $expense,
            'balance' => (float) ($income - $expense),
            'by_category' => $byCategory,
            'count' => $transactions->count(),
        ]);
    }

    private function validateData(Request $request, bool $partial = false): array
    {
        $rule = $partial ? 'sometimes|required' : 'required';
        $group = $this->currentGroup($request);

        return $request->validate([
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where(
                    fn ($query) => $query->where('expense_group_id', $group->id)
                ),
            ],
            'type' => "$rule|in:income,expense",
            'amount' => "$rule|numeric|min:0",
            'note' => 'nullable|string|max:255',
            'date' => "$rule|date",
        ]);
    }

    private function currentGroup(Request $request): ExpenseGroup
    {
        $group = $request->user()->currentExpenseGroup;

        abort_unless($group, 422, 'Bạn chưa chọn nhóm sổ thu chi.');

        return $group;
    }

    private function authorizeEditor(Request $request, Transaction $transaction): void
    {
        $group = $this->currentGroup($request);

        abort_unless($transaction->expense_group_id === $group->id, 403, 'Không có quyền.');
    }
}
