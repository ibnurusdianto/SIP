<?php

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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

afterEach(function () {
    Carbon::setTestNow();
});

test('admin dapat menambah buku baru beserta validasi inputnya dan kode terbentuk otomatis', function () {
    Storage::fake('public');
    Carbon::setTestNow(Carbon::create(2026, 5, 10, 10, 0, 0, 'Asia/Jakarta'));
    $this->actingAs($this->admin);

    $responseFailed = $this->post(route('admin.buku.store'), []);
    $responseFailed->assertSessionHasErrors(['title', 'author_name', 'total_stock']);
    $responseFailed->assertSessionDoesntHaveErrors(['book_code']);

    $cover = UploadedFile::fake()->create('cover.jpg', 100, 'image/jpeg');

    $responseSuccess = $this->post(route('admin.buku.store'), [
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
    $responseSuccess->assertSessionHas('success', 'Buku baru berhasil ditambahkan dengan kode BK-2026-00001.');

    $book = Book::where('book_code', 'BK-2026-00001')->first();
    expect($book)->not->toBeNull()
        ->and($book->title)->toBe('Laravel Eksplorasi Lanjut')
        ->and($book->total_stock)->toBe(5)
        ->and($book->available_stock)->toBe(5);

    expect($book->copies()->count())->toBe(5)
        ->and($book->copies()->orderBy('id')->first()->inventory_code)->toBe('BK-2026-00001-001');
    Storage::disk('public')->assertExists($book->cover_image);
});

test('validasi menolak ISBN duplikat', function () {
    $this->actingAs($this->admin);

    Book::create([
        'isbn' => '978-0000000001',
        'title' => 'Buku Pertama',
        'author_name' => 'Penulis Satu',
        'total_stock' => 2,
    ]);

    $response = $this->post(route('admin.buku.store'), [
        'isbn' => '978-0000000001',
        'title' => 'Buku Kedua',
        'author_name' => 'Penulis Dua',
        'total_stock' => 2,
    ]);

    $response->assertSessionHasErrors(['isbn']);
});

test('kode buku terbentuk berurutan, unik, dan mengabaikan input book_code dari request', function () {
    Carbon::setTestNow(Carbon::create(2026, 6, 1, 9, 0, 0, 'Asia/Jakarta'));
    $this->actingAs($this->admin);

    $this->post(route('admin.buku.store'), [
        'book_code' => 'KODE-PALSU-999',
        'title' => 'Buku Otomatis Pertama',
        'author_name' => 'Penulis A',
        'total_stock' => 1,
    ])->assertRedirect(route('admin.buku.index'));

    $this->post(route('admin.buku.store'), [
        'book_code' => 'KODE-PALSU-888',
        'title' => 'Buku Otomatis Kedua',
        'author_name' => 'Penulis B',
        'total_stock' => 1,
    ])->assertRedirect(route('admin.buku.index'));

    $book1 = Book::where('title', 'Buku Otomatis Pertama')->first();
    $book2 = Book::where('title', 'Buku Otomatis Kedua')->first();

    expect($book1->book_code)->toBe('BK-2026-00001')
        ->and($book2->book_code)->toBe('BK-2026-00002')
        ->and(Book::where('book_code', 'KODE-PALSU-999')->exists())->toBeFalse()
        ->and(Book::where('book_code', 'KODE-PALSU-888')->exists())->toBeFalse();
});

test('kode buku tidak berubah saat update meskipun request mengirim book_code berbeda', function () {
    Carbon::setTestNow(Carbon::create(2026, 6, 15, 10, 0, 0, 'Asia/Jakarta'));
    $this->actingAs($this->admin);

    $book = Book::create([
        'title' => 'Judul Awal',
        'author_name' => 'Penulis Awal',
        'total_stock' => 2,
    ]);

    $originalCode = $book->book_code;
    expect($originalCode)->toBe('BK-2026-00001');

    $response = $this->put(route('admin.buku.update', $book->id), [
        'book_code' => 'BK-DIUBAH-MANUAL',
        'title' => 'Judul Setelah Diubah',
        'author_name' => 'Penulis Diubah',
        'total_stock' => 3,
    ]);

    $response->assertRedirect(route('admin.buku.index'));

    $updated = $book->fresh();
    expect($updated->book_code)->toBe($originalCode)
        ->and($updated->title)->toBe('Judul Setelah Diubah')
        ->and($updated->total_stock)->toBe(3);
});

test('pergantian tahun mereset urutan kode buku ke 00001 dan tidak memakai ulang kode buku yang diarsipkan', function () {
    $this->actingAs($this->admin);

    Carbon::setTestNow(Carbon::create(2026, 12, 31, 23, 50, 0, 'Asia/Jakarta'));
    $book2026First = Book::create([
        'title' => 'Buku Akhir Tahun 2026',
        'author_name' => 'Penulis 2026',
        'total_stock' => 1,
    ]);
    $book2026First->delete(); // Soft delete; kode BK-2026-00001 tetap tidak boleh dipakai ulang.

    $book2026Second = Book::create([
        'title' => 'Buku Kedua 2026',
        'author_name' => 'Penulis 2026',
        'total_stock' => 1,
    ]);

    expect($book2026First->book_code)->toBe('BK-2026-00001')
        ->and($book2026Second->book_code)->toBe('BK-2026-00002');

    Carbon::setTestNow(Carbon::create(2027, 1, 1, 0, 10, 0, 'Asia/Jakarta'));
    $book2027First = Book::create([
        'title' => 'Buku Pertama Tahun 2027',
        'author_name' => 'Penulis 2027',
        'total_stock' => 1,
    ]);

    expect($book2027First->book_code)->toBe('BK-2027-00001');
});

test('dua pembuatan buku dengan bentrok kode unik tetap menghasilkan kode unik berbeda melalui mekanisme retry', function () {
    Carbon::setTestNow(Carbon::create(2026, 7, 1, 12, 0, 0, 'Asia/Jakarta'));

    $existing = Book::create([
        'title' => 'Buku Pertama',
        'author_name' => 'Penulis Satu',
        'total_stock' => 1,
    ]);
    expect($existing->book_code)->toBe('BK-2026-00001');

    // Simulasikan kondisi race di mana percobaan pertama dipaksa memakai kode yang sudah terpakai.
    $forcedCollisionOnce = true;
    Book::creating(function (Book $book) use (&$forcedCollisionOnce, $existing): void {
        if ($forcedCollisionOnce) {
            $forcedCollisionOnce = false;
            $book->book_code = $existing->book_code;
        }
    });

    try {
        $second = Book::createWithGeneratedCode([
            'title' => 'Buku Konkuren Kedua',
            'author_name' => 'Penulis Dua',
            'total_stock' => 2,
        ]);
    } finally {
        Book::clearBootedModels();
    }

    expect($forcedCollisionOnce)->toBeFalse()
        ->and($second->book_code)->toBe('BK-2026-00002')
        ->and($second->book_code)->not->toBe($existing->book_code)
        ->and(Book::where('book_code', 'BK-2026-00001')->count())->toBe(1)
        ->and(Book::where('book_code', 'BK-2026-00002')->count())->toBe(1);
});

test('bentrok indeks unik pada ISBN tidak disalahartikan sebagai retry kode buku', function () {
    Book::create([
        'isbn' => '978-1111111111',
        'title' => 'Buku Asli',
        'author_name' => 'Penulis Asli',
        'total_stock' => 1,
    ]);

    expect(fn () => Book::createWithGeneratedCode([
        'isbn' => '978-1111111111',
        'title' => 'Buku Duplikat ISBN',
        'author_name' => 'Penulis Lain',
        'total_stock' => 1,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

test('halaman form tambah dan ubah menampilkan kode buku secara non-editable serta pencarian berdasarkan kode otomatis berfungsi', function () {
    Carbon::setTestNow(Carbon::create(2026, 8, 5, 10, 0, 0, 'Asia/Jakarta'));
    $this->actingAs($this->admin);

    $createResponse = $this->get(route('admin.buku.create'));
    $createResponse->assertOk()
        ->assertSee('Dibuat otomatis')
        ->assertDontSee('name="book_code"', false);

    $book = Book::create([
        'title' => 'Arsitektur Perangkat Lunak',
        'author_name' => 'Andi Wijaya',
        'total_stock' => 2,
        'is_active' => true,
    ]);

    $editResponse = $this->get(route('admin.buku.edit', $book->id));
    $editResponse->assertOk()
        ->assertSee($book->book_code)
        ->assertDontSee('name="book_code"', false);

    $searchResponse = $this->get(route('admin.buku.index', ['search' => $book->book_code]));
    $searchResponse->assertOk()
        ->assertSee('Arsitektur Perangkat Lunak')
        ->assertSee($book->book_code);
});

test('perintah backfill mengisi kode kosong tanpa mengubah kode buku yang sudah dipakai transaksi', function () {
    Carbon::setTestNow(Carbon::create(2026, 9, 1, 10, 0, 0, 'Asia/Jakarta'));

    $existingBook = Book::create([
        'book_code' => 'BK-001',
        'title' => 'Buku Lama Sudah Punya Kode',
        'author_name' => 'Penulis Lama',
        'total_stock' => 1,
    ]);

    $legacyId = DB::table('books')->insertGetId([
        'category_id' => $this->category->id,
        'book_code' => '',
        'title' => 'Buku Legacy Tanpa Kode',
        'author_name' => 'Penulis Legacy',
        'total_stock' => 1,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->artisan('books:backfill-codes', ['--dry-run' => true])->assertSuccessful();
    expect(DB::table('books')->where('id', $legacyId)->value('book_code'))->toBe('');

    $this->artisan('books:backfill-codes')->assertSuccessful();
    expect(DB::table('books')->where('id', $legacyId)->value('book_code'))->toBe('BK-2026-00001')
        ->and($existingBook->fresh()->book_code)->toBe('BK-001');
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

    BookCopy::create([
        'book_id' => $book->id,
        'inventory_code' => 'BK-TEMP-001',
        'inventory_status' => 'circulating',
    ]);
    BookCopy::create([
        'book_id' => $book->id,
        'inventory_code' => 'BK-TEMP-002',
        'inventory_status' => 'circulating',
    ]);

    $response = $this->delete(route('admin.buku.destroy', $book->id));
    $response->assertRedirect(route('admin.buku.index'));

    expect(Book::withTrashed()->find($book->id))->toBeNull();
    expect(BookCopy::where('book_id', $book->id)->count())->toBe(0);
});
