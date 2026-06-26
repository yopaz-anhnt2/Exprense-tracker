<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = ['user_id', 'expense_group_id', 'expense_fund_id', 'category_id', 'type', 'amount', 'note', 'date'];

    protected $casts = [
        'amount' => 'decimal:2',
        'date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function expenseGroup()
    {
        return $this->belongsTo(ExpenseGroup::class);
    }

    public function fund()
    {
        return $this->belongsTo(ExpenseFund::class, 'expense_fund_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
