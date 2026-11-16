<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PurgeMembersAndLoansCommand extends Command
{
    protected $signature = 'library:purge-members-loans {--dry-run : Jalankan simulasi tanpa menghapus data} {--execute : Jalankan penghapusan data secara permanen}';

    protected $description = 'Menghapus seluruh data anggota mahasiswa dan transaksi peminjaman sesuai cakupan terkonfirmasi';

    public function handle(): int
    {
        $isExecute = (bool) $this->option('execute');
        $isDryRun = (bool) $this->option('dry-run') || ! $isExecute;

        $memberUsersQuery = User::where('role', 'member');
        $memberUserIds = $memberUsersQuery->pluck('id')->all();

        $membersQuery = Member::withTrashed()->whereIn('user_id', $memberUserIds);
        $memberIds = $membersQuery->pluck('id')->all();

        $loansQuery = Loan::whereIn('member_id', $memberIds);
        $loanIds = $loansQuery->pluck('id')->all();

        $loanItemsQuery = LoanItem::whereIn('loan_id', $loanIds);
        $loanItemIds = $loanItemsQuery->pluck('id')->all();

        $finesQuery = Fine::whereIn('loan_item_id', $loanItemIds);
        $notificationsQuery = Notification::where(function ($q) use ($loanItemIds, $memberUserIds): void {
            if (! empty($loanItemIds)) {
                $q->whereIn('loan_item_id', $loanItemIds);
            }
            if (! empty($memberUserIds)) {
                $q->orWhereIn('user_id', $memberUserIds);
            }
        });

        $sessionCount = 0;
        if (Schema::hasTable('sessions') && ! empty($memberUserIds)) {
            $sessionCount = DB::table('sessions')->whereIn('user_id', $memberUserIds)->count();
        }

        $activeMembersCount = Member::whereIn('user_id', $memberUserIds)->count();
        $archivedMembersCount = Member::onlyTrashed()->whereIn('user_id', $memberUserIds)->count();
        $loansCount = count($loanIds);
        $loanItemsCount = count($loanItemIds);
        $finesCount = $finesQuery->count();
        $notificationsCount = $notificationsQuery->count();
        $memberUsersCount = count($memberUserIds);

        $memberPhotos = User::where('role', 'member')
            ->whereNotNull('profile_photo_path')
            ->pluck('profile_photo_path')
            ->filter(fn ($path) => ! empty($path) && Storage::disk('public')->exists($path))
            ->values()
            ->all();

        $adminUsersCount = User::where('role', 'admin')->count();
        $booksCount = Book::count();
        $bookCopiesCount = BookCopy::count();
        $categoriesCount = Category::count();

        $this->table(
            ['Entitas', 'Kategori', 'Jumlah Dihapus', 'Status'],
            [
                ['Notifikasi Terkait Peminjaman & Anggota', 'Data Turunan', $notificationsCount, $isDryRun ? 'Siap Dihapus' : 'Dihapus'],
                ['Denda Transaksi (Fines)', 'Data Terkait', $finesCount, $isDryRun ? 'Siap Dihapus' : 'Dihapus'],
                ['Detail Peminjaman (Loan Items)', 'Transaksi', $loanItemsCount, $isDryRun ? 'Siap Dihapus' : 'Dihapus'],
                ['Transaksi Peminjaman (Loans)', 'Transaksi', $loansCount, $isDryRun ? 'Siap Dihapus' : 'Dihapus'],
                ['Sesi Anggota (Sessions)', 'Sesi Aktif', $sessionCount, $isDryRun ? 'Siap Dihapus' : 'Dihapus'],
                ['Profil Anggota Aktif (Members)', 'Master Anggota', $activeMembersCount, $isDryRun ? 'Siap Dihapus' : 'Dihapus'],
                ['Profil Anggota Arsip (Members Trashed)', 'Master Anggota', $archivedMembersCount, $isDryRun ? 'Siap Dihapus' : 'Dihapus'],
                ['Akun Pengguna Anggota (Users role: member)', 'Akun Pengguna', $memberUsersCount, $isDryRun ? 'Siap Dihapus' : 'Dihapus'],
                ['File Foto Profil Anggota', 'Filesystem', count($memberPhotos), $isDryRun ? 'Siap Dihapus' : 'Dihapus'],
            ]
        );

        $this->table(
            ['Entitas yang Dipertahankan', 'Jumlah Record', 'Status'],
            [
                ['Akun Administrator (Users role: admin)', $adminUsersCount, 'Aman Dipertahankan'],
                ['Master Buku (Books)', $booksCount, 'Aman Dipertahankan'],
                ['Eksemplar Buku (Book Copies)', $bookCopiesCount, 'Aman Dipertahankan'],
                ['Kategori Buku (Categories)', $categoriesCount, 'Aman Dipertahankan'],
            ]
        );

        if ($isDryRun) {
            $this->info('Mode Dry-Run selesai. Tidak ada data yang dihapus.');

            return Command::SUCCESS;
        }

        DB::transaction(function () use ($loanItemIds, $loanIds, $memberUserIds, $memberPhotos): void {
            Notification::where(function ($q) use ($loanItemIds, $memberUserIds): void {
                if (! empty($loanItemIds)) {
                    $q->whereIn('loan_item_id', $loanItemIds);
                }
                if (! empty($memberUserIds)) {
                    $q->orWhereIn('user_id', $memberUserIds);
                }
            })->delete();

            if (! empty($loanItemIds)) {
                Fine::whereIn('loan_item_id', $loanItemIds)->delete();
                LoanItem::whereIn('id', $loanItemIds)->delete();
            }

            if (! empty($loanIds)) {
                Loan::whereIn('id', $loanIds)->delete();
            }

            if (Schema::hasTable('sessions') && ! empty($memberUserIds)) {
                DB::table('sessions')->whereIn('user_id', $memberUserIds)->delete();
            }

            if (! empty($memberUserIds)) {
                Member::withTrashed()->whereIn('user_id', $memberUserIds)->forceDelete();
                User::where('role', 'member')->whereIn('id', $memberUserIds)->delete();
            }

            foreach ($memberPhotos as $photoPath) {
                if (Storage::disk('public')->exists($photoPath)) {
                    Storage::disk('public')->delete($photoPath);
                }
            }
        });

        $this->info('Penghapusan data anggota dan transaksi berhasil diselesaikan dalam transaksi database.');

        return Command::SUCCESS;
    }
}
