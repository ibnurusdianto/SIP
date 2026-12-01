<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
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
        $status = $request->input('status');
        $search = $request->input('search');
        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);

        $query = LoanItem::with(['loan.member.user', 'book', 'fine']);

        if ($status === 'borrowed') {
            $query->where('status', 'borrowed');
        } elseif ($status === 'returned') {
            $query->where('status', 'returned');
        } elseif ($status === 'overdue') {
            $query->overdue();
        }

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

        $loans = $query->latest('id')->paginate($perPage)->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $loans)) {
            return $redirect;
        }

        return view('admin.loans.index', compact('loans'));
    }

    public function create(): View
    {
        $members = Member::with('user')
            ->withCount(['loanItems as active_loans_count' => function ($q): void {
                $q->where('loan_items.status', 'borrowed');
            }])
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->get();

        $books = Book::active()
            ->where('total_stock', '>', 0)
            ->withCount(['loanItems as active_loans_count' => function ($q): void {
                $q->where('status', 'borrowed');
            }])
            ->orderBy('title')
            ->get()
            ->filter(fn ($book) => $book->available_stock > 0);

        $settings = $this->lendingService->getSettings();

        return view('admin.loans.create', compact('members', 'books', 'settings'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'book_id' => ['required', 'exists:books,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'member_id.required' => 'Pilih anggota yang meminjam buku.',
            'book_id.required' => 'Pilih buku yang akan dipinjam.',
        ]);

        $member = Member::with('user')->findOrFail($validated['member_id']);

        try {
            $loanItem = $this->lendingService->borrowBook(
                $member->user,
                (int) $validated['book_id'],
                $validated['notes'],
                $request->user()
            );

            return redirect()->route('admin.peminjaman.show', $loanItem->id)
                ->with('success', "Peminjaman buku '{$loanItem->book->title}' untuk anggota {$member->user->name} berhasil dicatat.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(int $id): View
    {
        $loanItem = LoanItem::with([
            'loan.member.user',
            'book.category',
            'bookCopy',
            'fine',
            'processedBy',
            'receivedBy',
        ])->findOrFail($id);

        return view('admin.loans.show', compact('loanItem'));
    }

    /**
     * Mengirim notifikasi pengingat keterlambatan secara manual untuk peminjaman aktif yang melewati jatuh tempo.
     */
    public function sendOverdueReminders(): RedirectResponse
    {
        $result = $this->lendingService->sendOverdueNotifications();

        if ($result['overdue_count'] === 0) {
            return back()->with('info', 'Tidak ada peminjaman aktif yang melewati jatuh tempo saat ini.');
        }

        if ($result['notifications_created'] === 0) {
            return back()->with('info', "Ditemukan {$result['overdue_count']} peminjaman terlambat dan semuanya sudah menerima notifikasi pengingat.");
        }

        return back()->with('success', "Berhasil mengirimkan {$result['notifications_created']} notifikasi pengingat keterlambatan baru kepada anggota.");
    }
}
