<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'members';

    protected $fillable = [
        'user_id',
        'membership_number',
        'student_number',
        'study_program',
        'phone_number',
        'address',
        'joined_on',
    ];

    protected function casts(): array
    {
        return [
            'joined_on' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'member_id');
    }

    public function loanItems(): HasManyThrough
    {
        return $this->hasManyThrough(LoanItem::class, Loan::class, 'member_id', 'loan_id');
    }

    public function activeLoanItems(): HasManyThrough
    {
        return $this->loanItems()->where('loan_items.status', 'borrowed');
    }

    public function getActiveLoansCountAttribute(): int
    {
        if (array_key_exists('active_loans_count', $this->attributes)) {
            return (int) $this->attributes['active_loans_count'];
        }

        if ($this->relationLoaded('loans')) {
            return (int) $this->loans->sum(function ($loan) {
                if ($loan->relationLoaded('items')) {
                    return $loan->items->where('status', 'borrowed')->count();
                }

                return $loan->items()->where('status', 'borrowed')->count();
            });
        }

        return $this->activeLoanItems()->count();
    }
}
