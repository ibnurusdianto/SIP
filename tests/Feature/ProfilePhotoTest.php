<?php

use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

function makeFakeJpeg(string $name = 'avatar.jpg'): File
{
    $content = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');

    return UploadedFile::fake()->createWithContent($name, $content);
}

function makeFakePng(string $name = 'avatar.png'): File
{
    $content = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent($name, $content);
}

function makeFakeWebp(string $name = 'avatar.webp'): File
{
    $content = base64_decode('UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==');

    return UploadedFile::fake()->createWithContent($name, $content);
}

function makeFakeGif(string $name = 'avatar.gif'): File
{
    $content = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');

    return UploadedFile::fake()->createWithContent($name, $content);
}

function makeFakeSvg(string $name = 'avatar.svg'): File
{
    $content = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><rect width="10" height="10"/></svg>';

    return UploadedFile::fake()->createWithContent($name, $content);
}

function makeOversizedDimensionsImage(string $name = 'oversized.png'): File
{
    $content = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $content = substr_replace($content, pack('NN', 4097, 4097), 16, 8);

    return UploadedFile::fake()->createWithContent($name, $content);
}

function makeOversizedFileSizeJpeg(string $name = 'large.jpg'): File
{
    $header = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
    $content = $header.str_repeat("\0", (2049 * 1024) - strlen($header));

    return UploadedFile::fake()->createWithContent($name, $content);
}

beforeEach(function () {
    Storage::fake('public');

    $this->admin = User::create([
        'name' => 'Admin Hasna',
        'email' => 'admin_hasna@test.com',
        'password' => Hash::make('AdminHasna123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->memberUser = User::create([
        'name' => 'Anggota Hasna',
        'email' => 'member_hasna@test.com',
        'password' => Hash::make('MemberHasna123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->memberRecord = Member::create([
        'user_id' => $this->memberUser->id,
        'membership_number' => 'NIM-HASNA-01',
        'student_number' => 'NIM-HASNA-01',
        'study_program' => 'S1 Sistem Informasi',
        'phone_number' => '08123456789',
        'address' => 'Jl. Kaliurang KM 5',
        'joined_on' => now()->toDateString(),
    ]);
});

test('1. pendaftaran tanpa foto profil berhasil dan photo path bernilai null', function () {
    $response = $this->post(route('daftar'), [
        'name' => 'Pendaftar Baru',
        'email' => 'pendaftar_tanpa_foto@test.com',
        'student_number' => '12345001',
        'study_program' => 'S1 Informatika',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('success');

    $user = User::where('email', 'pendaftar_tanpa_foto@test.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->profile_photo_path)->toBeNull()
        ->and($user->profile_photo_url)->toBeNull()
        ->and($user->hasProfilePhoto())->toBeFalse()
        ->and($user->role)->toBe('member');
});

test('2. pendaftaran dengan file JPEG valid berhasil menyimpan file dan menghubungkan dengan user baru', function () {
    $photo = makeFakeJpeg('profil.jpg');

    $response = $this->post(route('daftar'), [
        'name' => 'Pendaftar JPEG',
        'email' => 'pendaftar_jpeg@test.com',
        'student_number' => '12345002',
        'study_program' => 'S1 Informatika',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'profile_photo' => $photo,
    ]);

    $response->assertRedirect(route('login'));

    $user = User::where('email', 'pendaftar_jpeg@test.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->profile_photo_path)->not->toBeNull()
        ->and(str_starts_with($user->profile_photo_path, 'profile-photos/'))->toBeTrue()
        ->and(Storage::disk('public')->exists($user->profile_photo_path))->toBeTrue()
        ->and($user->hasProfilePhoto())->toBeTrue()
        ->and($user->profile_photo_url)->toContain('/storage/profile-photos/');
});

test('3. pendaftaran dengan file PNG dan WebP valid berhasil', function () {
    $png = makeFakePng('profil.png');
    $responsePng = $this->post(route('daftar'), [
        'name' => 'Pendaftar PNG',
        'email' => 'pendaftar_png@test.com',
        'student_number' => '12345003',
        'study_program' => 'S1 Informatika',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'profile_photo' => $png,
    ]);
    $responsePng->assertRedirect(route('login'));
    $userPng = User::where('email', 'pendaftar_png@test.com')->first();
    expect($userPng)->not->toBeNull()
        ->and(Storage::disk('public')->exists($userPng->profile_photo_path))->toBeTrue();

    $webp = makeFakeWebp('profil.webp');
    $responseWebp = $this->post(route('daftar'), [
        'name' => 'Pendaftar WebP',
        'email' => 'pendaftar_webp@test.com',
        'student_number' => '12345004',
        'study_program' => 'S1 Informatika',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'profile_photo' => $webp,
    ]);
    $responseWebp->assertRedirect(route('login'));
    $userWebp = User::where('email', 'pendaftar_webp@test.com')->first();
    expect($userWebp)->not->toBeNull()
        ->and(Storage::disk('public')->exists($userWebp->profile_photo_path))->toBeTrue();
});

test('4. file non-gambar pada pendaftaran ditolak dan akun tidak dibuat', function () {
    $textDoc = UploadedFile::fake()->createWithContent('document.txt', 'Hanya dokumen teks');

    $response = $this->from(route('daftar'))->post(route('daftar'), [
        'name' => 'Pendaftar Gagal Teks',
        'email' => 'gagal_teks@test.com',
        'student_number' => '12345005',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'profile_photo' => $textDoc,
    ]);

    $response->assertRedirect(route('daftar'));
    $response->assertSessionHasErrors('profile_photo');
    expect(User::where('email', 'gagal_teks@test.com')->exists())->toBeFalse();
});

test('5. file SVG dan GIF pada pendaftaran ditolak', function () {
    $svg = makeFakeSvg('logo.svg');
    $responseSvg = $this->from(route('daftar'))->post(route('daftar'), [
        'name' => 'Pendaftar SVG',
        'email' => 'gagal_svg@test.com',
        'student_number' => '12345006',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'profile_photo' => $svg,
    ]);
    $responseSvg->assertRedirect(route('daftar'));
    $responseSvg->assertSessionHasErrors('profile_photo');
    expect(User::where('email', 'gagal_svg@test.com')->exists())->toBeFalse();

    $gif = makeFakeGif('animasi.gif');
    $responseGif = $this->from(route('daftar'))->post(route('daftar'), [
        'name' => 'Pendaftar GIF',
        'email' => 'gagal_gif@test.com',
        'student_number' => '12345007',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'profile_photo' => $gif,
    ]);
    $responseGif->assertRedirect(route('daftar'));
    $responseGif->assertSessionHasErrors('profile_photo');
    expect(User::where('email', 'gagal_gif@test.com')->exists())->toBeFalse();
});

test('6. file melebihi batas 2MB pada pendaftaran ditolak', function () {
    $largePhoto = makeOversizedFileSizeJpeg('besar.jpg');

    $response = $this->from(route('daftar'))->post(route('daftar'), [
        'name' => 'Pendaftar Besar',
        'email' => 'gagal_besar@test.com',
        'student_number' => '12345008',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'profile_photo' => $largePhoto,
    ]);

    $response->assertRedirect(route('daftar'));
    $response->assertSessionHasErrors('profile_photo');
    expect(User::where('email', 'gagal_besar@test.com')->exists())->toBeFalse();
});

test('7. file dengan dimensi melebihi 4096 piksel ditolak', function () {
    $oversized = makeOversizedDimensionsImage('raksasa.png');

    $response = $this->from(route('daftar'))->post(route('daftar'), [
        'name' => 'Pendaftar Dimensi Raksasa',
        'email' => 'gagal_dimensi@test.com',
        'student_number' => '12345009',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'profile_photo' => $oversized,
    ]);

    $response->assertRedirect(route('daftar'));
    $response->assertSessionHasErrors('profile_photo');
    expect(User::where('email', 'gagal_dimensi@test.com')->exists())->toBeFalse();
});

test('8. upload foto pada pendaftaran tidak memungkinkan manipulasi role atau status aktif', function () {
    $photo = makeFakeJpeg('profil.jpg');

    $response = $this->post(route('daftar'), [
        'name' => 'Hacker Ingin Jadi Admin',
        'email' => 'hacker_role@test.com',
        'student_number' => '12345010',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'role' => 'admin',
        'is_active' => false,
        'profile_photo_path' => 'custom/malicious/path.jpg',
        'profile_photo' => $photo,
    ]);

    $response->assertRedirect(route('login'));

    $user = User::where('email', 'hacker_role@test.com')->first();
    expect($user->role)->toBe('member')
        ->and($user->is_active)->toBeTrue()
        ->and(str_starts_with($user->profile_photo_path, 'profile-photos/'))->toBeTrue()
        ->and($user->profile_photo_path)->not->toBe('custom/malicious/path.jpg');
});

test('9. kegagalan database pada pendaftaran membersihkan file yang terlanjur disimpan', function () {
    $photo = makeFakeJpeg('rollback.jpg');

    $filesBefore = Storage::disk('public')->allFiles('profile-photos');

    try {
        $this->post(route('daftar'), [
            'name' => 'User Gagal Transaksi',
            'email' => 'gagal_db@test.com',
            'student_number' => 'NIM-HASNA-01',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'profile_photo' => $photo,
        ]);
    } catch (Throwable $e) {
    }

    $filesAfter = Storage::disk('public')->allFiles('profile-photos');
    expect(count($filesAfter))->toBe(count($filesBefore))
        ->and(User::where('email', 'gagal_db@test.com')->exists())->toBeFalse();
});

test('10. admin dapat mengunggah foto profil sendiri', function () {
    $this->actingAs($this->admin);

    $photo = makeFakeJpeg('admin_photo.jpg');

    $response = $this->put(route('admin.profile.update'), [
        'name' => 'Admin Hasna Baru',
        'email' => $this->admin->email,
        'profile_photo' => $photo,
    ]);

    $response->assertRedirect(route('admin.profile.edit'));
    $response->assertSessionHas('profile_success');

    $this->admin->refresh();
    expect($this->admin->profile_photo_path)->not->toBeNull()
        ->and(Storage::disk('public')->exists($this->admin->profile_photo_path))->toBeTrue()
        ->and($this->admin->hasProfilePhoto())->toBeTrue();
});

test('11. anggota dapat mengunggah foto profil sendiri', function () {
    $this->actingAs($this->memberUser);

    $photo = makeFakePng('member_photo.png');

    $response = $this->put(route('member.profile.update'), [
        'name' => 'Anggota Hasna Baru',
        'email' => $this->memberUser->email,
        'profile_photo' => $photo,
    ]);

    $response->assertRedirect(route('member.profile.edit'));
    $response->assertSessionHas('profile_success');

    $this->memberUser->refresh();
    expect($this->memberUser->profile_photo_path)->not->toBeNull()
        ->and(Storage::disk('public')->exists($this->memberUser->profile_photo_path))->toBeTrue()
        ->and($this->memberUser->hasProfilePhoto())->toBeTrue();
});

test('12. penggantian foto profil memperbarui path dan menghapus file foto lama', function () {
    $this->actingAs($this->admin);

    $photo1 = makeFakeJpeg('photo_pertama.jpg');
    $this->put(route('admin.profile.update'), [
        'name' => $this->admin->name,
        'email' => $this->admin->email,
        'profile_photo' => $photo1,
    ]);

    $this->admin->refresh();
    $oldPath = $this->admin->profile_photo_path;
    expect(Storage::disk('public')->exists($oldPath))->toBeTrue();

    $photo2 = makeFakePng('photo_kedua.png');
    $this->put(route('admin.profile.update'), [
        'name' => $this->admin->name,
        'email' => $this->admin->email,
        'profile_photo' => $photo2,
    ]);

    $this->admin->refresh();
    $newPath = $this->admin->profile_photo_path;

    expect($newPath)->not->toBe($oldPath)
        ->and(Storage::disk('public')->exists($newPath))->toBeTrue()
        ->and(Storage::disk('public')->exists($oldPath))->toBeFalse();
});

test('13. pembaruan profil tanpa unggahan foto baru mempertahankan foto lama', function () {
    $this->actingAs($this->memberUser);

    $photo = makeFakeJpeg('member_tetap.jpg');
    $this->put(route('member.profile.update'), [
        'name' => $this->memberUser->name,
        'email' => $this->memberUser->email,
        'profile_photo' => $photo,
    ]);

    $this->memberUser->refresh();
    $savedPath = $this->memberUser->profile_photo_path;

    $this->put(route('member.profile.update'), [
        'name' => 'Nama Ganti Lagi',
        'email' => $this->memberUser->email,
        'phone_number' => '087777777777',
    ]);

    $this->memberUser->refresh();
    expect($this->memberUser->profile_photo_path)->toBe($savedPath)
        ->and(Storage::disk('public')->exists($savedPath))->toBeTrue();
});

test('14. upload foto tidak valid mempertahankan foto lama yang sudah tersimpan', function () {
    $this->actingAs($this->admin);

    $initialPhoto = makeFakeJpeg('awal.jpg');
    $this->put(route('admin.profile.update'), [
        'name' => $this->admin->name,
        'email' => $this->admin->email,
        'profile_photo' => $initialPhoto,
    ]);

    $this->admin->refresh();
    $savedPath = $this->admin->profile_photo_path;

    $invalidFile = UploadedFile::fake()->createWithContent('not_image.pdf', 'fake pdf');
    $response = $this->from(route('admin.profile.edit'))->put(route('admin.profile.update'), [
        'name' => 'Admin Mencoba Upload Gagal',
        'email' => $this->admin->email,
        'profile_photo' => $invalidFile,
    ]);

    $response->assertRedirect(route('admin.profile.edit'));
    $response->assertSessionHasErrors('profile_photo', null, 'updateProfile');

    $this->admin->refresh();
    expect($this->admin->profile_photo_path)->toBe($savedPath)
        ->and(Storage::disk('public')->exists($savedPath))->toBeTrue();
});

test('15. penghapusan foto mengosongkan referensi database dan menghapus file terkait', function () {
    $this->actingAs($this->memberUser);

    $photo = makeFakeJpeg('akan_dihapus.jpg');
    $this->put(route('member.profile.update'), [
        'name' => $this->memberUser->name,
        'email' => $this->memberUser->email,
        'profile_photo' => $photo,
    ]);

    $this->memberUser->refresh();
    $filePath = $this->memberUser->profile_photo_path;
    expect(Storage::disk('public')->exists($filePath))->toBeTrue();

    $response = $this->put(route('member.profile.update'), [
        'name' => $this->memberUser->name,
        'email' => $this->memberUser->email,
        'remove_profile_photo' => '1',
    ]);

    $response->assertRedirect(route('member.profile.edit'));

    $this->memberUser->refresh();
    expect($this->memberUser->profile_photo_path)->toBeNull()
        ->and(Storage::disk('public')->exists($filePath))->toBeFalse();
});

test('16. penghapusan foto ketika file di disk sudah hilang tetap ditangani tanpa error', function () {
    $this->actingAs($this->admin);

    $photo = makeFakeJpeg('file_hilang.jpg');
    $this->put(route('admin.profile.update'), [
        'name' => $this->admin->name,
        'email' => $this->admin->email,
        'profile_photo' => $photo,
    ]);

    $this->admin->refresh();
    $filePath = $this->admin->profile_photo_path;

    Storage::disk('public')->delete($filePath);
    expect(Storage::disk('public')->exists($filePath))->toBeFalse();

    $response = $this->put(route('admin.profile.update'), [
        'name' => $this->admin->name,
        'email' => $this->admin->email,
        'remove_profile_photo' => '1',
    ]);

    $response->assertRedirect(route('admin.profile.edit'));
    $response->assertSessionHas('profile_success');

    $this->admin->refresh();
    expect($this->admin->profile_photo_path)->toBeNull();
});

test('17. pengguna tidak dapat mengubah foto akun orang lain', function () {
    $victim = User::create([
        'name' => 'Akun Korban',
        'email' => 'victim@test.com',
        'password' => Hash::make('VictimPass123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->actingAs($this->memberUser);

    $photo = makeFakeJpeg('hacker_target.jpg');
    $this->put(route('member.profile.update'), [
        'user_id' => $victim->id,
        'id' => $victim->id,
        'name' => 'Nama Sendiri',
        'email' => $this->memberUser->email,
        'profile_photo' => $photo,
    ]);

    $victim->refresh();
    $this->memberUser->refresh();

    expect($victim->profile_photo_path)->toBeNull()
        ->and($this->memberUser->profile_photo_path)->not->toBeNull();
});

test('18. request manipulatif tidak dapat menulis profile_photo_path secara langsung', function () {
    $this->actingAs($this->admin);

    $this->put(route('admin.profile.update'), [
        'name' => $this->admin->name,
        'email' => $this->admin->email,
        'profile_photo_path' => 'arbitrary/path/etc/passwd.jpg',
    ]);

    $this->admin->refresh();
    expect($this->admin->profile_photo_path)->toBeNull();
});

test('19. pembaruan password tidak mengubah atau menghapus foto profil', function () {
    $this->actingAs($this->memberUser);

    $photo = makeFakeJpeg('tetap_aman.jpg');
    $this->put(route('member.profile.update'), [
        'name' => $this->memberUser->name,
        'email' => $this->memberUser->email,
        'profile_photo' => $photo,
    ]);

    $this->memberUser->refresh();
    $photoPath = $this->memberUser->profile_photo_path;

    $this->put(route('member.profile.password'), [
        'current_password' => 'MemberHasna123!',
        'password' => 'PasswordBaru999!',
        'password_confirmation' => 'PasswordBaru999!',
    ]);

    $this->memberUser->refresh();
    expect($this->memberUser->profile_photo_path)->toBe($photoPath)
        ->and(Storage::disk('public')->exists($photoPath))->toBeTrue();
});

test('20. tamu tidak dapat mengakses atau mengirim perubahan foto profil', function () {
    $photo = makeFakeJpeg('guest.jpg');

    $this->put(route('admin.profile.update'), [
        'name' => 'Tamu Hack Admin',
        'email' => 'tamu@test.com',
        'profile_photo' => $photo,
    ])->assertRedirect(route('login'));

    $this->put(route('member.profile.update'), [
        'name' => 'Tamu Hack Member',
        'email' => 'tamu@test.com',
        'profile_photo' => $photo,
    ])->assertRedirect(route('login'));
});

test('21. fallback inisial tampil pada akun tanpa foto profil', function () {
    expect($this->admin->hasProfilePhoto())->toBeFalse()
        ->and($this->admin->profile_photo_url)->toBeNull()
        ->and($this->admin->initial)->toBe('A');

    $this->actingAs($this->admin);
    $response = $this->get(route('admin.profile.edit'));
    $response->assertOk();
    $response->assertSee($this->admin->initial);

    $this->actingAs($this->memberUser);
    $responseMember = $this->get(route('member.profile.edit'));
    $responseMember->assertOk();
    $responseMember->assertSee($this->memberUser->initial);
});

test('22. request ambigu yang mengunggah foto baru dan memilih hapus foto secara bersamaan ditolak', function () {
    $this->actingAs($this->admin);

    $photo = makeFakeJpeg('ambigu.jpg');
    $response = $this->from(route('admin.profile.edit'))->put(route('admin.profile.update'), [
        'name' => $this->admin->name,
        'email' => $this->admin->email,
        'profile_photo' => $photo,
        'remove_profile_photo' => '1',
    ]);

    $response->assertRedirect(route('admin.profile.edit'));
    $response->assertSessionHasErrors('profile_photo', null, 'updateProfile');
});
