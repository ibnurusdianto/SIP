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
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->setting = LendingSetting::create([
        'loan_duration_days' => 7,
        'max_active_loans' => 5,
        'daily_fine_rate' => 1000,
        'timezone' => 'Asia/Jakarta',
    ]);

    $this->admin = User::create([
        'name' => 'Hasna Admin',
        'email' => 'hasna_test@sip.test',
        'password' => Hash::make('password'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->category = Category::create(['name' => 'Teknologi']);

    $this->memberUser1 = User::create([
        'name' => 'Member Satu',
        'email' => 'member1@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->member1 = Member::create([
        'user_id' => $this->memberUser1->id,
        'membership_number' => 'MEM-001',
        'student_number' => 'NIM-001',
        'joined_on' => now()->toDateString(),
    ]);

    $this->memberUser2 = User::create([
        'name' => 'Member Dua',
        'email' => 'member2@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->member2 = Member::create([
        'user_id' => $this->memberUser2->id,
        'membership_number' => 'MEM-002',
        'student_number' => 'NIM-002',
        'joined_on' => now()->toDateString(),
    ]);
});

test('pagination pada daftar buku admin mendukung whitelist per_page dan nilai tidak sah kembali ke default', function () {
    for ($i = 1; $i <= 15; $i++) {
        Book::create([
            'category_id' => $this->category->id,
            'book_code' => "BK-PAGE-{$i}",
            'title' => "Buku Halaman {$i}",
            'author_name' => 'Penulis',
            'total_stock' => 2,
            'is_active' => true,
        ]);
    }

    $responseDefault = $this->actingAs($this->admin)->get(route('admin.buku.index'));
    $responseDefault->assertOk();
    $booksDefault = $responseDefault->viewData('books');
    expect($booksDefault->perPage())->toBe(10)
        ->and($booksDefault->total())->toBe(15)
        ->and($booksDefault->lastPage())->toBe(2);

    $response25 = $this->actingAs($this->admin)->get(route('admin.buku.index', ['per_page' => 25]));
    $response25->assertOk();
    expect($response25->viewData('books')->perPage())->toBe(25);

    $responseInvalid = $this->actingAs($this->admin)->get(route('admin.buku.index', ['per_page' => 9999]));
    $responseInvalid->assertOk();
    expect($responseInvalid->viewData('books')->perPage())->toBe(10);
});

test('akses halaman di luar batas mengarahkan pengguna ke halaman terakhir yang valid', function () {
    for ($i = 1; $i <= 12; $i++) {
        Book::create([
            'category_id' => $this->category->id,
            'book_code' => "BK-REDIR-{$i}",
            'title' => "Buku Redir {$i}",
            'author_name' => 'Penulis',
            'total_stock' => 1,
            'is_active' => true,
        ]);
    }

    $response = $this->actingAs($this->admin)->get(route('admin.buku.index', ['page' => 999]));
    $response->assertRedirect(route('admin.buku.index', ['page' => 2]));
});

test('riwayat peminjaman pada detail anggota menggunakan paginator terpisah dengan loans_page', function () {
    $book = Book::create([
        'category_id' => $this->category->id,
        'book_code' => 'BK-LOANS-MEMBER',
        'title' => 'Buku Riwayat Member',
        'author_name' => 'Penulis',
        'total_stock' => 20,
        'is_active' => true,
    ]);

    for ($i = 1; $i <= 12; $i++) {
        $loan = Loan::create([
            'loan_code' => "PJ-MEM-{$i}",
            'member_id' => $this->member1->id,
            'requested_at' => now(),
        ]);

        LoanItem::create([
            'loan_id' => $loan->id,
            'book_id' => $book->id,
            'status' => 'returned',
            'borrowed_at' => now()->subDays(5),
            'due_on' => now()->addDays(2)->toDateString(),
            'returned_at' => now(),
        ]);
    }

    $response = $this->actingAs($this->admin)->get(route('admin.anggota.show', $this->member1->id));
    $response->assertOk();
    $loanItems = $response->viewData('loanItems');
    expect($loanItems->getPageName())->toBe('loans_page')
        ->and($loanItems->total())->toBe(12)
        ->and($loanItems->perPage())->toBe(10);
});

test('anggota hanya dapat melihat peminjaman miliknya sendiri dan tidak dapat mengakses data pengguna lain', function () {
    $book = Book::create([
        'category_id' => $this->category->id,
        'book_code' => 'BK-ISOLASI',
        'title' => 'Buku Isolasi',
        'author_name' => 'Penulis',
        'total_stock' => 5,
        'is_active' => true,
    ]);

    $loan1 = Loan::create([
        'loan_code' => 'PJ-MEMBER1-ONLY',
        'member_id' => $this->member1->id,
        'requested_at' => now(),
    ]);
    $item1 = LoanItem::create([
        'loan_id' => $loan1->id,
        'book_id' => $book->id,
        'status' => 'borrowed',
        'borrowed_at' => now(),
        'due_on' => now()->addDays(7)->toDateString(),
    ]);

    $loan2 = Loan::create([
        'loan_code' => 'PJ-MEMBER2-ONLY',
        'member_id' => $this->member2->id,
        'requested_at' => now(),
    ]);
    $item2 = LoanItem::create([
        'loan_id' => $loan2->id,
        'book_id' => $book->id,
        'status' => 'borrowed',
        'borrowed_at' => now(),
        'due_on' => now()->addDays(7)->toDateString(),
    ]);

    $response = $this->actingAs($this->memberUser1)->get(route('member.peminjaman.index'));
    $response->assertOk()
        ->assertSee('PJ-MEMBER1-ONLY')
        ->assertDontSee('PJ-MEMBER2-ONLY');

    $this->actingAs($this->memberUser1)
        ->get(route('member.peminjaman.show', $item2->id))
        ->assertNotFound();
});

test('ekspor pdf laporan mencakup seluruh hasil filter dan tidak dibatasi pagination aktif', function () {
    $book = Book::create([
        'category_id' => $this->category->id,
        'book_code' => 'BK-PDF-TEST',
        'title' => 'Buku PDF Test',
        'author_name' => 'Penulis',
        'total_stock' => 50,
        'is_active' => true,
    ]);

    for ($i = 1; $i <= 20; $i++) {
        $loan = Loan::create([
            'loan_code' => sprintf('PJ-PDF-%04d', $i),
            'member_id' => $this->member1->id,
            'requested_at' => now(),
        ]);

        LoanItem::create([
            'loan_id' => $loan->id,
            'book_id' => $book->id,
            'status' => 'returned',
            'borrowed_at' => now()->subDays(5),
            'due_on' => now()->addDays(2)->toDateString(),
            'returned_at' => now(),
        ]);
    }

    $responsePdf = $this->actingAs($this->admin)->get(route('admin.laporan.pdf', ['page' => 1]));
    $responsePdf->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $responseHtml = $this->actingAs($this->admin)->get(route('admin.laporan.index'));
    $responseHtml->assertOk();
    expect($responseHtml->viewData('totalTransactions'))->toBe(20)
        ->and($responseHtml->viewData('reportItems')->total())->toBe(20)
        ->and($responseHtml->viewData('reportItems')->count())->toBe(15);
});
