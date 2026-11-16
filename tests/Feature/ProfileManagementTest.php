<?php

use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Utama',
        'email' => 'admin_profile@test.com',
        'password' => Hash::make('AdminPass123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->memberUser = User::create([
        'name' => 'Anggota Mahasiswa',
        'email' => 'member_profile@test.com',
        'password' => Hash::make('MemberPass123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->memberRecord = Member::create([
        'user_id' => $this->memberUser->id,
        'membership_number' => 'NIM-PROF-01',
        'student_number' => 'NIM-PROF-01',
        'study_program' => 'S1 Sistem Informasi',
        'phone_number' => '08123456789',
        'address' => 'Jl. Kaliurang KM 5',
        'joined_on' => now()->toDateString(),
    ]);
});

test('tamu tidak dapat mengakses endpoint profil admin atau anggota', function () {
    $this->get(route('admin.profile.edit'))->assertRedirect(route('login'));
    $this->put(route('admin.profile.update'))->assertRedirect(route('login'));
    $this->put(route('admin.profile.password'))->assertRedirect(route('login'));

    $this->get(route('member.profile.edit'))->assertRedirect(route('login'));
    $this->put(route('member.profile.update'))->assertRedirect(route('login'));
    $this->put(route('member.profile.password'))->assertRedirect(route('login'));
});

test('admin dapat memperbarui informasi profil sendiri dengan email sendiri tetap lolos', function () {
    $this->actingAs($this->admin);

    $response = $this->put(route('admin.profile.update'), [
        'name' => 'Admin Utama Diperbarui',
        'email' => 'admin_profile@test.com',
    ]);

    $response->assertRedirect(route('admin.profile.edit'));
    $response->assertSessionHas('profile_success');

    $this->admin->refresh();
    expect($this->admin->name)->toBe('Admin Utama Diperbarui')
        ->and($this->admin->email)->toBe('admin_profile@test.com');
});

test('anggota dapat memperbarui profil sendiri beserta data nomor telepon alamat dan program studi', function () {
    $this->actingAs($this->memberUser);

    $response = $this->put(route('member.profile.update'), [
        'name' => 'Anggota Diperbarui',
        'email' => 'member_profile@test.com',
        'phone_number' => '08987654321',
        'address' => 'Jl. Gejayan No. 10',
        'study_program' => 'S1 Teknik Informatika',
    ]);

    $response->assertRedirect(route('member.profile.edit'));
    $response->assertSessionHas('profile_success');

    $this->memberUser->refresh();
    $this->memberRecord->refresh();

    expect($this->memberUser->name)->toBe('Anggota Diperbarui')
        ->and($this->memberRecord->phone_number)->toBe('08987654321')
        ->and($this->memberRecord->address)->toBe('Jl. Gejayan No. 10')
        ->and($this->memberRecord->study_program)->toBe('S1 Teknik Informatika');
});

test('email milik akun lain ditolak saat update profil admin maupun anggota', function () {
    $this->actingAs($this->memberUser);

    $response = $this->from(route('member.profile.edit'))->put(route('member.profile.update'), [
        'name' => 'Anggota Mencuri Email',
        'email' => 'admin_profile@test.com',
    ]);

    $response->assertRedirect(route('member.profile.edit'));
    $response->assertSessionHasErrors('email', null, 'updateProfile');

    expect($this->memberUser->fresh()->email)->toBe('member_profile@test.com');
});

test('role dan status aktif tidak dapat diubah melalui manipulasi payload profil', function () {
    $this->actingAs($this->memberUser);

    $response = $this->put(route('member.profile.update'), [
        'name' => 'Anggota Hack Role',
        'email' => 'member_profile@test.com',
        'role' => 'admin',
        'is_active' => false,
        'student_number' => 'HACKED-NIM',
    ]);

    $response->assertRedirect(route('member.profile.edit'));

    $this->memberUser->refresh();
    $this->memberRecord->refresh();

    expect($this->memberUser->role)->toBe('member')
        ->and($this->memberUser->is_active)->toBeTrue()
        ->and($this->memberRecord->student_number)->toBe('NIM-PROF-01');
});

test('pengguna tidak dapat memperbarui profil akun orang lain', function () {
    $otherMember = User::create([
        'name' => 'Korban Akun',
        'email' => 'korban@test.com',
        'password' => Hash::make('KorbanPass123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    Member::create([
        'user_id' => $otherMember->id,
        'membership_number' => 'NIM-KORBAN',
        'student_number' => 'NIM-KORBAN',
        'joined_on' => now()->toDateString(),
    ]);

    $this->actingAs($this->memberUser);

    $response = $this->put(route('member.profile.update'), [
        'user_id' => $otherMember->id,
        'id' => $otherMember->id,
        'name' => 'Nama Baru Milik Sendiri Saja',
        'email' => 'member_profile@test.com',
    ]);

    $response->assertRedirect(route('member.profile.edit'));

    expect($otherMember->fresh()->name)->toBe('Korban Akun')
        ->and($this->memberUser->fresh()->name)->toBe('Nama Baru Milik Sendiri Saja');
});

test('pembaruan password menolak password saat ini yang salah', function () {
    $this->actingAs($this->memberUser);

    $response = $this->from(route('member.profile.edit'))->put(route('member.profile.password'), [
        'current_password' => 'KataSandiSalah!',
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ]);

    $response->assertRedirect(route('member.profile.edit'));
    $response->assertSessionHasErrors('current_password', null, 'updatePassword');

    expect(Hash::check('MemberPass123!', $this->memberUser->fresh()->password_hash))->toBeTrue();
});

test('pembaruan password menolak konfirmasi password yang tidak cocok', function () {
    $this->actingAs($this->memberUser);

    $response = $this->from(route('member.profile.edit'))->put(route('member.profile.password'), [
        'current_password' => 'MemberPass123!',
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBeda456!',
    ]);

    $response->assertRedirect(route('member.profile.edit'));
    $response->assertSessionHasErrors('password', null, 'updatePassword');

    expect(Hash::check('MemberPass123!', $this->memberUser->fresh()->password_hash))->toBeTrue();
});

test('pembaruan password berhasil menyimpan password baru dalam bentuk hash dan memungkinkan login ulang', function () {
    $this->actingAs($this->memberUser);

    $response = $this->put(route('member.profile.password'), [
        'current_password' => 'MemberPass123!',
        'password' => 'PasswordBaruGress999!',
        'password_confirmation' => 'PasswordBaruGress999!',
    ]);

    $response->assertRedirect(route('member.profile.edit'));
    $response->assertSessionHas('password_success');

    $this->memberUser->refresh();
    expect(Hash::check('PasswordBaruGress999!', $this->memberUser->password_hash))->toBeTrue()
        ->and($this->memberUser->password_hash)->not->toBe('PasswordBaruGress999!');
});

test('pembaruan profil biasa tidak mengubah password akun', function () {
    $this->actingAs($this->memberUser);
    $originalPasswordHash = $this->memberUser->password_hash;

    $response = $this->put(route('member.profile.update'), [
        'name' => 'Nama Anggota Baru',
        'email' => 'member_profile@test.com',
        'password' => 'HackedPassword123!',
    ]);

    $response->assertRedirect(route('member.profile.edit'));

    $this->memberUser->refresh();
    expect($this->memberUser->password_hash)->toBe($originalPasswordHash)
        ->and(Hash::check('MemberPass123!', $this->memberUser->password_hash))->toBeTrue();
});
