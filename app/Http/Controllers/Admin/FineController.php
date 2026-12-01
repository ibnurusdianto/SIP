<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fine;
use App\Services\LendingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class FineController extends Controller
{
    public function __construct(protected LendingService $lendingService) {}

    public function index(Request $request): View|RedirectResponse
    {
        $status = $request->input('status');
        $search = $request->input('search');
        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);

        $query = Fine::with(['loanItem.loan.member.user', 'loanItem.book'])
            ->where('final_amount', '>', 0);

        if ($status === 'unpaid' || $status === 'paid') {
            $query->where('payment_status', $status);
        }

        if (! empty($search)) {
            $query->whereHas('loanItem', function ($iq) use ($search): void {
                $iq->whereHas('loan', function ($lq) use ($search): void {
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

        $fines = $query->orderByRaw("CASE WHEN payment_status = 'unpaid' THEN 0 ELSE 1 END")
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $fines)) {
            return $redirect;
        }

        $unpaidCount = Fine::where('final_amount', '>', 0)->where('payment_status', 'unpaid')->count();
        $unpaidTotal = (int) Fine::where('final_amount', '>', 0)->where('payment_status', 'unpaid')->sum('final_amount');
        $paidTotal = (int) Fine::where('final_amount', '>', 0)->where('payment_status', 'paid')->sum('final_amount');

        return view('admin.fines.index', compact(
            'fines',
            'unpaidCount',
            'unpaidTotal',
            'paidTotal'
        ));
    }

    public function markAsPaid(Fine $fine): RedirectResponse
    {
        try {
            $paidFine = $this->lendingService->markFineAsPaid($fine->id);
            $amountFormatted = number_format((int) $paidFine->final_amount, 0, ',', '.');
            $loanCode = $paidFine->loanItem?->loan?->loan_code ?? '-';

            return back()->with('success', "Denda sebesar Rp {$amountFormatted} untuk transaksi {$loanCode} berhasil ditandai lunas.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
