<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\LendingSetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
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
        'name' => 'Admin Hasna',
        'email' => 'hasna_brand_test@sip.test',
        'password' => Hash::make('password'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->category = Category::create(['name' => 'Sains & Teknologi']);

    $this->memberUser = User::create([
        'name' => 'Rian Kurniawan',
        'email' => 'rian_test@sip.test',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->member = Member::create([
        'user_id' => $this->memberUser->id,
        'membership_number' => 'MEM-BRAND-01',
        'student_number' => 'NIM-2026-001',
        'joined_on' => now()->toDateString(),
    ]);

    $this->book = Book::create([
        'category_id' => $this->category->id,
        'book_code' => 'BK-BRAND-001',
        'title' => 'Algoritma dan Pemrograman Modern',
        'author_name' => 'Budi Raharjo',
        'total_stock' => 5,
        'is_active' => true,
    ]);
});

test('sidebar brand menampilkan identitas aplikasi dengan named route dan atribut aksesibilitas yang tepat', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertSee('sip-sidebar-brand');
    $response->assertSee('sip-brand-link');
    $response->assertSee('sip-brand-icon');
    $response->assertSee('sip-brand-text');
    $response->assertSee('SIP Perpustakaan');
    $response->assertSee('Panel Admin');
    $response->assertSee('aria-label="SIP Perpustakaan — Dashboard Admin"', false);
    $response->assertSee('bi-book-half');
    $response->assertSee('css/admin-components.css');
    $response->assertSee('sidebar-mini');
    $response->assertSee(route('admin.dashboard'));
});

test('dashboard menampilkan empty state transaksi terbaru ketika belum ada peminjaman', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertSee('Transaksi Peminjaman Terbaru');
    $response->assertSee('Pemantauan 10 transaksi peminjaman buku terakhir');
    $response->assertSee('Belum ada transaksi peminjaman untuk ditampilkan.');
    $response->assertSee('Belum ada transaksi peminjaman.');
    $response->assertSee(route('admin.peminjaman.index'));
});

test('dashboard membatasi ringkasan peminjaman tepat maksimum 10 transaksi dengan urutan terbaru', function () {
    for ($i = 1; $i <= 15; $i++) {
        $loan = Loan::create([
            'loan_code' => sprintf('PJ-LIMIT-%03d', $i),
            'member_id' => $this->member->id,
            'requested_at' => now()->subMinutes(15 - $i),
        ]);

        LoanItem::create([
            'loan_id' => $loan->id,
            'book_id' => $this->book->id,
            'status' => 'borrowed',
            'borrowed_at' => now()->subDays(15 - $i),
            'due_on' => now()->addDays(7)->toDateString(),
            'daily_fine_rate' => 1000,
        ]);
    }

    $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

    $response->assertOk();
    $daftarPeminjaman = $response->viewData('daftarPeminjaman');

    expect($daftarPeminjaman)->toHaveCount(10);
    expect($daftarPeminjaman->first()->loan->loan_code)->toBe('PJ-LIMIT-015');
    expect($daftarPeminjaman->last()->loan->loan_code)->toBe('PJ-LIMIT-006');

    $response->assertSee('PJ-LIMIT-015');
    $response->assertSee('PJ-LIMIT-006');
    $response->assertDontSee('PJ-LIMIT-005');
});

test('tampilan transaksi mendukung status dikembalikan terlambat dan dipinjam pada desktop dan mobile', function () {
    $loanReturned = Loan::create([
        'loan_code' => 'PJ-STAT-RET',
        'member_id' => $this->member->id,
        'requested_at' => now()->subDays(10),
    ]);
    LoanItem::create([
        'loan_id' => $loanReturned->id,
        'book_id' => $this->book->id,
        'status' => 'returned',
        'borrowed_at' => now()->subDays(10),
        'due_on' => now()->subDays(3)->toDateString(),
        'returned_at' => now()->subDays(2),
        'daily_fine_rate' => 1000,
    ]);

    $loanOverdue = Loan::create([
        'loan_code' => 'PJ-STAT-OVD',
        'member_id' => $this->member->id,
        'requested_at' => now()->subDays(12),
    ]);
    LoanItem::create([
        'loan_id' => $loanOverdue->id,
        'book_id' => $this->book->id,
        'status' => 'borrowed',
        'borrowed_at' => now()->subDays(12),
        'due_on' => now()->subDays(2)->toDateString(),
        'daily_fine_rate' => 1000,
    ]);

    $loanActive = Loan::create([
        'loan_code' => 'PJ-STAT-ACT',
        'member_id' => $this->member->id,
        'requested_at' => now(),
    ]);
    $itemActive = LoanItem::create([
        'loan_id' => $loanActive->id,
        'book_id' => $this->book->id,
        'status' => 'borrowed',
        'borrowed_at' => now(),
        'due_on' => now()->addDays(7)->toDateString(),
        'daily_fine_rate' => 1000,
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertSee('PJ-STAT-RET');
    $response->assertSee('Dikembalikan');
    $response->assertSee('PJ-STAT-OVD');
    $response->assertSee('Terlambat');
    $response->assertSee('PJ-STAT-ACT');
    $response->assertSee('Dipinjam');
    $response->assertSee(route('admin.pengembalian.create', $itemActive->id));
    $response->assertSee(route('admin.peminjaman.show', $itemActive->id));
});

test('transaksi dengan anggota atau buku yang diarsipkan tetap ditampilkan dengan aman tanpa galat', function () {
    $archivedUser = User::create([
        'name' => 'Anggota Diarsipkan',
        'email' => 'arsip_user@sip.test',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);
    $archivedMember = Member::create([
        'user_id' => $archivedUser->id,
        'membership_number' => 'MEM-ARSIP-01',
        'student_number' => 'NIM-ARSIP-001',
        'joined_on' => now()->toDateString(),
    ]);

    $archivedBook = Book::create([
        'category_id' => $this->category->id,
        'book_code' => 'BK-ARSIP-001',
        'title' => 'Buku Langka Terarsip',
        'author_name' => 'Penulis Lama',
        'total_stock' => 1,
        'is_active' => true,
    ]);

    $loan = Loan::create([
        'loan_code' => 'PJ-ARSIP-01',
        'member_id' => $archivedMember->id,
        'requested_at' => now(),
    ]);

    $item = LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $archivedBook->id,
        'status' => 'borrowed',
        'borrowed_at' => now(),
        'due_on' => now()->addDays(7)->toDateString(),
    ]);

    $archivedMember->delete();
    $archivedBook->delete();

    $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertSee('Anggota Diarsipkan');
    $response->assertSee('Buku Langka Terarsip');
    $response->assertSee('Diarsipkan');
});
