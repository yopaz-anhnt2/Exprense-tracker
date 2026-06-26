<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ExpenseGroup extends Model
{
    protected $fillable = ['name', 'invite_code', 'owner_id'];

    protected static function booted(): void
    {
        static::creating(function (ExpenseGroup $group) {
            if (! $group->invite_code) {
                $group->invite_code = static::generateInviteCode();
            }
        });

        // Mỗi nhóm mới luôn có sẵn quỹ "Chi tiêu hằng ngày" mặc định.
        static::created(function (ExpenseGroup $group) {
            $group->funds()->create([
                'name' => 'Chi tiêu hằng ngày',
                'type' => 'daily',
                'is_default' => true,
            ]);
        });
    }

    public static function generateInviteCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (static::query()->where('invite_code', $code)->exists());

        return $code;
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function funds()
    {
        return $this->hasMany(ExpenseFund::class);
    }

    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function notifications()
    {
        return $this->hasMany(ExpenseGroupNotification::class);
    }
}
