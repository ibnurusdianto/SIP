<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Fine;
use App\Models\LoanItem;
use App\Models\Member;
use App\Services\LendingService;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __construct(protected LendingService $lendingService) {}

    public function index(): View
    {
        $today = $this->lendingService->getNow()->toDateString();

        $totalJudulBuku = Book::count();
        $totalEksemplar = (int) Book::sum('total_stock');

        $activeBorrowedCount = LoanItem::where('status', 'borrowed')->count();
        $eksemplarTersedia = max(0, $totalEksemplar - $activeBorrowedCount);

        $anggotaAktif = Member::whereHas('user', fn ($q) => $q->where('is_active', true))->count();
        $anggotaNonaktif = Member::whereHas('user', fn ($q) => $q->where('is_active', false))->count();
        $anggotaArsip = Member::onlyTrashed()->count();
        $totalAnggota = $anggotaAktif;

        $peminjamanAktif = $activeBorrowedCount;
        $transaksiSelesai = LoanItem::where('status', 'returned')->count();

        $peminjamanTerlambat = LoanItem::where('status', 'borrowed')
            ->whereDate('due_on', '<', $today)
            ->count();

        $dendaBelumLunasCount = Fine::where('payment_status', 'unpaid')
            ->where('final_amount', '>', 0)
            ->count();
        $totalDendaBelumLunas = (int) Fine::where('payment_status', 'unpaid')
            ->where('final_amount', '>', 0)
            ->sum('final_amount');

        $daftarPeminjaman = LoanItem::with(['book', 'loan.member.user', 'fine'])
            ->orderByDesc('borrowed_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $daftarTerlambat = LoanItem::with(['book', 'loan.member.user'])
            ->where('status', 'borrowed')
            ->whereDate('due_on', '<', $today)
            ->orderBy('due_on', 'asc')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalJudulBuku',
            'totalEksemplar',
            'eksemplarTersedia',
            'totalAnggota',
            'anggotaAktif',
            'anggotaNonaktif',
            'anggotaArsip',
            'peminjamanAktif',
            'transaksiSelesai',
            'peminjamanTerlambat',
            'dendaBelumLunasCount',
            'totalDendaBelumLunas',
            'daftarPeminjaman',
            'daftarTerlambat'
        ));
    }
}
