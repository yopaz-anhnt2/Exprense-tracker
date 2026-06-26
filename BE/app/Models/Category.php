<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['user_id', 'expense_group_id', 'name', 'type', 'icon', 'color'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function expenseGroup()
    {
        return $this->belongsTo(ExpenseGroup::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
