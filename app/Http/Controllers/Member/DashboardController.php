<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\LoanItem;
use App\Models\Member;
use App\Services\LendingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(protected LendingService $lendingService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $member = Member::where('user_id', $user->id)->first();

        $activeLoansCount = 0;
        $overdueLoansCount = 0;
        $totalOngoingEstimatedFine = 0;
        $activeLoans = collect();

        if ($member) {
            $activeLoans = LoanItem::with(['book', 'loan'])
                ->whereHas('loan', fn ($q) => $q->where('member_id', $member->id))
                ->where('status', 'borrowed')
                ->orderBy('due_on', 'asc')
                ->get();

            $activeLoansCount = $activeLoans->count();
            $overdueLoansCount = $activeLoans->filter->is_overdue->count();

            $totalOngoingEstimatedFine = $activeLoans->sum(function ($item) {
                return (int) $item->calculated_fine;
            });
        }

        $settings = $this->lendingService->getSettings();

        $featuredBooks = Book::active()
            ->with('category')
            ->withCount(['loanItems as active_loans_count' => function ($q): void {
                $q->where('status', 'borrowed');
            }])
            ->latest('id')
            ->limit(4)
            ->get();

        $categories = Category::withCount('books')->get();
        $isUserActive = (bool) ($user->is_active ?? true);

        return view('member.dashboard', compact(
            'user',
            'member',
            'isUserActive',
            'activeLoansCount',
            'overdueLoansCount',
            'totalOngoingEstimatedFine',
            'activeLoans',
            'featuredBooks',
            'categories',
            'settings'
        ));
    }
}
