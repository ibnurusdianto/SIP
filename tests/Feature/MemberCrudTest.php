<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Hasna Admin',
        'email' => 'admin@test.com',
        'password' => Hash::make('Admin123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);
});

test('admin dapat menambah anggota mahasiswa dengan validasi email dan NIM unik', function () {
    $this->actingAs($this->admin);

    $response = $this->post(route('admin.anggota.store'), [
        'name' => 'Ahmad Dahlan',
        'email' => 'ahmad@mahasiswa.test',
        'student_number' => 'NIM1001',
        'study_program' => 'Informatika',
        'phone_number' => '0812345678',
        'address' => 'Yogyakarta',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'is_active' => 1,
    ]);

    $response->assertRedirect(route('admin.anggota.index'));

    $user = User::where('email', 'ahmad@mahasiswa.test')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('member')
        ->and($user->is_active)->toBeTrue();

    $member = Member::where('student_number', 'NIM1001')->first();
    expect($member)->not->toBeNull()
        ->and($member->user_id)->toBe($user->id);

    $duplicateResponse = $this->post(route('admin.anggota.store'), [
        'name' => 'Ahmad Kloning',
        'email' => 'ahmad@mahasiswa.test',
        'student_number' => 'NIM1001',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $duplicateResponse->assertSessionHasErrors(['email', 'student_number']);
});

test('form CRUD anggota tidak dapat digunakan untuk mengubah akun menjadi admin', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Member Asli',
        'email' => 'asli@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-ASLI',
        'student_number' => 'NIM-ASLI',
        'joined_on' => now()->toDateString(),
    ]);

    $this->put(route('admin.anggota.update', $member->id), [
        'name' => 'Member Diubah',
        'email' => 'asli@test.com',
        'student_number' => 'NIM-ASLI',
        'membership_number' => 'NIM-ASLI',
        'role' => 'admin',
    ]);

    expect($user->fresh()->role)->toBe('member');
});

test('admin dapat mengaktifkan dan menonaktifkan akun anggota', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Member Test',
        'email' => 'member_status@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-STAT',
        'student_number' => 'NIM-STAT',
        'joined_on' => now()->toDateString(),
    ]);

    $this->patch(route('admin.anggota.toggle-status', $member->id));
    expect($user->fresh()->is_active)->toBeFalse();

    $this->patch(route('admin.anggota.toggle-status', $member->id));
    expect($user->fresh()->is_active)->toBeTrue();
});

test('admin dapat mengubah status anggota menjadi nonaktif dan aktif melalui form update anggota', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Member Form Test',
        'email' => 'form_test@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-FORM-01',
        'student_number' => 'NIM-FORM-01',
        'joined_on' => now()->toDateString(),
    ]);

    $responseDeactivate = $this->put(route('admin.anggota.update', $member->id), [
        'name' => 'Member Form Test',
        'email' => 'form_test@test.com',
        'student_number' => 'NIM-FORM-01',
        'membership_number' => 'NIM-FORM-01',
        'is_active' => '0',
    ]);

    $responseDeactivate->assertRedirect(route('admin.anggota.index'));
    expect($user->fresh()->is_active)->toBeFalse();

    $responseActivate = $this->put(route('admin.anggota.update', $member->id), [
        'name' => 'Member Form Test',
        'email' => 'form_test@test.com',
        'student_number' => 'NIM-FORM-01',
        'membership_number' => 'NIM-FORM-01',
        'is_active' => '1',
    ]);

    $responseActivate->assertRedirect(route('admin.anggota.index'));
    expect($user->fresh()->is_active)->toBeTrue();
});

test('update tanpa field is_active mempertahankan status keaktifan user lama', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Member Inactive',
        'email' => 'inactive_partial@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => false,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-PARTIAL',
        'student_number' => 'NIM-PARTIAL',
        'joined_on' => now()->toDateString(),
    ]);

    $response = $this->put(route('admin.anggota.update', $member->id), [
        'name' => 'Member Inactive Updated',
        'email' => 'inactive_partial@test.com',
        'student_number' => 'NIM-PARTIAL',
        'membership_number' => 'NIM-PARTIAL',
    ]);

    $response->assertRedirect(route('admin.anggota.index'));
    expect($user->fresh()->is_active)->toBeFalse()
        ->and($user->fresh()->name)->toBe('Member Inactive Updated');
});

test('nilai status is_active yang tidak valid ditolak oleh validasi', function () {
    $this->actingAs($this->admin);

    $user = User::create([
        'name' => 'Member Invalid Status',
        'email' => 'invalid_status@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $user->id,
        'membership_number' => 'NIM-INVALID-ST',
        'student_number' => 'NIM-INVALID-ST',
        'joined_on' => now()->toDateString(),
    ]);

    $response = $this->from(route('admin.anggota.edit', $member->id))->put(route('admin.anggota.update', $member->id), [
        'name' => 'Member Invalid Status',
        'email' => 'invalid_status@test.com',
        'student_number' => 'NIM-INVALID-ST',
        'membership_number' => 'NIM-INVALID-ST',
        'is_active' => 'bukan_boolean',
    ]);

    $response->assertSessionHasErrors('is_active');
    expect($user->fresh()->is_active)->toBeTrue();
});

test('anggota nonaktif ditolak saat mencoba membuat peminjaman langsung ke endpoint', function () {
    $inactiveUser = User::create([
        'name' => 'Anggota Nonaktif Pinjam',
        'email' => 'nonaktif_pinjam@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => false,
    ]);

    Member::create([
        'user_id' => $inactiveUser->id,
        'membership_number' => 'NIM-NONAKTIF-01',
        'student_number' => 'NIM-NONAKTIF-01',
        'joined_on' => now()->toDateString(),
    ]);

    $category = Category::create(['name' => 'Kategori Uji Status']);
    $book = Book::create([
        'category_id' => $category->id,
        'book_code' => 'BK-NONAKTIF-01',
        'isbn' => '978-0000000001',
        'title' => 'Buku Uji Nonaktif',
        'author_name' => 'Penulis Uji',
        'total_stock' => 5,
        'is_active' => true,
    ]);

    $this->actingAs($inactiveUser);

    $response = $this->post(route('member.peminjaman.store'), [
        'book_id' => $book->id,
    ]);

    $response->assertSessionHas('error');
    expect(LoanItem::where('book_id', $book->id)->count())->toBe(0);
});

test('anggota biasa tidak dapat mengakses route edit admin atau mengubah status akunnya', function () {
    $activeMember = User::create([
        'name' => 'Anggota Aktif Bypass',
        'email' => 'active_bypass@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $activeMember->id,
        'membership_number' => 'NIM-BYPASS-01',
        'student_number' => 'NIM-BYPASS-01',
        'joined_on' => now()->toDateString(),
    ]);

    $this->actingAs($activeMember);

    $responseGet = $this->get(route('admin.anggota.edit', $member->id));
    $responseGet->assertRedirect(route('member.dashboard'));

    $responsePut = $this->put(route('admin.anggota.update', $member->id), [
        'name' => 'Anggota Aktif Diubah',
        'email' => 'active_bypass@test.com',
        'student_number' => 'NIM-BYPASS-01',
        'membership_number' => 'NIM-BYPASS-01',
        'role' => 'admin',
        'is_active' => '0',
    ]);
    $responsePut->assertRedirect(route('member.dashboard'));

    expect($activeMember->fresh()->is_active)->toBeTrue()
        ->and($activeMember->fresh()->role)->toBe('member');
});

test('penonaktifan anggota mempertahankan transaksi dan pinjaman aktifnya', function () {
    $this->actingAs($this->admin);

    $borrowerUser = User::create([
        'name' => 'Anggota Punya Pinjaman',
        'email' => 'punya_pinjaman@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $member = Member::create([
        'user_id' => $borrowerUser->id,
        'membership_number' => 'NIM-PINJAM-01',
        'student_number' => 'NIM-PINJAM-01',
        'joined_on' => now()->toDateString(),
    ]);

    $category = Category::create(['name' => 'Kategori Buku Transaksi']);
    $book = Book::create([
        'category_id' => $category->id,
        'book_code' => 'BK-TRANSAKSI-01',
        'isbn' => '978-0000000099',
        'title' => 'Buku Transaksi Aktif',
        'author_name' => 'Penulis Transaksi',
        'total_stock' => 5,
        'is_active' => true,
    ]);

    $service = app(\App\Services\LendingService::class);
    $loanItem = $service->borrowBook($borrowerUser, $book->id);

    expect($member->loanItems()->count())->toBe(1)
        ->and($loanItem->status)->toBe('borrowed');

    $this->put(route('admin.anggota.update', $member->id), [
        'name' => 'Anggota Punya Pinjaman',
        'email' => 'punya_pinjaman@test.com',
        'student_number' => 'NIM-PINJAM-01',
        'membership_number' => 'NIM-PINJAM-01',
        'is_active' => '0',
    ]);

    expect($borrowerUser->fresh()->is_active)->toBeFalse()
        ->and($member->loanItems()->count())->toBe(1)
        ->and($member->loanItems()->first()->status)->toBe('borrowed');
});
