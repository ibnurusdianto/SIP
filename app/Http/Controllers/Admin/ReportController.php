<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoanItem;
use App\Models\Member;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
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
        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'member_id' => ['nullable', 'exists:members,id'],
            'status' => ['nullable', 'in:all,borrowed,returned,overdue'],
        ], [
            'end_date.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
        ]);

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

        $totalOngoingEstimatedFine = (clone $query)
            ->where('loan_items.status', 'borrowed')
            ->overdue()
            ->get(['loan_items.id', 'loan_items.due_on', 'loan_items.daily_fine_rate', 'loan_items.status'])
            ->sum(fn ($item) => (int) $item->calculated_fine);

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
        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'member_id' => ['nullable', 'exists:members,id'],
            'status' => ['nullable', 'in:all,borrowed,returned,overdue'],
        ], [
            'end_date.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
        ]);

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
        $selectedMember = $request->filled('member_id') ? Member::with('user')->find($request->input('member_id')) : null;
        $statusFilter = $request->input('status', 'all');

        $generatedAt = Carbon::now('Asia/Jakarta')->translatedFormat('d F Y H:i');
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

        $filename = 'Laporan-Peminjaman-'.date('Ymd-His').'.pdf';

        return $pdf->download($filename);
    }
}
