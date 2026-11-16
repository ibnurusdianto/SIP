<?php

use App\Models\Book;
use App\Models\LendingSetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\User;
use App\Services\LendingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->service = app(LendingService::class);

    $this->setting = LendingSetting::create([
        'loan_duration_days' => 7,
        'max_active_loans' => 3,
        'daily_fine_rate' => 1000,
        'timezone' => 'Asia/Jakarta',
    ]);

    $this->user = User::create([
        'name' => 'Budi Peminjam',
        'email' => 'budi_pinjam@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->member = Member::create([
        'user_id' => $this->user->id,
        'membership_number' => 'NIM-BUDI',
        'student_number' => 'NIM-BUDI',
        'joined_on' => now()->toDateString(),
    ]);

    $this->book = Book::create([
        'book_code' => 'BK-TEST-1',
        'title' => 'Algoritma Pemrograman',
        'author_name' => 'Penulis Algoritma',
        'total_stock' => 1,
        'is_active' => true,
    ]);
});

test('peminjaman berhasil mengurangi stok buku tepat satu eksemplar', function () {
    expect($this->book->available_stock)->toBe(1);

    $item = $this->service->borrowBook($this->user, $this->book->id);

    expect($item)->not->toBeNull()
        ->and($item->status)->toBe('borrowed')
        ->and($item->daily_fine_rate)->toBe(1000)
        ->and($this->book->fresh()->available_stock)->toBe(0);
});

test('stok buku yang kosong menolak peminjaman baru', function () {
    $this->service->borrowBook($this->user, $this->book->id);

    $user2 = User::create([
        'name' => 'Siti',
        'email' => 'siti@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    Member::create([
        'user_id' => $user2->id,
        'membership_number' => 'NIM-SITI',
        'student_number' => 'NIM-SITI',
        'joined_on' => now()->toDateString(),
    ]);

    expect(fn () => $this->service->borrowBook($user2, $this->book->id))
        ->toThrow(RuntimeException::class, 'Stok buku ini sedang habis.');
});

test('anggota yang nonaktif tidak dapat meminjam buku', function () {
    $this->user->update(['is_active' => false]);

    expect(fn () => $this->service->borrowBook($this->user, $this->book->id))
        ->toThrow(RuntimeException::class, 'Akun anggota tidak aktif atau tidak ditemukan.');
});

test('batas maksimum 3 pinjaman aktif diterapkan', function () {
    $book2 = Book::create([
        'book_code' => 'BK-TEST-2',
        'title' => 'Basis Data',
        'author_name' => 'Penulis DB',
        'total_stock' => 5,
        'is_active' => true,
    ]);

    $book3 = Book::create([
        'book_code' => 'BK-TEST-3',
        'title' => 'Jaringan',
        'author_name' => 'Penulis Jaringan',
        'total_stock' => 5,
        'is_active' => true,
    ]);

    $book4 = Book::create([
        'book_code' => 'BK-TEST-4',
        'title' => 'Kecerdasan Buatan',
        'author_name' => 'Penulis AI',
        'total_stock' => 5,
        'is_active' => true,
    ]);

    $this->service->borrowBook($this->user, $this->book->id);
    $this->service->borrowBook($this->user, $book2->id);
    $this->service->borrowBook($this->user, $book3->id);

    expect($this->member->fresh()->active_loans_count)->toBe(3);

    expect(fn () => $this->service->borrowBook($this->user, $book4->id))
        ->toThrow(RuntimeException::class, 'Batas maksimum peminjaman aktif (3 buku) telah tercapai.');
});

test('pinjaman aktif duplikat untuk buku yang sama oleh anggota yang sama ditolak', function () {
    $bookMultiStock = Book::create([
        'book_code' => 'BK-MULTI',
        'title' => 'Buku Banyak Stok',
        'author_name' => 'Penulis',
        'total_stock' => 10,
        'is_active' => true,
    ]);

    $this->service->borrowBook($this->user, $bookMultiStock->id);

    expect(fn () => $this->service->borrowBook($this->user, $bookMultiStock->id))
        ->toThrow(RuntimeException::class, 'Anda masih memiliki peminjaman aktif untuk buku ini.');
});

test('pengembalian buku menambah stok tersedia tepat satu eksemplar', function () {
    $item = $this->service->borrowBook($this->user, $this->book->id);
    expect($this->book->fresh()->available_stock)->toBe(0);

    $returnedItem = $this->service->returnBook($item->id);

    expect($returnedItem->status)->toBe('returned')
        ->and($returnedItem->returned_at)->not->toBeNull()
        ->and($this->book->fresh()->available_stock)->toBe(1);
});

test('pengembalian berulang ditolak dan tidak mengubah stok lagi', function () {
    $item = $this->service->borrowBook($this->user, $this->book->id);
    $this->service->returnBook($item->id);

    expect($this->book->fresh()->available_stock)->toBe(1);

    expect(fn () => $this->service->returnBook($item->id))
        ->toThrow(RuntimeException::class, 'Hanya peminjaman dengan status aktif (dipinjam) yang dapat diproses pengembaliannya.');

    expect($this->book->fresh()->available_stock)->toBe(1);
});

test('pengembalian tepat pada tanggal jatuh tempo menghasilkan denda nol rupiah', function () {
    $loan = Loan::create([
        'loan_code' => 'PJ-DUE-01',
        'member_id' => $this->member->id,
        'requested_at' => Carbon::parse('2026-11-01 10:00:00'),
    ]);

    $item = LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $this->book->id,
        'status' => 'borrowed',
        'borrowed_at' => Carbon::parse('2026-11-01 10:00:00'),
        'due_on' => '2026-11-08',
        'daily_fine_rate' => 1000,
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-08 15:30:00'));

    $returnedItem = $this->service->returnBook($item->id);

    expect($returnedItem->days_late)->toBe(0)
        ->and($returnedItem->calculated_fine)->toBe(0)
        ->and($returnedItem->fine->final_amount)->toBe(0);

    Carbon::setTestNow();
});

test('pengembalian terlambat satu hari kalender menghasilkan denda satu kali tarif harian (Rp 1.000)', function () {
    $loan = Loan::create([
        'loan_code' => 'PJ-LATE-1',
        'member_id' => $this->member->id,
        'requested_at' => Carbon::parse('2026-11-01 10:00:00'),
    ]);

    $item = LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $this->book->id,
        'status' => 'borrowed',
        'borrowed_at' => Carbon::parse('2026-11-01 10:00:00'),
        'due_on' => '2026-11-08',
        'daily_fine_rate' => 1000,
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-09 09:00:00'));

    $returnedItem = $this->service->returnBook($item->id);

    expect($returnedItem->days_late)->toBe(1)
        ->and($returnedItem->calculated_fine)->toBe(1000)
        ->and($returnedItem->fine->final_amount)->toBe(1000);

    Carbon::setTestNow();
});

test('denda final tidak berubah setelah pengembalian meskipun waktu terus berjalan', function () {
    $loan = Loan::create([
        'loan_code' => 'PJ-LOCK-1',
        'member_id' => $this->member->id,
        'requested_at' => Carbon::parse('2026-11-01 10:00:00'),
    ]);

    $item = LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $this->book->id,
        'status' => 'borrowed',
        'borrowed_at' => Carbon::parse('2026-11-01 10:00:00'),
        'due_on' => '2026-11-08',
        'daily_fine_rate' => 1000,
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-10 14:00:00'));
    $returnedItem = $this->service->returnBook($item->id);
    expect($returnedItem->calculated_fine)->toBe(2000);

    Carbon::setTestNow(Carbon::parse('2026-12-10 14:00:00'));

    expect($returnedItem->fresh()->calculated_fine)->toBe(2000)
        ->and($returnedItem->fresh()->fine->final_amount)->toBe(2000);

    Carbon::setTestNow();
});

test('perubahan tarif baru di konfigurasi tidak mengubah tarif snapshot transaksi lama', function () {
    $item = $this->service->borrowBook($this->user, $this->book->id);
    expect($item->daily_fine_rate)->toBe(1000);

    $this->setting->update(['daily_fine_rate' => 5000]);

    expect($item->fresh()->daily_fine_rate)->toBe(1000);
});

test('riwayat peminjaman anggota di portal anggota hanya memuat data miliknya sendiri', function () {
    $userOther = User::create([
        'name' => 'Anggota Lain',
        'email' => 'lain@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $memberOther = Member::create([
        'user_id' => $userOther->id,
        'membership_number' => 'NIM-LAIN',
        'student_number' => 'NIM-LAIN',
        'joined_on' => now()->toDateString(),
    ]);

    $this->service->borrowBook($this->user, $this->book->id);

    $this->actingAs($userOther);

    $response = $this->get(route('member.peminjaman.index'));
    $response->assertOk();
    $response->assertSee('Belum Ada Transaksi');
    $response->assertDontSee('NIM-BUDI');
});

test('anggota tidak dapat melihat detail peminjaman milik anggota lain', function () {
    $userOther = User::create([
        'name' => 'Anggota Kedua',
        'email' => 'kedua@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    Member::create([
        'user_id' => $userOther->id,
        'membership_number' => 'NIM-KEDUA',
        'student_number' => 'NIM-KEDUA',
        'joined_on' => now()->toDateString(),
    ]);

    $item = $this->service->borrowBook($this->user, $this->book->id);

    $this->actingAs($userOther);
    $response = $this->get(route('member.peminjaman.show', $item->id));
    $response->assertNotFound();
});
