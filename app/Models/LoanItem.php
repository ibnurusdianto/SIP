<?php

namespace App\Models;

use App\Services\LendingService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LoanItem extends Model
{
    use HasFactory;

    protected $table = 'loan_items';

    protected $fillable = [
        'loan_id',
        'book_id',
        'book_copy_id',
        'status',
        'borrowed_at',
        'due_on',
        'returned_at',
        'daily_fine_rate',
        'processed_by',
        'processed_at',
        'received_by',
    ];

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'datetime',
            'due_on' => 'date',
            'returned_at' => 'datetime',
            'processed_at' => 'datetime',
            'daily_fine_rate' => 'integer',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class, 'loan_id');
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'book_id')->withTrashed();
    }

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function fine(): HasOne
    {
        return $this->hasOne(Fine::class, 'loan_item_id');
    }

    public function getDaysLateAttribute(): int
    {
        return app(LendingService::class)->calculateDaysLate($this);
    }

    public function getCalculatedFineAttribute(): int
    {
        return app(LendingService::class)->calculateFine($this);
    }

    public function getIsOverdueAttribute(): bool
    {
        if ($this->status === 'borrowed') {
            return $this->days_late > 0;
        }

        return false;
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->status === 'returned') {
            return 'Dikembalikan';
        }

        if ($this->status === 'borrowed') {
            return $this->is_overdue ? 'Terlambat' : 'Dipinjam';
        }

        return ucfirst($this->status);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'borrowed');
    }

    public function scopeOverdue(Builder $query, ?string $referenceDate = null): Builder
    {
        $date = $referenceDate ?: Carbon::now('Asia/Jakarta')->toDateString();

        return $query->where('status', 'borrowed')
            ->whereDate('due_on', '<', $date);
    }

    public function scopeReturned(Builder $query): Builder
    {
        return $query->where('status', 'returned');
    }
}
