<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FundPlanItem extends Model
{
    protected $fillable = [
        'expense_fund_id',
        'title',
        'plan_date',
        'estimated_amount',
        'note',
        'is_done',
        'sort_order',
    ];

    protected $casts = [
        'plan_date' => 'date',
        'estimated_amount' => 'decimal:2',
        'is_done' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function fund()
    {
        return $this->belongsTo(ExpenseFund::class, 'expense_fund_id');
    }
}
