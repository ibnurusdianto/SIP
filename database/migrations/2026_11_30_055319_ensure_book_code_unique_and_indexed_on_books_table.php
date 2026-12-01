<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Memastikan kolom book_code pada tabel books bertipe string(50), wajib diisi, unik, dan terindeks.
     */
    public function up(): void
    {
        if (! Schema::hasTable('books')) {
            return;
        }

        if (! Schema::hasColumn('books', 'book_code')) {
            Schema::table('books', function (Blueprint $table): void {
                $table->string('book_code', 50)->nullable()->after('category_id');
            });
        }

        $this->backfillEmptyBookCodes();

        $indexes = Schema::getIndexes('books');
        $hasUniqueBookCode = collect($indexes)->contains(
            fn (array $index): bool => ($index['unique'] ?? false) && $index['columns'] === ['book_code']
        );

        Schema::table('books', function (Blueprint $table) use ($hasUniqueBookCode): void {
            $table->string('book_code', 50)->nullable(false)->change();

            if (! $hasUniqueBookCode) {
                $table->unique('book_code', 'uq_books_book_code');
            }
        });
    }

    /**
     * Menghapus indeks unik yang ditambahkan oleh migration ini jika ada.
     */
    public function down(): void
    {
        if (! Schema::hasTable('books')) {
            return;
        }

        $indexes = Schema::getIndexes('books');
        $hasNamedUnique = collect($indexes)->contains(
            fn (array $index): bool => $index['name'] === 'uq_books_book_code'
        );

        if ($hasNamedUnique) {
            Schema::table('books', function (Blueprint $table): void {
                $table->dropUnique('uq_books_book_code');
            });
        }
    }

    /**
     * Mengisi book_code yang masih NULL atau kosong sebelum constraint unique dipasang.
     */
    private function backfillEmptyBookCodes(): void
    {
        $emptyBooks = DB::table('books')
            ->where(function ($query): void {
                $query->whereNull('book_code')
                    ->orWhere('book_code', '');
            })
            ->orderBy('id')
            ->get(['id', 'created_at']);

        if ($emptyBooks->isEmpty()) {
            return;
        }

        $existingCodes = DB::table('books')
            ->whereNotNull('book_code')
            ->where('book_code', '!=', '')
            ->pluck('book_code');

        $maxPerYear = [];
        foreach ($existingCodes as $code) {
            if (preg_match('/^BK-(\d{4})-(\d+)$/', (string) $code, $matches)) {
                $year = (int) $matches[1];
                $seq = (int) $matches[2];
                $maxPerYear[$year] = max($maxPerYear[$year] ?? 0, $seq);
            }
        }

        foreach ($emptyBooks as $book) {
            $year = $book->created_at
                ? Carbon::parse($book->created_at)->timezone('Asia/Jakarta')->year
                : Carbon::now('Asia/Jakarta')->year;

            $nextSeq = ($maxPerYear[$year] ?? 0) + 1;
            $maxPerYear[$year] = $nextSeq;

            DB::table('books')
                ->where('id', $book->id)
                ->update([
                    'book_code' => sprintf('BK-%d-%05d', $year, $nextSeq),
                ]);
        }
    }
};
