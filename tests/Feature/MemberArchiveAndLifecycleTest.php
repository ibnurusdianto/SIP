<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\Member;
use App\Models\User;
use App\Services\LendingService;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Penguji',
        'email' => 'admin_penguji@test.com',
        'password' => Hash::make('Admin123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);
});

test('1. nonaktifkan mengubah status tetapi tidak mengarsipkan', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Budi Santoso',
        'email' => 'budi_nonaktif@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-TEST-001',
        'student_number' => 'NIM-TEST-001',
        'joined_on' => now()->toDateString(),
    ]);

    $response = $this->patch(route('admin.anggota.deactivate', $member->id));

    $response->assertSessionHas('success', 'Akun anggota berhasil dinonaktifkan.');

    expect($user->fresh()->is_active)->toBeFalse();
    expect($member->fresh()->trashed())->toBeFalse();

    $indexResponse = $this->get(route('admin.anggota.index'));
    $indexResponse->assertOk();
    $indexResponse->assertSee('Budi Santoso');
    $indexResponse->assertSee('Nonaktif');
});

test('2. nonaktifkan berulang tidak menghasilkan pesan perubahan yang menyesatkan', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Citra Lestari',
        'email' => 'citra_ulang@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => false,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-TEST-002',
        'student_number' => 'NIM-TEST-002',
        'joined_on' => now()->toDateString(),
    ]);

    $response = $this->patch(route('admin.anggota.deactivate', $member->id));

    $response->assertSessionHas('info', 'Akun anggota sudah nonaktif.');
    $response->assertSessionMissing('success');
    expect($user->fresh()->is_active)->toBeFalse();
    expect($member->fresh()->trashed())->toBeFalse();
});

test('3. aktifkan bekerja untuk anggota nonaktif yang belum diarsipkan', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Dedi Pratama',
        'email' => 'dedi_aktif@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => false,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-TEST-003',
        'student_number' => 'NIM-TEST-003',
        'joined_on' => now()->toDateString(),
    ]);

    $response = $this->patch(route('admin.anggota.activate', $member->id));

    $response->assertSessionHas('success', 'Akun anggota berhasil diaktifkan.');
    expect($user->fresh()->is_active)->toBeTrue();

    $repeatResponse = $this->patch(route('admin.anggota.activate', $member->id));
    $repeatResponse->assertSessionHas('info', 'Akun anggota sudah aktif.');
});

test('4. arsip menghilangkan anggota dari daftar utama', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Eka Saputra',
        'email' => 'eka_arsip@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-TEST-004',
        'student_number' => 'NIM-TEST-004',
        'joined_on' => now()->toDateString(),
    ]);

    $response = $this->post(route('admin.anggota.archive', $member->id));

    $response->assertRedirect(route('admin.anggota.index'));
    $response->assertSessionHas('success', 'Anggota berhasil diarsipkan.');

    expect($member->fresh()->trashed())->toBeTrue();
    expect($user->fresh()->is_active)->toBeFalse();

    $indexResponse = $this->get(route('admin.anggota.index'));
    $indexResponse->assertOk();
    $indexResponse->assertDontSee('NIM-TEST-004');
});

test('5. anggota diarsipkan muncul di halaman arsip', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Fajar Nugraha',
        'email' => 'fajar_arsip@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => false,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-TEST-005',
        'student_number' => 'NIM-TEST-005',
        'joined_on' => now()->toDateString(),
    ]);

    $member->delete();

    $archiveResponse = $this->get(route('admin.anggota.archive-index'));
    $archiveResponse->assertOk();
    $archiveResponse->assertSee('Fajar Nugraha');
    $archiveResponse->assertSee('NIM-TEST-005');
    $archiveResponse->assertSee('Diarsipkan');

    $searchResponse = $this->get(route('admin.anggota.archive-index', ['search' => 'Fajar']));
    $searchResponse->assertOk();
    $searchResponse->assertSee('NIM-TEST-005');
});

test('6. riwayat transaksi tetap tersedia setelah arsip', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Gita Gutawa',
        'email' => 'gita_riwayat@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-TEST-006',
        'student_number' => 'NIM-TEST-006',
        'joined_on' => now()->toDateString(),
    ]);

    $category = Category::create(['name' => 'Kategori Riwayat Arsip']);
    $book = Book::create([
        'category_id' => $category->id,
        'book_code' => 'BK-ARSIP-006',
        'isbn' => '978-0000000066',
        'title' => 'Buku Riwayat Arsip',
        'author_name' => 'Penulis Arsip',
        'total_stock' => 5,
        'is_active' => true,
    ]);

    $lendingService = app(LendingService::class);
    $loanItem = $lendingService->borrowBook($user, $book->id);

    $loanItem->update([
        'status' => 'returned',
        'returned_at' => now(),
    ]);

    $response = $this->post(route('admin.anggota.archive', $member->id));
    $response->assertSessionHas('success');
    expect($member->fresh()->trashed())->toBeTrue();

    $loansResponse = $this->get(route('admin.peminjaman.index'));
    $loansResponse->assertOk();
    $loansResponse->assertSee('Gita Gutawa');
    $loansResponse->assertSee('NIM-TEST-006');

    $showLoanResponse = $this->get(route('admin.peminjaman.show', $loanItem->id));
    $showLoanResponse->assertOk();
    $showLoanResponse->assertSee('Gita Gutawa');

    $reportResponse = $this->get(route('admin.laporan.index', ['member_id' => $member->id]));
    $reportResponse->assertOk();
    $reportResponse->assertSee('Buku Riwayat Arsip');
});

test('7. anggota dengan pinjaman aktif tidak dapat diarsipkan', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Hadi Purnomo',
        'email' => 'hadi_pinjam@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-TEST-007',
        'student_number' => 'NIM-TEST-007',
        'joined_on' => now()->toDateString(),
    ]);

    $category = Category::create(['name' => 'Kategori Pinjam Aktif']);
    $book = Book::create([
        'category_id' => $category->id,
        'book_code' => 'BK-AKTIF-007',
        'isbn' => '978-0000000077',
        'title' => 'Buku Belum Kembali',
        'author_name' => 'Penulis Pinjam',
        'total_stock' => 5,
        'is_active' => true,
    ]);

    $lendingService = app(LendingService::class);
    $lendingService->borrowBook($user, $book->id);

    $response = $this->post(route('admin.anggota.archive', $member->id));

    $response->assertSessionHas('error');
    expect(session('error'))->toContain('peminjaman aktif');
    expect($member->fresh()->trashed())->toBeFalse();

    $deactivateResponse = $this->patch(route('admin.anggota.deactivate', $member->id));
    $deactivateResponse->assertSessionHas('success', 'Akun anggota berhasil dinonaktifkan.');
    expect($user->fresh()->is_active)->toBeFalse();
    expect($member->fresh()->trashed())->toBeFalse();
});

test('8. anggota diarsipkan tidak dapat mengakses fitur internal meskipun memiliki sesi lama', function () {
    $user = User::create([
        'name' => 'Indah Permata',
        'email' => 'indah_sesi@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-TEST-008',
        'student_number' => 'NIM-TEST-008',
        'joined_on' => now()->toDateString(),
    ]);

    $this->actingAs($this->admin);
    $this->post(route('admin.anggota.archive', $member->id));
    expect($member->fresh()->trashed())->toBeTrue();
    expect($user->fresh()->is_active)->toBeFalse();

    $this->actingAs($user);
    $response = $this->get(route('member.dashboard'));
    $response->assertRedirect(route('login'));

    $bookResponse = $this->get(route('member.buku.index'));
    $bookResponse->assertRedirect(route('login'));

    $this->post(route('logout'));
    $loginResponse = $this->post(route('login'), [
        'email' => 'indah_sesi@test.com',
        'password' => 'password',
    ]);
    $loginResponse->assertSessionHasErrors('email');
});

test('9. pemulihan mengembalikan anggota dalam status Nonaktif', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Joko Widodo',
        'email' => 'joko_pulih@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-TEST-009',
        'student_number' => 'NIM-TEST-009',
        'joined_on' => now()->toDateString(),
    ]);

    $this->post(route('admin.anggota.archive', $member->id));
    expect($member->fresh()->trashed())->toBeTrue();
    expect($user->fresh()->is_active)->toBeFalse();

    $restoreResponse = $this->post(route('admin.anggota.restore', $member->id));
    $restoreResponse->assertRedirect(route('admin.anggota.index'));
    $restoreResponse->assertSessionHas('success');
    expect(session('success'))->toContain('status nonaktif');

    expect($member->fresh()->trashed())->toBeFalse();
    expect($user->fresh()->is_active)->toBeFalse();

    $indexResponse = $this->get(route('admin.anggota.index'));
    $indexResponse->assertSee('Joko Widodo');
    $indexResponse->assertSee('Nonaktif');

    $activateResponse = $this->patch(route('admin.anggota.activate', $member->id));
    $activateResponse->assertSessionHas('success', 'Akun anggota berhasil diaktifkan.');
    expect($user->fresh()->is_active)->toBeTrue();
});

test('10. anggota tidak dapat menjalankan tindakan admin', function () {
    $user = User::create([
        'name' => 'Kiki Amalia',
        'email' => 'kiki_hacker@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-TEST-010',
        'student_number' => 'NIM-TEST-010',
        'joined_on' => now()->toDateString(),
    ]);

    $this->actingAs($user);

    $this->get(route('admin.anggota.index'))->assertRedirect(route('member.dashboard'));
    $this->get(route('admin.anggota.archive-index'))->assertRedirect(route('member.dashboard'));
    $this->post(route('admin.anggota.archive', $member->id))->assertRedirect(route('member.dashboard'));
    $this->post(route('admin.anggota.restore', $member->id))->assertRedirect(route('member.dashboard'));
    $this->patch(route('admin.anggota.deactivate', $member->id))->assertRedirect(route('member.dashboard'));
    $this->patch(route('admin.anggota.activate', $member->id))->assertRedirect(route('member.dashboard'));
});

test('11. endpoint anggota tidak dapat dipakai mengarsipkan akun admin', function () {
    $this->actingAs($this->admin);

    $targetAdmin = User::create([
        'name' => 'Target Admin',
        'email' => 'target_admin@test.com',
        'password' => Hash::make('password'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $response = $this->post("/admin/anggota/{$targetAdmin->id}/arsip");
    $response->assertNotFound();

    expect(User::find($targetAdmin->id)->role)->toBe('admin');
    expect(User::find($targetAdmin->id)->is_active)->toBeTrue();
});

test('12. statistik dashboard sesuai kategori', function () {
    $this->actingAs($this->admin);

    $userActive1 = User::create([
        'name' => 'Aktif Satu',
        'email' => 'aktif1@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);
    Member::create([
        'user_id' => $userActive1->id,
        'membership_number' => 'NIM-STAT-01',
        'student_number' => 'NIM-STAT-01',
        'joined_on' => now()->toDateString(),
    ]);

    $userActive2 = User::create([
        'name' => 'Aktif Dua',
        'email' => 'aktif2@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);
    Member::create([
        'user_id' => $userActive2->id,
        'membership_number' => 'NIM-STAT-02',
        'student_number' => 'NIM-STAT-02',
        'joined_on' => now()->toDateString(),
    ]);

    $userInactive = User::create([
        'name' => 'Nonaktif Satu',
        'email' => 'nonaktif1@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => false,
    ]);
    Member::create([
        'user_id' => $userInactive->id,
        'membership_number' => 'NIM-STAT-03',
        'student_number' => 'NIM-STAT-03',
        'joined_on' => now()->toDateString(),
    ]);

    $userArchived = User::create([
        'name' => 'Arsip Satu',
        'email' => 'arsip1@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => false,
    ]);
    $archivedMember = Member::create([
        'user_id' => $userArchived->id,
        'membership_number' => 'NIM-STAT-04',
        'student_number' => 'NIM-STAT-04',
        'joined_on' => now()->toDateString(),
    ]);
    $archivedMember->delete();

    $response = $this->get(route('admin.dashboard'));
    $response->assertOk();
    $response->assertViewHas('anggotaAktif', 2);
    $response->assertViewHas('anggotaNonaktif', 1);
    $response->assertViewHas('anggotaArsip', 1);
    $response->assertViewHas('totalAnggota', 2);
});

test('13. pengarsipan berulang ditangani dengan benar', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Lina Marlina',
        'email' => 'lina_ganda@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-TEST-013',
        'student_number' => 'NIM-TEST-013',
        'joined_on' => now()->toDateString(),
    ]);

    $firstResponse = $this->post(route('admin.anggota.archive', $member->id));
    $firstResponse->assertSessionHas('success');
    expect($member->fresh()->trashed())->toBeTrue();

    $secondResponse = $this->post(route('admin.anggota.archive', $member->id));
    $secondResponse->assertSessionHas('info', 'Anggota sudah berada dalam arsip.');
    expect($member->fresh()->trashed())->toBeTrue();
});
