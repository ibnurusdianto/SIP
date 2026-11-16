<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'books';

    protected $fillable = [
        'category_id',
        'book_code',
        'isbn',
        'title',
        'author_name',
        'publisher',
        'publication_year',
        'shelf_location',
        'description',
        'cover_image',
        'total_stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'publication_year' => 'integer',
            'total_stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class, 'book_id');
    }

    public function loanItems(): HasMany
    {
        return $this->hasMany(LoanItem::class, 'book_id');
    }

    public function activeLoanItems(): HasMany
    {
        return $this->loanItems()->where('status', 'borrowed');
    }

    public function getActiveLoansCountAttribute(): int
    {
        if (array_key_exists('active_loans_count', $this->attributes)) {
            return (int) $this->attributes['active_loans_count'];
        }

        if ($this->relationLoaded('loanItems')) {
            return $this->loanItems->where('status', 'borrowed')->count();
        }

        return $this->activeLoanItems()->count();
    }

    public function getAvailableStockAttribute(): int
    {
        $borrowed = $this->active_loans_count;

        return max(0, (int) $this->total_stock - $borrowed);
    }

    public function getCoverUrlAttribute(): string
    {
        if (! empty($this->cover_image) && Storage::disk('public')->exists($this->cover_image)) {
            return Storage::disk('public')->url($this->cover_image);
        }

        return asset('images/book-placeholder.svg');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $term = trim($term);

        return $query->where(function (Builder $q) use ($term): void {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('book_code', 'like', "%{$term}%")
                ->orWhere('isbn', 'like', "%{$term}%")
                ->orWhere('author_name', 'like', "%{$term}%")
                ->orWhere('publisher', 'like', "%{$term}%");
        });
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['availability'])) {
            if ($filters['availability'] === 'available') {
                $query->whereRaw('(total_stock - (SELECT COUNT(*) FROM loan_items WHERE loan_items.book_id = books.id AND loan_items.status = "borrowed")) > 0');
            } elseif ($filters['availability'] === 'unavailable') {
                $query->whereRaw('(total_stock - (SELECT COUNT(*) FROM loan_items WHERE loan_items.book_id = books.id AND loan_items.status = "borrowed")) <= 0');
            }
        }

        return $query;
    }
}
