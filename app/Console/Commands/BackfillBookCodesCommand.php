<?php

namespace App\Console\Commands;

use App\Models\Book;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillBookCodesCommand extends Command
{
    /**
     * Nama dan opsi perintah Artisan.
     *
     * @var string
     */
    protected $signature = 'books:backfill-codes {--dry-run : Simulasikan pengisian kode tanpa menyimpan ke database}';

    /**
     * Deskripsi singkat perintah Artisan.
     *
     * @var string
     */
    protected $description = 'Mengisi book_code yang kosong pada data buku lama tanpa mengubah kode yang sudah ada atau dipakai transaksi';

    /**
     * Menjalankan pengisian kode buku kosong satu kali.
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        $booksWithoutCode = Book::withTrashed()
            ->where(function ($query): void {
                $query->whereNull('book_code')
                    ->orWhere('book_code', '');
            })
            ->orderBy('id')
            ->get();

        if ($booksWithoutCode->isEmpty()) {
            $this->info('Semua data buku sudah memiliki book_code. Tidak ada perubahan.');

            return self::SUCCESS;
        }

        $rows = [];
        $updatedCount = 0;

        DB::transaction(function () use ($booksWithoutCode, $isDryRun, &$rows, &$updatedCount): void {
            $simulatedMaxPerYear = [];

            foreach ($booksWithoutCode as $book) {
                // Pastikan kode yang sudah terisi atau memiliki nilai tidak pernah diubah.
                if (! blank($book->book_code)) {
                    continue;
                }

                $year = $book->created_at
                    ? Carbon::parse($book->created_at)->timezone('Asia/Jakarta')->year
                    : Carbon::now('Asia/Jakarta')->year;

                if ($isDryRun) {
                    if (! isset($simulatedMaxPerYear[$year])) {
                        $baseCode = Book::generateKode($year);
                        $baseSeq = (int) substr($baseCode, strrpos($baseCode, '-') + 1);
                        $simulatedMaxPerYear[$year] = $baseSeq - 1;
                    }

                    $simulatedMaxPerYear[$year]++;
                    $newCode = sprintf('BK-%d-%05d', $year, $simulatedMaxPerYear[$year]);
                } else {
                    $newCode = Book::generateKode($year);
                    Book::withTrashed()
                        ->where('id', $book->id)
                        ->update(['book_code' => $newCode]);
                    $updatedCount++;
                }

                $rows[] = [
                    $book->id,
                    $book->title,
                    $book->loanItems()->exists() ? 'Ada riwayat pinjam' : 'Belum pernah dipinjam',
                    $newCode,
                    $isDryRun ? 'Simulasi (Dry-Run)' : 'Tersimpan',
                ];
            }
        });

        $this->table(['ID', 'Judul Buku', 'Status Transaksi', 'Kode Baru', 'Hasil'], $rows);

        if ($isDryRun) {
            $this->warn('Mode dry-run aktif: tidak ada data yang diubah di database.');
        } else {
            $this->info("Berhasil mengisi {$updatedCount} kode buku kosong. Kode buku lain tetap dipertahankan.");
        }

        return self::SUCCESS;
    }
}
