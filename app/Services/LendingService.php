<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\LendingSetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LendingService
{
    private ?LendingSetting $cachedSettings = null;

    public function getSettings(): LendingSetting
    {
        if ($this->cachedSettings === null) {
            $this->cachedSettings = LendingSetting::current();
        }

        return $this->cachedSettings;
    }

    public function clearSettingsCache(): void
    {
        $this->cachedSettings = null;
    }

    public function getTimezone(): string
    {
        return $this->getSettings()->timezone ?: 'Asia/Jakarta';
    }

    public function getNow(): Carbon
    {
        return Carbon::now($this->getTimezone());
    }

    public function calculateDaysLate(LoanItem $item, ?CarbonInterface $referenceDate = null): int
    {
        if (empty($item->due_on)) {
            return 0;
        }

        $dueOn = Carbon::parse($item->due_on, $this->getTimezone())->startOfDay();

        if ($item->status === 'returned' && ! empty($item->returned_at)) {
            $effectiveDate = Carbon::parse($item->returned_at, $this->getTimezone())->startOfDay();
        } else {
            $effectiveDate = $referenceDate
                ? Carbon::parse($referenceDate, $this->getTimezone())->startOfDay()
                : $this->getNow()->startOfDay();
        }

        if ($effectiveDate->lessThanOrEqualTo($dueOn)) {
            return 0;
        }

        return (int) $dueOn->diffInDays($effectiveDate);
    }

    public function calculateFine(LoanItem $item, ?CarbonInterface $referenceDate = null): int
    {
        if ($item->status === 'returned' && $item->relationLoaded('fine') && $item->fine) {
            return (int) $item->fine->final_amount;
        }

        if ($item->status === 'returned') {
            $fineRecord = Fine::where('loan_item_id', $item->id)->first();
            if ($fineRecord) {
                return (int) $fineRecord->final_amount;
            }
        }

        $daysLate = $this->calculateDaysLate($item, $referenceDate);
        if ($daysLate <= 0) {
            return 0;
        }

        $rate = (int) ($item->daily_fine_rate ?? $this->getSettings()->daily_fine_rate);

        return $daysLate * $rate;
    }

    public function borrowBook(User $user, int $bookId, ?string $notes = null, ?User $processedBy = null): LoanItem
    {
        return DB::transaction(function () use ($user, $bookId, $notes, $processedBy): LoanItem {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
            if (! $lockedUser || ! $lockedUser->is_active) {
                throw new RuntimeException('Akun anggota tidak aktif atau tidak ditemukan.');
            }

            $member = Member::where('user_id', $lockedUser->id)->first();
            if (! $member || $member->trashed()) {
                throw new RuntimeException('Data keanggotaan tidak ditemukan.');
            }

            $settings = $this->getSettings();
            $maxActive = $settings->max_active_loans;
            $durationDays = $settings->loan_duration_days;
            $dailyRate = $settings->daily_fine_rate;

            $activeLoansCount = LoanItem::join('loans', 'loans.id', '=', 'loan_items.loan_id')
                ->where('loans.member_id', $member->id)
                ->where('loan_items.status', 'borrowed')
                ->lockForUpdate()
                ->count();

            if ($activeLoansCount >= $maxActive) {
                throw new RuntimeException("Batas maksimum peminjaman aktif ({$maxActive} buku) telah tercapai.");
            }

            $hasDuplicate = LoanItem::join('loans', 'loans.id', '=', 'loan_items.loan_id')
                ->where('loans.member_id', $member->id)
                ->where('loan_items.book_id', $bookId)
                ->where('loan_items.status', 'borrowed')
                ->exists();

            if ($hasDuplicate) {
                throw new RuntimeException('Anda masih memiliki peminjaman aktif untuk buku ini.');
            }

            $book = Book::where('id', $bookId)->lockForUpdate()->first();
            if (! $book || ! $book->is_active) {
                throw new RuntimeException('Buku tidak tersedia atau sedang dinonaktifkan.');
            }

            $currentBorrowedBookCount = LoanItem::where('book_id', $book->id)
                ->where('status', 'borrowed')
                ->lockForUpdate()
                ->count();

            $availableStock = (int) $book->total_stock - $currentBorrowedBookCount;
            if ($availableStock <= 0) {
                throw new RuntimeException('Stok buku ini sedang habis.');
            }

            $bookCopy = BookCopy::where('book_id', $book->id)
                ->where('inventory_status', 'circulating')
                ->whereNotIn('id', function ($query) {
                    $query->select('book_copy_id')
                        ->from('loan_items')
                        ->where('status', 'borrowed')
                        ->whereNotNull('book_copy_id');
                })
                ->lockForUpdate()
                ->first();

            $now = $this->getNow();
            $dueOn = $now->copy()->addDays($durationDays)->toDateString();

            if (! $bookCopy) {
                $prefix = $book->book_code ?: 'BK'.str_pad((string) $book->id, 4, '0', STR_PAD_LEFT);
                $existingCodes = BookCopy::where('book_id', $book->id)->pluck('inventory_code');
                $maxSequence = 0;

                foreach ($existingCodes as $code) {
                    if (preg_match('/-(\d+)$/', (string) $code, $matches)) {
                        $maxSequence = max($maxSequence, (int) $matches[1]);
                    }
                }

                $nextSeq = max($existingCodes->count(), $maxSequence) + 1;
                $inventoryCode = sprintf('%s-%03d', $prefix, $nextSeq);

                while (BookCopy::where('inventory_code', $inventoryCode)->exists()) {
                    $nextSeq++;
                    $inventoryCode = sprintf('%s-%03d', $prefix, $nextSeq);
                }

                $bookCopy = BookCopy::create([
                    'book_id' => $book->id,
                    'inventory_code' => $inventoryCode,
                    'inventory_status' => 'circulating',
                ]);
            }

            $loan = Loan::create([
                'loan_code' => Loan::generateCode($now),
                'member_id' => $member->id,
                'requested_at' => $now,
                'notes' => $notes,
            ]);

            $loanItem = LoanItem::create([
                'loan_id' => $loan->id,
                'book_id' => $book->id,
                'book_copy_id' => $bookCopy->id,
                'status' => 'borrowed',
                'borrowed_at' => $now,
                'due_on' => $dueOn,
                'daily_fine_rate' => $dailyRate,
                'processed_by' => $processedBy?->id ?? $lockedUser->id,
                'processed_at' => $now,
            ]);

            return $loanItem->load(['loan.member.user', 'book']);
        });
    }

    public function returnBook(int $loanItemId, ?User $receivedBy = null): LoanItem
    {
        return DB::transaction(function () use ($loanItemId, $receivedBy): LoanItem {
            $item = LoanItem::where('id', $loanItemId)->lockForUpdate()->first();

            if (! $item) {
                throw new RuntimeException('Transaksi peminjaman tidak ditemukan.');
            }

            if ($item->status !== 'borrowed') {
                throw new RuntimeException('Hanya peminjaman dengan status aktif (dipinjam) yang dapat diproses pengembaliannya.');
            }

            $now = $this->getNow();
            $item->returned_at = $now;
            $item->status = 'returned';
            $item->received_by = $receivedBy?->id;
            $item->save();

            $finalFine = $this->calculateFine($item);

            Fine::updateOrCreate(
                ['loan_item_id' => $item->id],
                [
                    'final_amount' => $finalFine,
                    'payment_status' => $finalFine > 0 ? 'unpaid' : 'paid',
                    'paid_at' => $finalFine === 0 ? $now : null,
                ]
            );

            return $item->load(['loan.member.user', 'book', 'fine']);
        });
    }

    /**
     * Menandai tagihan denda keterlambatan sebagai lunas dan mengirimkan notifikasi konfirmasi ke anggota.
     */
    public function markFineAsPaid(int $fineId): Fine
    {
        return DB::transaction(function () use ($fineId): Fine {
            $fine = Fine::with(['loanItem.loan.member.user', 'loanItem.book'])
                ->where('id', $fineId)
                ->lockForUpdate()
                ->first();

            if (! $fine) {
                throw new RuntimeException('Data denda tidak ditemukan.');
            }

            if ($fine->payment_status === 'paid') {
                throw new RuntimeException('Denda untuk transaksi ini sudah berstatus lunas.');
            }

            $now = $this->getNow();
            $fine->payment_status = 'paid';
            $fine->paid_at = $now;
            $fine->save();

            $user = $fine->loanItem?->loan?->member?->user;
            if ($user) {
                $bookTitle = $fine->loanItem->book->title ?? 'Buku Perpustakaan';
                $loanCode = $fine->loanItem->loan->loan_code ?? '-';
                $amountFormatted = number_format((int) $fine->final_amount, 0, ',', '.');

                Notification::create([
                    'user_id' => $user->id,
                    'loan_item_id' => $fine->loan_item_id,
                    'type' => 'fine',
                    'title' => 'Konfirmasi Pelunasan Denda Keterlambatan',
                    'message' => "Pembayaran denda sebesar Rp {$amountFormatted} untuk buku '{$bookTitle}' (Kode: {$loanCode}) telah diterima dan dicatat lunas.",
                    'read_at' => null,
                ]);
            }

            return $fine->fresh(['loanItem.loan.member.user', 'loanItem.book']);
        });
    }

    /**
     * Memeriksa peminjaman aktif yang melewati jatuh tempo dan membuat notifikasi tanpa duplikasi.
     *
     * @return array{overdue_count: int, notifications_created: int}
     */
    public function sendOverdueNotifications(): array
    {
        $today = $this->getNow()->toDateString();

        $overdueCount = 0;
        $notificationsCreated = 0;

        LoanItem::with(['loan.member.user', 'book'])
            ->where('status', 'borrowed')
            ->whereDate('due_on', '<', $today)
            ->orderBy('id')
            ->chunkById(100, function ($items) use (&$overdueCount, &$notificationsCreated): void {
                foreach ($items as $loanItem) {
                    $overdueCount++;

                    $user = $loanItem->loan->member->user ?? null;
                    if (! $user) {
                        continue;
                    }

                    $alreadyNotified = Notification::where('user_id', $user->id)
                        ->where('loan_item_id', $loanItem->id)
                        ->where('type', 'overdue')
                        ->exists();

                    if ($alreadyNotified) {
                        continue;
                    }

                    $daysLate = $this->calculateDaysLate($loanItem);
                    $fine = $this->calculateFine($loanItem);
                    $fineFormatted = number_format($fine, 0, ',', '.');
                    $dueOnFormatted = $loanItem->due_on ? $loanItem->due_on->format('d/m/Y') : '—';
                    $bookTitle = $loanItem->book->title ?? 'Buku Perpustakaan';
                    $loanCode = $loanItem->loan->loan_code ?? '-';

                    Notification::create([
                        'user_id' => $user->id,
                        'loan_item_id' => $loanItem->id,
                        'type' => 'overdue',
                        'title' => 'Peringatan Keterlambatan Pengembalian Buku',
                        'message' => "Peminjaman buku '{$bookTitle}' (Kode: {$loanCode}) telah melewati batas waktu pengembalian ({$dueOnFormatted}). Keterlambatan: {$daysLate} hari. Estimasi denda saat ini: Rp {$fineFormatted}. Mohon segera kembalikan buku ke perpustakaan.",
                        'read_at' => null,
                    ]);

                    $notificationsCreated++;
                }
            });

        return [
            'overdue_count' => $overdueCount,
            'notifications_created' => $notificationsCreated,
        ];
    }
}
