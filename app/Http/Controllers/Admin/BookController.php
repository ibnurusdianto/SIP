<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBookRequest;
use App\Http\Requests\Admin\UpdateBookRequest;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\LoanItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class BookController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $categories = Category::orderBy('name')->get();
        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);
        $sort = $request->input('sort', 'latest');

        $query = Book::with('category')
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

        $archivedCount = Book::onlyTrashed()->count();

        return view('admin.books.index', compact('books', 'categories', 'archivedCount'));
    }

    public function archiveIndex(Request $request): View|RedirectResponse
    {
        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);

        $query = Book::onlyTrashed()
            ->with('category')
            ->withCount(['loanItems as active_loans_count' => function ($q): void {
                $q->where('status', 'borrowed');
            }])
            ->search($request->input('search'));

        $books = $query->orderByDesc('deleted_at')->orderByDesc('id')->paginate($perPage)->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $books)) {
            return $redirect;
        }

        $activeCount = Book::count();

        return view('admin.books.archive', compact('books', 'activeCount'));
    }

    public function restore(int $id): RedirectResponse
    {
        $book = Book::onlyTrashed()->findOrFail($id);

        DB::transaction(function () use ($book): void {
            $book->restore();
            $book->update(['is_active' => true]);
        });

        return redirect()
            ->route('admin.buku.index')
            ->with('success', "Buku '{$book->title}' ({$book->book_code}) berhasil dipulihkan ke katalog utama.");
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.books.create', compact('categories'));
    }

    public function store(StoreBookRequest $request): RedirectResponse
    {
        $validated = $request->safe()->except(['book_code']);

        if ($request->hasFile('cover_image')) {
            $validated['cover_image'] = $request->file('cover_image')->store('covers', 'public');
        }

        $validated['is_active'] = $request->boolean('is_active', true);

        try {
            $book = Book::createWithGeneratedCode($validated, function (Book $book): void {
                $this->syncAdditionalCopies($book, (int) $book->total_stock);
            });
        } catch (Throwable $exception) {
            if (! empty($validated['cover_image']) && Storage::disk('public')->exists($validated['cover_image'])) {
                Storage::disk('public')->delete($validated['cover_image']);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.buku.index')
            ->with('success', "Buku baru berhasil ditambahkan dengan kode {$book->book_code}.");
    }

    public function show(Request $request, Book $buku): View|RedirectResponse
    {
        $buku->load([
            'category',
            'copies' => fn ($q) => $q->orderBy('inventory_code'),
        ])->loadCount(['loanItems as active_loans_count' => function ($q): void {
            $q->where('status', 'borrowed');
        }]);

        $activeCopyIds = LoanItem::where('book_id', $buku->id)
            ->where('status', 'borrowed')
            ->whereNotNull('book_copy_id')
            ->pluck('book_copy_id')
            ->all();

        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);

        $loanItems = LoanItem::with(['loan.member.user', 'fine'])
            ->where('book_id', $buku->id)
            ->latest('id')
            ->paginate($perPage, ['*'], 'loans_page')
            ->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $loanItems, 'loans_page')) {
            return $redirect;
        }

        return view('admin.books.show', [
            'book' => $buku,
            'loanItems' => $loanItems,
            'activeCopyIds' => $activeCopyIds,
        ]);
    }

    public function edit(Book $buku): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.books.edit', ['book' => $buku, 'categories' => $categories]);
    }

    public function update(UpdateBookRequest $request, Book $buku): RedirectResponse
    {
        if ($request->hasFile('cover_image') && $request->boolean('remove_cover_image')) {
            return back()->withInput()->withErrors([
                'cover_image' => 'Tidak dapat mengunggah sampul baru dan memilih hapus sampul secara bersamaan.',
            ]);
        }

        $validated = $request->safe()->except(['book_code', 'remove_cover_image']);
        $validated['is_active'] = $request->boolean('is_active', true);

        $oldCoverPath = $buku->cover_image;
        $newCoverPath = null;
        $shouldRemoveCover = $request->boolean('remove_cover_image');

        if ($request->hasFile('cover_image')) {
            $newCoverPath = $request->file('cover_image')->store('covers', 'public');
            $validated['cover_image'] = $newCoverPath;
        } elseif ($shouldRemoveCover) {
            $validated['cover_image'] = null;
        }

        try {
            DB::transaction(function () use ($buku, $validated): void {
                $lockedBook = Book::where('id', $buku->id)->lockForUpdate()->firstOrFail();

                $activeLoansCount = $lockedBook->activeLoanItems()->count();
                if ((int) $validated['total_stock'] < $activeLoansCount) {
                    throw new RuntimeException("Stok total ({$validated['total_stock']}) tidak boleh lebih kecil dari jumlah buku yang sedang dipinjam ({$activeLoansCount} eksemplar).");
                }

                $oldStock = (int) $lockedBook->total_stock;
                $newStock = (int) $validated['total_stock'];

                $lockedBook->update($validated);

                if ($newStock > $oldStock) {
                    $this->syncAdditionalCopies($lockedBook, $newStock);
                }
            });
        } catch (RuntimeException $e) {
            if ($newCoverPath && Storage::disk('public')->exists($newCoverPath)) {
                Storage::disk('public')->delete($newCoverPath);
            }

            return back()->withInput()->withErrors([
                'total_stock' => $e->getMessage(),
            ]);
        } catch (Throwable $e) {
            if ($newCoverPath && Storage::disk('public')->exists($newCoverPath)) {
                Storage::disk('public')->delete($newCoverPath);
            }

            throw $e;
        }

        if (($newCoverPath || $shouldRemoveCover) && $oldCoverPath && $oldCoverPath !== $newCoverPath) {
            if (Storage::disk('public')->exists($oldCoverPath)) {
                Storage::disk('public')->delete($oldCoverPath);
            }
        }

        return redirect()->route('admin.buku.index')->with('success', 'Data buku berhasil diperbarui.');
    }

    public function updateCopyStatus(Request $request, Book $buku, BookCopy $copy): RedirectResponse
    {
        if ((int) $copy->book_id !== (int) $buku->id) {
            abort(404);
        }

        $validated = $request->validate([
            'inventory_status' => ['required', 'string', Rule::in(['circulating', 'damaged', 'lost', 'retired'])],
        ], [
            'inventory_status.required' => 'Status kondisi eksemplar wajib dipilih.',
            'inventory_status.in' => 'Status kondisi eksemplar tidak valid.',
        ]);

        $isCurrentlyBorrowed = LoanItem::where('book_copy_id', $copy->id)
            ->where('status', 'borrowed')
            ->exists();

        if ($isCurrentlyBorrowed && $validated['inventory_status'] !== 'circulating') {
            return back()->with('error', "Status eksemplar {$copy->inventory_code} tidak dapat diubah karena sedang dipinjam.");
        }

        $copy->update([
            'inventory_status' => $validated['inventory_status'],
        ]);

        return back()->with('success', "Status eksemplar {$copy->inventory_code} berhasil diperbarui.");
    }

    /**
     * Membuat data eksemplar fisik tambahan hingga mencapai target stok total buku.
     */
    private function syncAdditionalCopies(Book $book, int $targetStock): void
    {
        $existingCodes = $book->copies()->pluck('inventory_code');
        $existingCount = $existingCodes->count();

        if ($existingCount >= $targetStock) {
            return;
        }

        $maxSequence = 0;
        foreach ($existingCodes as $code) {
            if (preg_match('/-(\d+)$/', (string) $code, $matches)) {
                $maxSequence = max($maxSequence, (int) $matches[1]);
            }
        }

        $nextSeq = max($existingCount, $maxSequence);
        $needed = $targetStock - $existingCount;

        for ($i = 0; $i < $needed; $i++) {
            $nextSeq++;
            $inventoryCode = sprintf('%s-%03d', $book->book_code, $nextSeq);

            while (BookCopy::where('inventory_code', $inventoryCode)->exists()) {
                $nextSeq++;
                $inventoryCode = sprintf('%s-%03d', $book->book_code, $nextSeq);
            }

            BookCopy::create([
                'book_id' => $book->id,
                'inventory_code' => $inventoryCode,
                'inventory_status' => 'circulating',
            ]);
        }
    }

    public function destroy(Book $buku): RedirectResponse
    {
        $activeLoansCount = $buku->activeLoanItems()->count();
        if ($activeLoansCount > 0) {
            return back()->with('error', "Buku tidak dapat dihapus atau diarsipkan karena sedang dipinjam ({$activeLoansCount} peminjaman aktif).");
        }

        $hasLoanHistory = $buku->loanItems()->exists();

        if ($hasLoanHistory) {
            $buku->update(['is_active' => false]);
            $buku->delete();

            return redirect()->route('admin.buku.index')->with('success', 'Buku memiliki riwayat transaksi, sehingga telah dinonaktifkan dan diarsipkan dengan aman.');
        }

        $coverToDelete = $buku->cover_image;

        DB::transaction(function () use ($buku): void {
            $buku->copies()->delete();
            $buku->forceDelete();
        });

        if ($coverToDelete && Storage::disk('public')->exists($coverToDelete)) {
            Storage::disk('public')->delete($coverToDelete);
        }

        return redirect()->route('admin.buku.index')->with('success', 'Buku berhasil dihapus secara permanen.');
    }
}
