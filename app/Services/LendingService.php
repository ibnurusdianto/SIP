<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\LendingSetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LendingService
{
    public function getSettings(): LendingSetting
    {
        return LendingSetting::current();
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
            if (! $member) {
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
                $existingCopiesCount = BookCopy::where('book_id', $book->id)->count();
                $copyNumber = str_pad((string) ($existingCopiesCount + 1), 3, '0', STR_PAD_LEFT);
                $inventoryCode = ($book->book_code ?: 'BK'.str_pad((string) $book->id, 4, '0', STR_PAD_LEFT)).'-'.$copyNumber;
                $bookCopy = BookCopy::create([
                    'book_id' => $book->id,
                    'inventory_code' => $inventoryCode,
                    'inventory_status' => 'circulating',
                ]);
            }

            $loan = Loan::create([
                'loan_code' => Loan::generateCode(),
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
}
