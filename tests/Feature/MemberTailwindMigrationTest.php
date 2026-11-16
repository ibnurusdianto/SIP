<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\LendingSetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    LendingSetting::firstOrCreate(
        ['id' => 1],
        [
            'loan_duration_days' => 7,
            'max_active_loans' => 3,
            'daily_fine_rate' => 1000,
            'timezone' => 'Asia/Jakarta',
        ]
    );

    $this->memberUser = User::create([
        'name' => 'Hasna Mahasiswi',
        'email' => 'hasna_member@test.com',
        'password' => Hash::make('Password123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->memberRecord = Member::create([
        'user_id' => $this->memberUser->id,
        'membership_number' => 'NIM-TW-01',
        'student_number' => 'NIM-TW-01',
        'study_program' => 'Teknik Informatika',
        'joined_on' => now()->toDateString(),
    ]);

    $this->category = Category::create(['name' => 'Teknologi Informasi']);

    $this->book = Book::create([
        'category_id' => $this->category->id,
        'book_code' => 'BK-TW-01',
        'isbn' => '978-602-0000-01',
        'title' => 'Struktur Data dan Algoritma',
        'author_name' => 'Dosen Informatika',
        'total_stock' => 5,
        'is_active' => true,
    ]);
});

test('area anggota tidak memuat bootstrap css, bootstrap js, maupun bootstrap icons cdn', function () {
    $this->actingAs($this->memberUser);

    $response = $this->get(route('member.dashboard'));

    $response->assertOk();
    $response->assertDontSee('cdn.jsdelivr.net/npm/bootstrap@', false);
    $response->assertDontSee('bootstrap.bundle.min.js', false);
    $response->assertDontSee('bootstrap-icons', false);
    $response->assertDontSee('bi bi-', false);
    $response->assertSee('build/assets/app', false);
});

test('halaman katalog buku anggota menggunakan tailwind dan paginasi yang valid', function () {
    $this->actingAs($this->memberUser);

    $response = $this->get(route('member.buku.index'));

    $response->assertOk();
    $response->assertSee('Katalog Buku Perpustakaan');
    $response->assertSee('Struktur Data dan Algoritma');
    $response->assertDontSee('pagination::bootstrap-5');
    $response->assertDontSee('bi bi-', false);
});

test('halaman detail buku anggota menyajikan modal konfirmasi tanpa bootstrap js', function () {
    $this->actingAs($this->memberUser);

    $response = $this->get(route('member.buku.show', $this->book->id));

    $response->assertOk();
    $response->assertSee('Detail Buku - ' . $this->book->title);
    $response->assertSee('Pinjam Buku Ini');
    $response->assertSee('data-modal-target="#confirmBorrowModal"', false);
    $response->assertDontSee('data-bs-toggle="modal"', false);
    $response->assertDontSee('data-bs-target="#confirmBorrowModal"', false);
    $response->assertDontSee('bi bi-', false);
});

test('halaman peminjaman dan rincian transaksi anggota bebas dari class dan icon bootstrap', function () {
    $this->actingAs($this->memberUser);

    $loan = Loan::create([
        'loan_code' => 'PJ-TW-TEST-01',
        'member_id' => $this->memberRecord->id,
        'requested_at' => now(),
    ]);

    $item = LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $this->book->id,
        'status' => 'borrowed',
        'borrowed_at' => now(),
        'due_on' => now()->addDays(7)->toDateString(),
    ]);

    $responseIndex = $this->get(route('member.peminjaman.index'));
    $responseIndex->assertOk();
    $responseIndex->assertSee('PJ-TW-TEST-01');
    $responseIndex->assertDontSee('bi bi-', false);
    $responseIndex->assertDontSee('pagination::bootstrap-5');

    $responseShow = $this->get(route('member.peminjaman.show', $item->id));
    $responseShow->assertOk();
    $responseShow->assertSee('PJ-TW-TEST-01');
    $responseShow->assertSee('Informasi Peminjaman');
    $responseShow->assertDontSee('bi bi-', false);
});

test('halaman notifikasi dan edit profil anggota termigrasi penuh ke tailwind', function () {
    $this->actingAs($this->memberUser);

    Notification::create([
        'user_id' => $this->memberUser->id,
        'type' => 'reminder',
        'title' => 'Pengingat Batas Pengembalian',
        'message' => 'Buku Anda mendekati batas waktu jatuh tempo.',
    ]);

    $responseNotif = $this->get(route('member.notifikasi.index'));
    $responseNotif->assertOk();
    $responseNotif->assertSee('Notifikasi Perpustakaan');
    $responseNotif->assertSee('Pengingat Batas Pengembalian');
    $responseNotif->assertDontSee('bi bi-', false);

    $responseProfile = $this->get(route('member.profile.edit'));
    $responseProfile->assertOk();
    $responseProfile->assertSee('Profil Saya');
    $responseProfile->assertSee('Ubah Kata Sandi');
    $responseProfile->assertSee($this->memberUser->initial);
    $responseProfile->assertDontSee('bi bi-', false);
});

test('area admin tetap mempertahankan adminlte dan dependensinya tanpa regresi', function () {
    $admin = User::create([
        'name' => 'Admin Utama',
        'email' => 'admin_tw_check@test.com',
        'password' => Hash::make('Password123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->actingAs($admin);

    $response = $this->get(route('admin.dashboard'));
    $response->assertOk();
    $response->assertSee('css/adminlte.css', false);
    $response->assertSee('bootstrap-icons', false);
    $response->assertSee('js/adminlte.js', false);
});
