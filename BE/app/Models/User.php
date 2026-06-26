<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\BelongsToMany;
use Illuminate\Database\Eloquent\Attributes\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    #[BelongsTo(ExpenseGroup::class, 'current_expense_group_id')]
    public function currentExpenseGroup()
    {
        return $this->belongsTo(ExpenseGroup::class, 'current_expense_group_id');
    }

    #[BelongsToMany(ExpenseGroup::class)]
    public function expenseGroups()
    {
        return $this->belongsToMany(ExpenseGroup::class)->withTimestamps();
    }

    #[HasMany(Category::class)]
    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    #[HasMany(Transaction::class)]
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function expenseGroupNotifications()
    {
        return $this->belongsToMany(ExpenseGroupNotification::class, 'expense_group_notification_user')
            ->withPivot('read_at')
            ->withTimestamps();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
