<?php

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Fine;
use App\Models\LendingSetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->setting = LendingSetting::create([
        'loan_duration_days' => 7,
        'max_active_loans' => 3,
        'daily_fine_rate' => 1000,
        'timezone' => 'Asia/Jakarta',
    ]);

    $this->admin = User::create([
        'name' => 'Hasna Putri Ramadhani',
        'email' => 'hasna@sip.test',
        'password' => Hash::make('password'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->category = Category::create([
        'name' => 'Teknologi Informasi',
    ]);

    $this->book = Book::create([
        'category_id' => $this->category->id,
        'book_code' => 'BK-0001',
        'title' => 'Struktur Data & Algoritma',
        'author_name' => 'Penulis Data',
        'total_stock' => 5,
        'is_active' => true,
    ]);

    $this->copy = BookCopy::create([
        'book_id' => $this->book->id,
        'inventory_code' => 'BK-0001-001',
        'inventory_status' => 'circulating',
    ]);

    $this->memberUser = User::create([
        'name' => 'Andi Mahasiswa',
        'email' => 'andi@mahasiswa.test',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->member = Member::create([
        'user_id' => $this->memberUser->id,
        'membership_number' => 'M-001',
        'student_number' => '2024001',
        'joined_on' => now()->toDateString(),
    ]);

    $this->loan = Loan::create([
        'loan_code' => 'PJ-TEST-0001',
        'member_id' => $this->member->id,
        'requested_at' => now(),
    ]);

    $this->loanItem = LoanItem::create([
        'loan_id' => $this->loan->id,
        'book_id' => $this->book->id,
        'book_copy_id' => $this->copy->id,
        'status' => 'returned',
        'borrowed_at' => now()->subDays(5),
        'due_on' => now()->addDays(2)->toDateString(),
        'returned_at' => now(),
        'daily_fine_rate' => 1000,
    ]);

    $this->fine = Fine::create([
        'loan_item_id' => $this->loanItem->id,
        'final_amount' => 0,
        'payment_status' => 'paid',
        'paid_at' => now(),
    ]);

    $this->notification = Notification::create([
        'user_id' => $this->memberUser->id,
        'loan_item_id' => $this->loanItem->id,
        'type' => 'overdue',
        'title' => 'Peringatan',
        'message' => 'Segera kembalikan buku',
    ]);

    if (Schema::hasTable('sessions')) {
        DB::table('sessions')->insert([
            'id' => 'test-session-admin',
            'user_id' => $this->admin->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'dummy',
            'last_activity' => time(),
        ]);
        DB::table('sessions')->insert([
            'id' => 'test-session-member',
            'user_id' => $this->memberUser->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'dummy',
            'last_activity' => time(),
        ]);
    }
});

test('perintah purge mode dry-run tidak menghapus data apapun', function () {
    $this->artisan('library:purge-members-loans', ['--dry-run' => true])
        ->expectsOutputToContain('Mode Dry-Run selesai. Tidak ada data yang dihapus.')
        ->assertSuccessful();

    expect(User::where('role', 'member')->count())->toBe(1)
        ->and(Member::count())->toBe(1)
        ->and(Loan::count())->toBe(1)
        ->and(LoanItem::count())->toBe(1)
        ->and(Fine::count())->toBe(1)
        ->and(Notification::count())->toBe(1);
});

test('perintah purge mode execute menghapus anggota dan transaksi tetapi menjaga data admin dan master buku', function () {
    $this->artisan('library:purge-members-loans', ['--execute' => true])
        ->expectsOutputToContain('Penghapusan data anggota dan transaksi berhasil diselesaikan dalam transaksi database.')
        ->assertSuccessful();

    expect(User::where('role', 'member')->count())->toBe(0)
        ->and(Member::withTrashed()->count())->toBe(0)
        ->and(Loan::count())->toBe(0)
        ->and(LoanItem::count())->toBe(0)
        ->and(Fine::count())->toBe(0)
        ->and(Notification::count())->toBe(0);

    expect(User::where('role', 'admin')->count())->toBe(1)
        ->and(User::where('id', $this->admin->id)->exists())->toBeTrue()
        ->and(Book::count())->toBe(1)
        ->and(BookCopy::count())->toBe(1)
        ->and(Category::count())->toBe(1);

    if (Schema::hasTable('sessions')) {
        expect(DB::table('sessions')->where('user_id', $this->admin->id)->exists())->toBeTrue()
            ->and(DB::table('sessions')->where('user_id', $this->memberUser->id)->exists())->toBeFalse();
    }
});

test('setelah penghapusan halaman admin peminjaman dan dashboard menampilkan empty state dengan benar', function () {
    $this->artisan('library:purge-members-loans', ['--execute' => true])->assertSuccessful();

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Belum ada transaksi peminjaman.');

    $this->actingAs($this->admin)
        ->get(route('admin.peminjaman.index'))
        ->assertOk()
        ->assertSee('Tidak Ada Transaksi Ditemukan');

    $this->actingAs($this->admin)
        ->get(route('admin.laporan.index'))
        ->assertOk()
        ->assertSee('Tidak Ada Transaksi Sesuai Filter');
});

