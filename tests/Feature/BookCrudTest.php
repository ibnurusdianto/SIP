<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Hasna Admin',
        'email' => 'admin@test.com',
        'password' => Hash::make('Admin123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->category = Category::create(['name' => 'Teknologi Informasi']);
});

test('admin dapat menambah buku baru beserta validasi inputnya', function () {
    Storage::fake('public');
    $this->actingAs($this->admin);

    $responseFailed = $this->post(route('admin.buku.store'), []);
    $responseFailed->assertSessionHasErrors(['book_code', 'title', 'author_name', 'total_stock']);

    $cover = UploadedFile::fake()->create('cover.jpg', 100, 'image/jpeg');

    $responseSuccess = $this->post(route('admin.buku.store'), [
        'book_code' => 'BK-100',
        'title' => 'Laravel Eksplorasi Lanjut',
        'author_name' => 'Hasna Ramadhani',
        'category_id' => $this->category->id,
        'isbn' => '978-602-9999-00-1',
        'publisher' => 'Pustaka Utama',
        'publication_year' => 2024,
        'shelf_location' => 'Rak A-01',
        'total_stock' => 5,
        'description' => 'Buku teks komprehensif tentang Laravel.',
        'cover_image' => $cover,
        'is_active' => 1,
    ]);

    $responseSuccess->assertRedirect(route('admin.buku.index'));

    $book = Book::where('book_code', 'BK-100')->first();
    expect($book)->not->toBeNull()
        ->and($book->title)->toBe('Laravel Eksplorasi Lanjut')
        ->and($book->total_stock)->toBe(5)
        ->and($book->available_stock)->toBe(5);

    expect($book->copies()->count())->toBe(5);
    Storage::disk('public')->assertExists($book->cover_image);
});

test('validasi menolak kode buku atau ISBN duplikat', function () {
    $this->actingAs($this->admin);

    Book::create([
        'book_code' => 'BK-EXIST',
        'isbn' => '978-0000000001',
        'title' => 'Buku Pertama',
        'author_name' => 'Penulis Satu',
        'total_stock' => 2,
    ]);

    $response = $this->post(route('admin.buku.store'), [
        'book_code' => 'BK-EXIST',
        'isbn' => '978-0000000001',
        'title' => 'Buku Kedua',
        'author_name' => 'Penulis Dua',
        'total_stock' => 2,
    ]);

    $response->assertSessionHasErrors(['book_code', 'isbn']);
});

test('stok total buku tidak boleh diubah menjadi lebih kecil dari jumlah peminjaman aktif', function () {
    $this->actingAs($this->admin);

    $book = Book::create([
        'book_code' => 'BK-LOAN',
        'title' => 'Buku Uji Stok',
        'author_name' => 'Penulis',
        'total_stock' => 3,
    ]);

    $user = User::create([
        'name' => 'Siswa',
        'email' => 'siswa@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM01',
        'student_number' => 'NIM01',
        'joined_on' => now()->toDateString(),
    ]);

    $loan = Loan::create([
        'loan_code' => 'PJ-TEST-01',
        'member_id' => $member->id,
        'requested_at' => now(),
    ]);

    LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $book->id,
        'status' => 'borrowed',
        'borrowed_at' => now(),
        'due_on' => now()->addDays(7)->toDateString(),
    ]);

    LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $book->id,
        'status' => 'borrowed',
        'borrowed_at' => now(),
        'due_on' => now()->addDays(7)->toDateString(),
    ]);

    $response = $this->put(route('admin.buku.update', $book->id), [
        'book_code' => 'BK-LOAN',
        'title' => 'Buku Uji Stok',
        'author_name' => 'Penulis',
        'total_stock' => 1,
    ]);

    $response->assertSessionHasErrors(['total_stock']);
    expect($book->fresh()->total_stock)->toBe(3);
});

test('buku yang memiliki riwayat transaksi tidak dihapus permanen melainkan diarsipkan', function () {
    $this->actingAs($this->admin);

    $book = Book::create([
        'book_code' => 'BK-HIST',
        'title' => 'Buku Sejarah Peminjaman',
        'author_name' => 'Penulis',
        'total_stock' => 1,
        'is_active' => true,
    ]);

    $user = User::create([
        'name' => 'Siswa',
        'email' => 'siswa2@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM02',
        'student_number' => 'NIM02',
        'joined_on' => now()->toDateString(),
    ]);

    $loan = Loan::create([
        'loan_code' => 'PJ-HIST-01',
        'member_id' => $member->id,
        'requested_at' => now()->subDays(20),
    ]);

    LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $book->id,
        'status' => 'returned',
        'borrowed_at' => now()->subDays(20),
        'due_on' => now()->subDays(13)->toDateString(),
        'returned_at' => now()->subDays(13),
    ]);

    $response = $this->delete(route('admin.buku.destroy', $book->id));
    $response->assertRedirect(route('admin.buku.index'));

    expect(Book::find($book->id))->toBeNull()
        ->and(Book::withTrashed()->find($book->id))->not->toBeNull()
        ->and(Book::withTrashed()->find($book->id)->is_active)->toBeFalse();

    expect(LoanItem::where('book_id', $book->id)->count())->toBe(1);
});

test('buku yang tidak memiliki riwayat transaksi dapat dihapus permanen beserta eksemplarnya', function () {
    $this->actingAs($this->admin);

    $book = Book::create([
        'book_code' => 'BK-TEMP',
        'title' => 'Buku Baru Belum Pernah Dipinjam',
        'author_name' => 'Penulis Baru',
        'total_stock' => 2,
        'is_active' => true,
    ]);

    \App\Models\BookCopy::create([
        'book_id' => $book->id,
        'inventory_code' => 'BK-TEMP-001',
        'inventory_status' => 'circulating',
    ]);
    \App\Models\BookCopy::create([
        'book_id' => $book->id,
        'inventory_code' => 'BK-TEMP-002',
        'inventory_status' => 'circulating',
    ]);

    $response = $this->delete(route('admin.buku.destroy', $book->id));
    $response->assertRedirect(route('admin.buku.index'));

    expect(Book::withTrashed()->find($book->id))->toBeNull();
    expect(\App\Models\BookCopy::where('book_id', $book->id)->count())->toBe(0);
});
