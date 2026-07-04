<?php

namespace App\Http\Controllers;

use App\Models\ExpenseFund;
use App\Models\ExpenseGroup;
use App\Models\FundPlanItem;
use Illuminate\Http\Request;

class FundPlanController extends Controller
{
    public function index(Request $request, ExpenseFund $fund)
    {
        $this->authorizeFund($request, $fund);

        return response()->json($this->payload($fund));
    }

    public function store(Request $request, ExpenseFund $fund)
    {
        $this->authorizeFund($request, $fund);
        $data = $this->validateData($request);

        $fund->planItems()->create($data);

        return response()->json($this->payload($fund), 201);
    }

    public function update(Request $request, ExpenseFund $fund, FundPlanItem $item)
    {
        $this->authorizeFund($request, $fund);
        $this->authorizeItem($fund, $item);
        $data = $this->validateData($request, true);

        $item->update($data);

        return response()->json($this->payload($fund));
    }

    public function destroy(Request $request, ExpenseFund $fund, FundPlanItem $item)
    {
        $this->authorizeFund($request, $fund);
        $this->authorizeItem($fund, $item);

        $item->delete();

        return response()->json($this->payload($fund));
    }

    private function validateData(Request $request, bool $partial = false): array
    {
        $rule = $partial ? 'sometimes|required' : 'required';

        return $request->validate([
            'title' => "$rule|string|max:160",
            'plan_date' => 'nullable|date',
            'estimated_amount' => 'nullable|numeric|min:0|max:100000000000',
            'note' => 'nullable|string|max:1000',
            'is_done' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);
    }

    private function payload(ExpenseFund $fund): array
    {
        $items = $fund->planItems()
            ->orderByRaw('plan_date is null')      // ngày cụ thể lên trước, chưa có ngày xuống cuối
            ->orderBy('plan_date')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (FundPlanItem $item) => $this->serialize($item));

        $totalEstimated = (float) $fund->planItems()->sum('estimated_amount');
        $target = $fund->target_amount !== null ? (float) $fund->target_amount : null;

        $summary = [
            'total_estimated' => $totalEstimated,
            'target_amount' => $target,
            'count' => $items->count(),
            'done_count' => $items->where('is_done', true)->count(),
        ];

        if ($target !== null) {
            $summary += [
                'remaining' => $target - $totalEstimated, // >0 còn dư ngân sách, <0 vượt dự kiến
                'over_budget' => $totalEstimated > $target,
                'percent' => $target > 0 ? (int) round($totalEstimated / $target * 100) : 0,
            ];
        }

        return [
            'items' => $items,
            'summary' => $summary,
        ];
    }

    private function serialize(FundPlanItem $item): array
    {
        return [
            'id' => $item->id,
            'title' => $item->title,
            'plan_date' => $item->plan_date?->format('Y-m-d'),
            'estimated_amount' => $item->estimated_amount !== null ? (float) $item->estimated_amount : null,
            'note' => $item->note,
            'is_done' => $item->is_done,
            'sort_order' => $item->sort_order,
        ];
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

    private function authorizeItem(ExpenseFund $fund, FundPlanItem $item): void
    {
        abort_unless($item->expense_fund_id === $fund->id, 404, 'Không tìm thấy mục kế hoạch.');
    }
}
