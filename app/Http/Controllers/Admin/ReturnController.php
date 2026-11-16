<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoanItem;
use App\Services\LendingService;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReturnController extends Controller
{
    public function __construct(protected LendingService $lendingService) {}

    public function index(Request $request): View|RedirectResponse
    {
        $search = $request->input('search');
        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);

        $query = LoanItem::with(['loan.member.user', 'book'])
            ->where('status', 'borrowed');

        if (! empty($search)) {
            $query->where(function ($q) use ($search): void {
                $q->whereHas('loan', function ($lq) use ($search): void {
                    $lq->where('loan_code', 'like', "%{$search}%")
                        ->orWhereHas('member', function ($mq) use ($search): void {
                            $mq->where('student_number', 'like', "%{$search}%")
                                ->orWhereHas('user', function ($uq) use ($search): void {
                                    $uq->where('name', 'like', "%{$search}%");
                                });
                        });
                })->orWhereHas('book', function ($bq) use ($search): void {
                    $bq->where('title', 'like', "%{$search}%")
                        ->orWhere('book_code', 'like', "%{$search}%");
                });
            });
        }

        $activeLoans = $query->orderBy('due_on', 'asc')->orderBy('id', 'asc')->paginate($perPage)->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $activeLoans)) {
            return $redirect;
        }

        return view('admin.returns.index', compact('activeLoans'));
    }

    public function create(int $id): View
    {
        $loanItem = LoanItem::with(['loan.member.user', 'book'])->findOrFail($id);

        if ($loanItem->status !== 'borrowed') {
            abort(400, 'Transaksi peminjaman ini sudah selesai atau tidak aktif.');
        }

        $daysLate = $this->lendingService->calculateDaysLate($loanItem);
        $estimatedFine = $this->lendingService->calculateFine($loanItem);

        return view('admin.returns.create', compact('loanItem', 'daysLate', 'estimatedFine'));
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        try {
            $loanItem = $this->lendingService->returnBook($id, $request->user());

            $fineMsg = '';
            if ($loanItem->fine && $loanItem->fine->final_amount > 0) {
                $fineFormatted = number_format($loanItem->fine->final_amount, 0, ',', '.');
                $fineMsg = " Denda keterlambatan tercatat sebesar Rp {$fineFormatted}.";
            }

            return redirect()->route('admin.peminjaman.show', $loanItem->id)
                ->with('success', "Pengembalian buku '{$loanItem->book->title}' berhasil dikonfirmasi. Stok telah dikembalikan ke inventaris.{$fineMsg}");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
