<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseGroupNotification extends Model
{
    protected $fillable = [
        'expense_group_id',
        'actor_user_id',
        'type',
        'title',
        'message',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function expenseGroup()
    {
        return $this->belongsTo(ExpenseGroup::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function recipients()
    {
        return $this->belongsToMany(User::class, 'expense_group_notification_user')
            ->withPivot('read_at')
            ->withTimestamps();
    }
}
