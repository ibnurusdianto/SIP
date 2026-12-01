<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoanItem;
use App\Models\Member;
use App\Services\LendingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(protected LendingService $lendingService) {}

    protected function validateFilters(Request $request): void
    {
        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'member_id' => ['nullable', 'exists:members,id'],
            'status' => ['nullable', 'in:all,borrowed,returned,overdue'],
        ], [
            'end_date.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
        ]);
    }

    protected function buildQuery(Request $request): Builder
    {
        $query = LoanItem::with(['loan.member.user', 'book', 'fine']);

        if ($request->filled('start_date')) {
            $query->whereDate('borrowed_at', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('borrowed_at', '<=', $request->input('end_date'));
        }

        if ($request->filled('member_id')) {
            $query->whereHas('loan', fn ($q) => $q->where('member_id', $request->input('member_id')));
        }

        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'borrowed') {
                $query->where('status', 'borrowed');
            } elseif ($status === 'returned') {
                $query->where('status', 'returned');
            } elseif ($status === 'overdue') {
                $query->overdue();
            }
        }

        return $query;
    }

    public function index(Request $request): View|RedirectResponse
    {
        $this->validateFilters($request);

        $members = Member::withTrashed()->with('user')->orderBy('student_number')->get();
        $perPage = $this->determinePerPage($request, 15, [10, 15, 25, 50]);

        $query = $this->buildQuery($request);

        $reportItems = (clone $query)->latest('id')->paginate($perPage)->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $reportItems)) {
            return $redirect;
        }

        $totalTransactions = (clone $query)->count();

        $totalFinalFine = (int) (clone $query)
            ->where('loan_items.status', 'returned')
            ->leftJoin('fines', 'fines.loan_item_id', '=', 'loan_items.id')
            ->sum('fines.final_amount');

        $totalOngoingEstimatedFine = 0;
        (clone $query)
            ->where('loan_items.status', 'borrowed')
            ->overdue()
            ->select(['loan_items.id', 'loan_items.due_on', 'loan_items.daily_fine_rate', 'loan_items.status'])
            ->orderBy('loan_items.id')
            ->chunk(200, function ($items) use (&$totalOngoingEstimatedFine): void {
                foreach ($items as $item) {
                    $totalOngoingEstimatedFine += (int) $item->calculated_fine;
                }
            });

        return view('admin.reports.index', compact(
            'members',
            'reportItems',
            'totalTransactions',
            'totalFinalFine',
            'totalOngoingEstimatedFine'
        ));
    }

    public function exportPdf(Request $request): Response
    {
        $this->validateFilters($request);

        $items = $this->buildQuery($request)->latest('id')->get();

        $totalTransactions = $items->count();

        $totalFinalFine = $items->where('status', 'returned')->sum(function ($item) {
            return $item->fine ? (int) $item->fine->final_amount : 0;
        });

        $totalOngoingEstimatedFine = $items->where('status', 'borrowed')->sum(function ($item) {
            return (int) $item->calculated_fine;
        });

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $selectedMember = $request->filled('member_id') ? Member::withTrashed()->with('user')->find($request->input('member_id')) : null;
        $statusFilter = $request->input('status', 'all');

        $now = $this->lendingService->getNow();
        $generatedAt = $now->translatedFormat('d F Y H:i');
        $adminName = $request->user()->name ?? 'Hasna';

        $pdf = Pdf::loadView('admin.reports.pdf', compact(
            'items',
            'totalTransactions',
            'totalFinalFine',
            'totalOngoingEstimatedFine',
            'startDate',
            'endDate',
            'selectedMember',
            'statusFilter',
            'generatedAt',
            'adminName'
        ))->setPaper('a4', 'landscape');

        $filename = 'Laporan-Peminjaman-'.$now->format('Ymd-His').'.pdf';

        return $pdf->download($filename);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->validateFilters($request);

        $now = $this->lendingService->getNow();
        $filename = 'Laporan-Peminjaman-'.$now->format('Ymd-His').'.csv';
        $query = $this->buildQuery($request)->latest('id');

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 agar Microsoft Excel membaca karakter Bahasa Indonesia dan simbol dengan tepat.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No',
                'Kode Transaksi',
                'Nama Anggota',
                'NIM',
                'Kode Buku',
                'Judul Buku',
                'Tanggal Pinjam',
                'Jatuh Tempo',
                'Tanggal Kembali',
                'Status',
                'Hari Terlambat',
                'Nominal Denda (Rp)',
                'Status Pembayaran Denda',
            ]);

            $rowNumber = 1;
            $query->chunk(200, function ($items) use ($handle, &$rowNumber): void {
                foreach ($items as $item) {
                    $fineAmount = (int) $item->calculated_fine;
                    $paymentStatus = '—';
                    if ($item->status === 'returned' && $item->fine && $item->fine->final_amount > 0) {
                        $paymentStatus = $item->fine->payment_status === 'paid' ? 'Lunas' : 'Belum Lunas';
                    }

                    fputcsv($handle, [
                        $rowNumber++,
                        $this->sanitizeCsvCell((string) ($item->loan?->loan_code ?? '—')),
                        $this->sanitizeCsvCell((string) ($item->loan?->member?->user?->name ?? '—')),
                        $this->sanitizeCsvCell((string) ($item->loan?->member?->student_number ?? '—')),
                        $this->sanitizeCsvCell((string) ($item->book?->book_code ?? '—')),
                        $this->sanitizeCsvCell((string) ($item->book?->title ?? '—')),
                        $item->borrowed_at ? $item->borrowed_at->format('d/m/Y') : '—',
                        $item->due_on ? $item->due_on->format('d/m/Y') : '—',
                        $item->returned_at ? $item->returned_at->format('d/m/Y H:i') : '—',
                        $this->sanitizeCsvCell($item->status_label),
                        $item->days_late,
                        $fineAmount,
                        $paymentStatus,
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Mencegah eksekusi formula CSV injection pada aplikasi spreadsheet.
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
