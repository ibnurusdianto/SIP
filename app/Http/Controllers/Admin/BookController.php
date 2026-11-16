<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

class BookController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $categories = Category::orderBy('name')->get();
        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);

        $query = Book::with(['category', 'loanItems' => function ($q): void {
            $q->where('status', 'borrowed');
        }])
            ->search($request->input('search'))
            ->filter($request->only(['category_id', 'availability']));

        $books = $query->latest('id')->paginate($perPage)->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $books)) {
            return $redirect;
        }

        return view('admin.books.index', compact('books', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.books.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $currentYear = (int) date('Y');

        $validated = $request->validate([
            'book_code' => ['required', 'string', 'max:50', 'unique:books,book_code'],
            'title' => ['required', 'string', 'max:255'],
            'author_name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'isbn' => ['nullable', 'string', 'max:30', 'unique:books,isbn'],
            'publisher' => ['nullable', 'string', 'max:200'],
            'publication_year' => ['nullable', 'integer', 'min:1800', "max:{$currentYear}"],
            'shelf_location' => ['nullable', 'string', 'max:100'],
            'total_stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'book_code.required' => 'Kode buku wajib diisi.',
            'book_code.unique' => 'Kode buku sudah digunakan.',
            'title.required' => 'Judul buku wajib diisi.',
            'author_name.required' => 'Nama penulis wajib diisi.',
            'isbn.unique' => 'ISBN sudah terdaftar pada buku lain.',
            'total_stock.min' => 'Stok total tidak boleh bernilai negatif.',
            'publication_year.max' => 'Tahun terbit tidak boleh melebihi tahun saat ini.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid atau tidak ditemukan.',
            'cover_image.image' => 'File sampul harus berupa gambar valid (JPEG, PNG, WebP).',
            'cover_image.max' => 'Ukuran file sampul maksimal 2 MB.',
        ]);

        if ($request->hasFile('cover_image')) {
            $validated['cover_image'] = $request->file('cover_image')->store('covers', 'public');
        }

        $validated['is_active'] = $request->boolean('is_active', true);

        DB::transaction(function () use ($validated): void {
            $book = Book::create($validated);

            for ($i = 1; $i <= $book->total_stock; $i++) {
                BookCopy::create([
                    'book_id' => $book->id,
                    'inventory_code' => sprintf('%s-%03d', $book->book_code, $i),
                    'inventory_status' => 'circulating',
                ]);
            }
        });

        return redirect()->route('admin.buku.index')->with('success', 'Buku baru berhasil ditambahkan.');
    }

    public function show(Request $request, Book $buku): View|RedirectResponse
    {
        $buku->load(['category', 'copies']);
        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);

        $loanItems = LoanItem::with(['loan.member.user'])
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
        ]);
    }

    public function edit(Book $buku): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.books.edit', ['book' => $buku, 'categories' => $categories]);
    }

    public function update(Request $request, Book $buku): RedirectResponse
    {
        $currentYear = (int) date('Y');

        $validated = $request->validate([
            'book_code' => ['required', 'string', 'max:50', Rule::unique('books', 'book_code')->ignore($buku->id)],
            'title' => ['required', 'string', 'max:255'],
            'author_name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'isbn' => ['nullable', 'string', 'max:30', Rule::unique('books', 'isbn')->ignore($buku->id)],
            'publisher' => ['nullable', 'string', 'max:200'],
            'publication_year' => ['nullable', 'integer', 'min:1800', "max:{$currentYear}"],
            'shelf_location' => ['nullable', 'string', 'max:100'],
            'total_stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'book_code.required' => 'Kode buku wajib diisi.',
            'book_code.unique' => 'Kode buku sudah digunakan.',
            'title.required' => 'Judul buku wajib diisi.',
            'author_name.required' => 'Nama penulis wajib diisi.',
            'isbn.unique' => 'ISBN sudah terdaftar pada buku lain.',
            'total_stock.min' => 'Stok total tidak boleh bernilai negatif.',
            'publication_year.max' => 'Tahun terbit tidak boleh melebihi tahun saat ini.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid atau tidak ditemukan.',
            'cover_image.image' => 'File sampul harus berupa gambar valid (JPEG, PNG, WebP).',
            'cover_image.max' => 'Ukuran file sampul maksimal 2 MB.',
        ]);

        $activeLoansCount = $buku->activeLoanItems()->count();
        if ($validated['total_stock'] < $activeLoansCount) {
            return back()->withInput()->withErrors([
                'total_stock' => "Stok total ({$validated['total_stock']}) tidak boleh lebih kecil dari jumlah buku yang sedang dipinjam ({$activeLoansCount} eksemplar).",
            ]);
        }

        if ($request->hasFile('cover_image')) {
            if ($buku->cover_image && Storage::disk('public')->exists($buku->cover_image)) {
                Storage::disk('public')->delete($buku->cover_image);
            }
            $validated['cover_image'] = $request->file('cover_image')->store('covers', 'public');
        }

        $validated['is_active'] = $request->boolean('is_active', true);

        DB::transaction(function () use ($buku, $validated): void {
            $oldStock = (int) $buku->total_stock;
            $newStock = (int) $validated['total_stock'];

            $buku->update($validated);

            if ($newStock > $oldStock) {
                $existingCopiesCount = $buku->copies()->count();
                for ($i = $existingCopiesCount + 1; $i <= $newStock; $i++) {
                    BookCopy::create([
                        'book_id' => $buku->id,
                        'inventory_code' => sprintf('%s-%03d', $buku->book_code, $i),
                        'inventory_status' => 'circulating',
                    ]);
                }
            }
        });

        return redirect()->route('admin.buku.index')->with('success', 'Data buku berhasil diperbarui.');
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

        if ($buku->cover_image && Storage::disk('public')->exists($buku->cover_image)) {
            Storage::disk('public')->delete($buku->cover_image);
        }

        DB::transaction(function () use ($buku): void {
            $buku->copies()->delete();
            $buku->forceDelete();
        });

        return redirect()->route('admin.buku.index')->with('success', 'Buku berhasil dihapus secara permanen.');
    }
}
