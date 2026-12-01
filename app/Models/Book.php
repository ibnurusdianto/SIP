<?php

namespace App\Models;

use App\Services\LendingService;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    private ?string $checkedCoverPath = null;

    private bool $checkedCoverExists = false;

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

    protected static function booted(): void
    {
        static::creating(function (Book $book): void {
            if (blank($book->book_code)) {
                $book->book_code = static::generateKode();
            }
        });
    }

    /**
     * Menghasilkan kode buku otomatis berformat BK-{TAHUN}-{5 digit urut} yang reset per tahun.
     * Menggunakan transaksi dan lockForUpdate serta withTrashed agar kode lama tidak pernah dipakai ulang.
     */
    public static function generateKode(?int $year = null): string
    {
        $targetYear = $year ?? app(LendingService::class)->getNow()->year;
        $prefix = sprintf('BK-%d-', $targetYear);

        return DB::transaction(function () use ($targetYear, $prefix): string {
            // Kunci baris terakhir agar pembuatan baris pertama pada tahun baru tetap terurut aman.
            static::withTrashed()
                ->orderByDesc('id')
                ->limit(1)
                ->lockForUpdate()
                ->value('id');

            $existingCodes = static::withTrashed()
                ->where('book_code', 'like', $prefix.'%')
                ->lockForUpdate()
                ->pluck('book_code');

            $maxSequence = 0;
            $pattern = sprintf('/^BK-%d-(\d+)$/', $targetYear);

            foreach ($existingCodes as $code) {
                if (preg_match($pattern, (string) $code, $matches)) {
                    $maxSequence = max($maxSequence, (int) $matches[1]);
                }
            }

            return sprintf('%s%05d', $prefix, $maxSequence + 1);
        });
    }

    /**
     * Membuat data buku baru dengan kode otomatis dan mekanisme retry jika terjadi bentrok indeks unik.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function createWithGeneratedCode(array $attributes, ?Closure $afterCreate = null, int $maxAttempts = 5): self
    {
        unset($attributes['book_code']);

        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                return DB::transaction(function () use ($attributes, $afterCreate): self {
                    $book = static::create($attributes);

                    if ($afterCreate !== null) {
                        $afterCreate($book);
                    }

                    return $book;
                });
            } catch (UniqueConstraintViolationException|QueryException $exception) {
                if (! static::isBookCodeUniqueViolation($exception) || $attempt >= $maxAttempts) {
                    throw $exception;
                }
            }
        }
    }

    private static function isBookCodeUniqueViolation(QueryException $exception): bool
    {
        if (! $exception instanceof UniqueConstraintViolationException && $exception->getCode() !== '23000') {
            return false;
        }

        return str_contains($exception->getMessage(), 'book_code');
    }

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
        if (! empty($this->cover_image)) {
            if ($this->checkedCoverPath !== $this->cover_image) {
                $this->checkedCoverPath = $this->cover_image;
                $this->checkedCoverExists = Storage::disk('public')->exists($this->cover_image);
            }

            if ($this->checkedCoverExists) {
                return Storage::disk('public')->url($this->cover_image);
            }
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
