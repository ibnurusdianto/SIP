<?php

namespace App\Console\Commands;

use App\Models\LoanItem;
use App\Models\Notification;
use App\Services\LendingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CheckOverdueLoansCommand extends Command
{
    protected $signature = 'library:check-overdue';

    protected $description = 'Periksa peminjaman aktif yang melewati batas tanggal jatuh tempo dan kirimkan notifikasi keterlambatan';

    public function handle(LendingService $lendingService): int
    {
        $today = $lendingService->getNow()->toDateString();

        $overdueLoans = LoanItem::with(['loan.member.user', 'book'])
            ->where('status', 'borrowed')
            ->whereDate('due_on', '<', $today)
            ->get();

        $this->info("Menemukan {$overdueLoans->count()} peminjaman aktif yang telah melewati batas jatuh tempo.");

        $notificationsCreated = 0;

        foreach ($overdueLoans as $loanItem) {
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

            $daysLate = $lendingService->calculateDaysLate($loanItem);
            $fine = $lendingService->calculateFine($loanItem);
            $fineFormatted = number_format($fine, 0, ',', '.');
            $dueOnFormatted = $loanItem->due_on ? $loanItem->due_on->format('d/m/Y') : '—';

            Notification::create([
                'user_id' => $user->id,
                'loan_item_id' => $loanItem->id,
                'type' => 'overdue',
                'title' => 'Peringatan Keterlambatan Pengembalian Buku',
                'message' => "Peminjaman buku '{$loanItem->book->title}' (Kode: {$loanItem->loan->loan_code}) telah melewati batas waktu pengembalian ({$dueOnFormatted}). Keterlambatan: {$daysLate} hari. Estimasi denda saat ini: Rp {$fineFormatted}. Mohon segera kembalikan buku ke perpustakaan.",
                'read_at' => null,
            ]);

            $notificationsCreated++;
        }

        $this->info("Berhasil membuat {$notificationsCreated} notifikasi keterlambatan baru tanpa duplikasi.");

        return Command::SUCCESS;
    }
}
