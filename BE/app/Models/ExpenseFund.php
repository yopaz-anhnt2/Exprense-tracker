<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseFund extends Model
{
    protected $fillable = [
        'expense_group_id',
        'name',
        'type',
        'target_amount',
        'due_date',
        'is_default',
    ];

    protected $casts = [
        'target_amount' => 'decimal:2',
        'due_date' => 'date',
        'is_default' => 'boolean',
    ];

    public function expenseGroup()
    {
        return $this->belongsTo(ExpenseGroup::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function planItems()
    {
        return $this->hasMany(FundPlanItem::class);
    }
}
