<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fine extends Model
{
    use HasFactory;

    protected $table = 'fines';

    protected $fillable = [
        'loan_item_id',
        'final_amount',
        'payment_status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'final_amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function loanItem(): BelongsTo
    {
        return $this->belongsTo(LoanItem::class, 'loan_item_id');
    }
}
