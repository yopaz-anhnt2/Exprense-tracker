<?php

namespace App\Http\Controllers;

use App\Models\ExpenseFund;
use App\Models\ExpenseGroup;
use App\Models\Transaction;
use App\Services\ExpenseGroupNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    public function __construct(private readonly ExpenseGroupNotificationService $notificationService)
    {
    }

    public function index(Request $request)
    {
        $group = $this->currentGroup($request);
        $fund = $this->resolveFund($request, $group);

        $query = Transaction::query()
            ->where('expense_fund_id', $fund->id)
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
        $fund = $this->resolveFund($request, $group);
        $data = $this->validateData($request);

        $transaction = $request->user()->transactions()->create([
            ...$data,
            'expense_group_id' => $group->id,
            'expense_fund_id' => $fund->id,
        ]);

        $this->notificationService->notifyTransactionCreated(
            $group,
            $request->user(),
            $transaction->loadMissing('category')
        );

        return response()->json($transaction->load(['category', 'user:id,name']), 201);
    }

    public function update(Request $request, Transaction $transaction)
    {
        $this->authorizeEditor($request, $transaction);

        $data = $this->validateData($request, true);
        $changes = [];

        foreach ($data as $field => $value) {
            if ($transaction->{$field} != $value) {
                $changes[$field] = [
                    'from' => $transaction->{$field},
                    'to' => $value,
                ];
            }
        }

        $transaction->update($data);

        if ($changes !== []) {
            $this->notificationService->notifyTransactionUpdated(
                $this->currentGroup($request),
                $request->user(),
                $transaction->fresh()->loadMissing('category'),
                $changes
            );
        }

        return response()->json($transaction->load(['category', 'user:id,name']));
    }

    public function destroy(Request $request, Transaction $transaction)
    {
        $this->authorizeEditor($request, $transaction);
        $group = $this->currentGroup($request);
        $snapshot = [
            'transaction_id' => $transaction->id,
            'type' => $transaction->type,
            'amount' => (float) $transaction->amount,
            'note' => $transaction->note,
            'date' => $transaction->date?->format('Y-m-d'),
            'category_id' => $transaction->category_id,
            'expense_group_id' => $transaction->expense_group_id,
        ];

        $transaction->delete();

        $this->notificationService->notifyTransactionDeleted($group, $request->user(), $snapshot);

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
        $fund = $this->resolveFund($request, $group);

        $transactions = Transaction::query()
            ->with('category')
            ->where('expense_fund_id', $fund->id)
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

    /**
     * Xu hướng thu/chi theo nhiều tháng (mặc định 6 tháng) của quỹ đang chọn.
     */
    public function trend(Request $request)
    {
        $group = $this->currentGroup($request);
        $fund = $this->resolveFund($request, $group);
        $months = max(3, min((int) $request->integer('months', 6), 12));

        $end = $request->filled('month')
            ? Carbon::createFromFormat('Y-m', $request->input('month'))->startOfMonth()
            : now()->startOfMonth();
        $start = $end->copy()->subMonths($months - 1);

        $buckets = [];
        for ($i = 0; $i < $months; $i++) {
            $ym = $start->copy()->addMonths($i)->format('Y-m');
            $buckets[$ym] = ['month' => $ym, 'income' => 0.0, 'expense' => 0.0];
        }

        $transactions = Transaction::query()
            ->where('expense_fund_id', $fund->id)
            ->whereBetween('date', [
                $start->format('Y-m-d'),
                $end->copy()->endOfMonth()->format('Y-m-d'),
            ])
            ->get(['type', 'amount', 'date']);

        foreach ($transactions as $t) {
            $ym = $t->date->format('Y-m');
            if (isset($buckets[$ym])) {
                $buckets[$ym][$t->type] += (float) $t->amount;
            }
        }

        $points = array_map(function ($b) {
            $b['balance'] = $b['income'] - $b['expense'];

            return $b;
        }, array_values($buckets));

        return response()->json(['months' => $points]);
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
            'amount' => "$rule|numeric|min:0|max:10000000000",
            'note' => 'nullable|string|max:255',
            'date' => "$rule|date",
        ], [
            'amount.max' => 'Số tiền không được vượt quá 10 tỉ (10.000.000.000 ₫).',
        ]);
    }

    private function currentGroup(Request $request): ExpenseGroup
    {
        $group = $request->user()->currentExpenseGroup;

        abort_unless($group, 422, 'Bạn chưa chọn nhóm sổ thu chi.');

        return $group;
    }

    /**
     * Quỹ đang thao tác: theo fund_id nếu có, mặc định là quỹ "Chi tiêu hằng ngày".
     */
    private function resolveFund(Request $request, ExpenseGroup $group): ExpenseFund
    {
        $fundId = $request->integer('fund_id');

        if ($fundId) {
            $fund = ExpenseFund::where('expense_group_id', $group->id)->find($fundId);
            abort_unless($fund, 422, 'Quỹ không hợp lệ.');

            return $fund;
        }

        return $group->funds()->where('is_default', true)->firstOrFail();
    }

    private function authorizeEditor(Request $request, Transaction $transaction): void
    {
        $group = $this->currentGroup($request);

        abort_unless($transaction->expense_group_id === $group->id, 403, 'Không có quyền.');
    }
}
