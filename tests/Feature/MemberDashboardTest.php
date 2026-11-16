<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\LendingSetting;
use App\Models\Member;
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
        'name' => 'Budi Siswa',
        'email' => 'budi_dashboard@test.com',
        'password' => Hash::make('Password123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->memberRecord = Member::create([
        'user_id' => $this->memberUser->id,
        'membership_number' => 'NIM-DASH-01',
        'student_number' => 'NIM-DASH-01',
        'joined_on' => now()->toDateString(),
    ]);
});

test('dashboard anggota menampilkan bagian Koleksi Buku Baru dengan data yang lengkap', function () {
    $category = Category::create(['name' => 'Teknologi Informasi']);

    $book1 = Book::create([
        'category_id' => $category->id,
        'book_code' => 'BK-DASH-01',
        'isbn' => '978-1111111111',
        'title' => 'Dasar Pemrograman Web Modern',
        'author_name' => 'Ir. Sutrisno, M.Kom',
        'total_stock' => 3,
        'is_active' => true,
    ]);

    $this->actingAs($this->memberUser);

    $response = $this->get(route('member.dashboard'));

    $response->assertOk();
    $response->assertSee('Koleksi Buku Baru');
    $response->assertSee('Dasar Pemrograman Web Modern');
    $response->assertSee('Ir. Sutrisno, M.Kom');
    $response->assertSee('Teknologi Informasi');
    $response->assertSee('Tersedia (3)');
    $response->assertSee('Detail Buku');
    $response->assertSee('Lihat Semua Buku');
    $response->assertSee(route('member.buku.show', $book1->id));
});

test('buku yang habis stoknya menampilkan status habis pada kartu koleksi', function () {
    $category = Category::create(['name' => 'Sains']);

    $bookOutOfStock = Book::create([
        'category_id' => $category->id,
        'book_code' => 'BK-HABIS-01',
        'isbn' => '978-2222222222',
        'title' => 'Fisika Kuantum Lanjutan',
        'author_name' => 'Dr. Hartono',
        'total_stock' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($this->memberUser);

    $response = $this->get(route('member.dashboard'));

    $response->assertOk();
    $response->assertSee('Fisika Kuantum Lanjutan');
    $response->assertSee('Habis');
});

test('anggota nonaktif ditolak oleh middleware saat mengakses dashboard dan diarahkan ke login', function () {
    $inactiveUser = User::create([
        'name' => 'Anggota Nonaktif Dashboard',
        'email' => 'nonaktif_dash@test.com',
        'password' => Hash::make('Password123!'),
        'role' => 'member',
        'is_active' => false,
    ]);

    Member::create([
        'user_id' => $inactiveUser->id,
        'membership_number' => 'NIM-INACT-DASH',
        'student_number' => 'NIM-INACT-DASH',
        'joined_on' => now()->toDateString(),
    ]);

    $this->actingAs($inactiveUser);

    $response = $this->get(route('member.dashboard'));

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('error', 'Akun Anda dinonaktifkan. Silakan hubungi admin.');
});

test('view dashboard menampilkan keterangan akun nonaktif saat isUserActive bernilai false', function () {
    $this->actingAs($this->memberUser);

    $category = Category::create(['name' => 'Bisnis']);
    $book = Book::create([
        'category_id' => $category->id,
        'book_code' => 'BK-NON-01',
        'title' => 'Bisnis Digital',
        'author_name' => 'Penulis Bisnis',
        'total_stock' => 2,
        'is_active' => true,
    ]);

    $view = $this->view('member.dashboard', [
        'user' => $this->memberUser,
        'member' => $this->memberRecord,
        'isUserActive' => false,
        'activeLoansCount' => 0,
        'overdueLoansCount' => 0,
        'totalOngoingEstimatedFine' => 0,
        'activeLoans' => collect(),
        'featuredBooks' => collect([$book]),
        'categories' => collect([$category]),
        'settings' => LendingSetting::first(),
    ]);

    $view->assertSee('Status Akun Anda Sedang Nonaktif');
    $view->assertSee('Akun nonaktif');
});

test('dashboard menampilkan empty state jika tidak ada koleksi buku yang aktif', function () {
    Book::query()->update(['is_active' => false]);

    $this->actingAs($this->memberUser);

    $response = $this->get(route('member.dashboard'));

    $response->assertOk();
    $response->assertSee('Belum ada koleksi buku yang dapat ditampilkan.');
    $response->assertSee('Buka Katalog Buku');
});
