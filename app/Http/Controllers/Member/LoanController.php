<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Fine;
use App\Models\LoanItem;
use App\Models\Member;
use App\Services\LendingService;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    public function __construct(protected LendingService $lendingService) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $member = Member::where('user_id', $user->id)->firstOrFail();

        $status = $request->input('status');
        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);

        $query = LoanItem::with(['book', 'loan', 'fine'])
            ->whereHas('loan', fn ($q) => $q->where('member_id', $member->id));

        if ($status === 'borrowed') {
            $query->where('status', 'borrowed');
        } elseif ($status === 'returned') {
            $query->where('status', 'returned');
        } elseif ($status === 'overdue') {
            $query->overdue();
        }

        $loans = $query->latest('id')->paginate($perPage)->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $loans)) {
            return $redirect;
        }

        $totalUnpaidFine = (int) Fine::where('payment_status', 'unpaid')
            ->where('final_amount', '>', 0)
            ->whereHas('loanItem.loan', fn ($q) => $q->where('member_id', $member->id))
            ->sum('final_amount');

        return view('member.loans.index', compact('loans', 'totalUnpaidFine'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'exists:books,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();

        try {
            $loanItem = $this->lendingService->borrowBook(
                $user,
                (int) $validated['book_id'],
                $validated['notes'] ?? null,
                null
            );

            return redirect()->route('member.peminjaman.show', $loanItem->id)
                ->with('success', "Peminjaman buku '{$loanItem->book->title}' berhasil dibuat. Batas pengembalian adalah tanggal {$loanItem->due_on->format('d/m/Y')}.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function show(Request $request, int $id): View
    {
        $user = $request->user();
        $member = Member::where('user_id', $user->id)->firstOrFail();

        $loanItem = LoanItem::with(['book.category', 'loan.member.user', 'fine'])
            ->whereHas('loan', fn ($q) => $q->where('member_id', $member->id))
            ->findOrFail($id);

        return view('member.loans.show', compact('loanItem'));
    }
}
