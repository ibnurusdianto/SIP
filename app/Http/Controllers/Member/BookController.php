<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Member;
use App\Services\LendingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function __construct(protected LendingService $lendingService) {}

    public function index(Request $request): View|RedirectResponse
    {
        $categories = Category::orderBy('name')->get();
        $perPage = $this->determinePerPage($request, 12, [12, 24, 48]);
        $sort = $request->input('sort', 'latest');

        $query = Book::active()->with('category')
            ->withCount(['loanItems as active_loans_count' => function ($q): void {
                $q->where('status', 'borrowed');
            }])
            ->search($request->input('search'))
            ->filter($request->only(['category_id', 'availability']));

        if ($sort === 'title_asc') {
            $query->orderBy('title', 'asc');
        } elseif ($sort === 'stock_desc') {
            $query->orderByDesc('total_stock')->orderByDesc('id');
        } else {
            $query->latest('id');
        }

        $books = $query->paginate($perPage)->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $books)) {
            return $redirect;
        }

        $user = $request->user();
        $member = Member::where('user_id', $user->id)->first();
        $activeBorrowedBookIds = [];
        if ($member) {
            $activeBorrowedBookIds = $member->activeLoanItems()->pluck('loan_items.book_id')->toArray();
        }

        return view('member.books.index', compact('books', 'categories', 'activeBorrowedBookIds'));
    }

    public function show(Request $request, int $id): View
    {
        $book = Book::active()->with('category')
            ->withCount(['loanItems as active_loans_count' => function ($q): void {
                $q->where('status', 'borrowed');
            }])
            ->findOrFail($id);

        $user = $request->user();
        $member = Member::where('user_id', $user->id)->first();
        $settings = $this->lendingService->getSettings();
        $maxActiveLoans = $settings->max_active_loans;
        $loanDurationDays = $settings->loan_duration_days;
        $dailyFineRate = (int) $settings->daily_fine_rate;

        $hasActiveLoanForThisBook = false;
        $canBorrow = false;
        $cannotBorrowReason = null;

        if (! $user->is_active) {
            $cannotBorrowReason = 'Akun Anda sedang dinonaktifkan. Silakan hubungi petugas perpustakaan.';
        } elseif (! $member) {
            $cannotBorrowReason = 'Profil keanggotaan mahasiswa tidak ditemukan.';
        } else {
            $activeCount = $member->active_loans_count;
            if ($activeCount >= $maxActiveLoans) {
                $cannotBorrowReason = "Anda telah mencapai batas maksimum peminjaman aktif ({$maxActiveLoans} buku). Silakan kembalikan buku terlebih dahulu.";
            } else {
                $hasActiveLoanForThisBook = $member->activeLoanItems()->where('loan_items.book_id', $book->id)->exists();
                if ($hasActiveLoanForThisBook) {
                    $cannotBorrowReason = 'Anda sedang meminjam buku ini. Pengembalian harus diselesaikan sebelum dapat meminjam kembali.';
                } elseif ($book->available_stock <= 0) {
                    $cannotBorrowReason = 'Seluruh eksemplar buku ini sedang dipinjam oleh anggota lain.';
                } else {
                    $canBorrow = true;
                }
            }
        }

        return view('member.books.show', compact(
            'book',
            'canBorrow',
            'cannotBorrowReason',
            'hasActiveLoanForThisBook',
            'loanDurationDays',
            'dailyFineRate',
            'maxActiveLoans'
        ));
    }
}
