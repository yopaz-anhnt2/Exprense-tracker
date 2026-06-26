<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $group = $this->currentGroup($request);

        $query = Category::query()
            ->where('expense_group_id', $group->id)
            ->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $group = $this->currentGroup($request);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:income,expense',
            'icon' => 'nullable|string|max:10',
            'color' => 'nullable|string|max:20',
        ]);

        $category = $request->user()->categories()->create([
            ...$data,
            'expense_group_id' => $group->id,
        ]);

        return response()->json($category, 201);
    }

    public function update(Request $request, Category $category)
    {
        $this->authorizeGroupAccess($request, $category);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'type' => 'sometimes|required|in:income,expense',
            'icon' => 'nullable|string|max:10',
            'color' => 'nullable|string|max:20',
        ]);

        $category->update($data);

        return response()->json($category);
    }

    public function destroy(Request $request, Category $category)
    {
        $this->authorizeGroupAccess($request, $category);

        $category->delete();

        return response()->json(['message' => 'Đã xóa danh mục.']);
    }

    private function currentGroup(Request $request)
    {
        $group = $request->user()->currentExpenseGroup;

        abort_unless($group, 422, 'Bạn chưa chọn nhóm sổ thu chi.');

        return $group;
    }

    private function authorizeGroupAccess(Request $request, Category $category): void
    {
        abort_unless(
            $category->expense_group_id === $this->currentGroup($request)->id,
            403,
            'Không có quyền.'
        );
    }
}
