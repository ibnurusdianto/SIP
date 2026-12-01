<?php

namespace App\Console\Commands;

use App\Services\LendingService;
use Illuminate\Console\Command;

class CheckOverdueLoansCommand extends Command
{
    protected $signature = 'library:check-overdue';

    protected $description = 'Periksa peminjaman aktif yang melewati batas tanggal jatuh tempo dan kirimkan notifikasi keterlambatan';

    public function handle(LendingService $lendingService): int
    {
        $result = $lendingService->sendOverdueNotifications();

        $this->info("Menemukan {$result['overdue_count']} peminjaman aktif yang telah melewati batas jatuh tempo.");
        $this->info("Berhasil membuat {$result['notifications_created']} notifikasi keterlambatan baru tanpa duplikasi.");

        return Command::SUCCESS;
    }
}
