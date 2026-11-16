<?php

use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

if (! function_exists('makeMemberTestJpeg')) {
    function makeMemberTestJpeg(string $name = 'avatar.jpg'): File
    {
        $content = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');

        return UploadedFile::fake()->createWithContent($name, $content);
    }
}

beforeEach(function () {
    Storage::fake('public');

    $this->admin = User::create([
        'name' => 'Admin Utama',
        'email' => 'admin_utama@test.com',
        'password' => Hash::make('AdminPass123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->memberUser = User::create([
        'name' => 'Member Existing',
        'email' => 'member_existing@test.com',
        'password' => Hash::make('MemberPass123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->member = Member::create([
        'user_id' => $this->memberUser->id,
        'membership_number' => 'NIM-EXIST-01',
        'student_number' => 'NIM-EXIST-01',
        'study_program' => 'Sistem Informasi',
        'phone_number' => '0811111111',
        'address' => 'Jl. Kampus No. 1',
        'joined_on' => now()->toDateString(),
    ]);
});

test('1. admin berwenang mendapat respons sukses pada halaman create', function () {
    $this->actingAs($this->admin);

    $response = $this->get(route('admin.anggota.create'));

    $response->assertOk();
    $response->assertSee('Formulir Pendaftaran Anggota Mahasiswa');
    $response->assertSee('Simpan Anggota');
    $response->assertSee('Batal');
});

test('2. /admin/anggota/create tidak diproses sebagai ID anggota', function () {
    $this->actingAs($this->admin);

    $response = $this->get('/admin/anggota/create');

    $response->assertOk();
    $response->assertDontSee('Detail Anggota');
    $response->assertSee('Formulir Pendaftaran Anggota Mahasiswa');
});

test('3. route detail dan edit existing tetap berjalan', function () {
    $this->actingAs($this->admin);

    $showResponse = $this->get(route('admin.anggota.show', $this->member->id));
    $showResponse->assertOk();
    $showResponse->assertSee($this->memberUser->name);

    $editResponse = $this->get(route('admin.anggota.edit', $this->member->id));
    $editResponse->assertOk();
    $editResponse->assertSee($this->memberUser->name);
});

test('4. tamu tidak dapat membuka atau mengirim form create anggota', function () {
    $this->get(route('admin.anggota.create'))->assertRedirect(route('login'));

    $this->post(route('admin.anggota.store'), [
        'name' => 'Tamu Coba',
        'email' => 'tamu@test.com',
        'student_number' => 'NIM-TAMU',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('login'));

    expect(User::where('email', 'tamu@test.com')->exists())->toBeFalse();
});

test('5. anggota tidak dapat membuka atau mengirim form create anggota', function () {
    $this->actingAs($this->memberUser);

    $this->get(route('admin.anggota.create'))->assertRedirect(route('member.dashboard'));

    $this->post(route('admin.anggota.store'), [
        'name' => 'Anggota Coba',
        'email' => 'anggota_coba@test.com',
        'student_number' => 'NIM-COBA',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('member.dashboard'));

    expect(User::where('email', 'anggota_coba@test.com')->exists())->toBeFalse();
});

test('6. admin nonaktif ditolak sesuai aturan existing', function () {
    $inactiveAdmin = User::create([
        'name' => 'Admin Nonaktif',
        'email' => 'inactive_admin@test.com',
        'password' => Hash::make('password'),
        'role' => 'admin',
        'is_active' => false,
    ]);

    $this->actingAs($inactiveAdmin);

    $this->get(route('admin.anggota.create'))->assertRedirect(route('login'));

    $this->post(route('admin.anggota.store'), [
        'name' => 'Mahasiswa Test',
        'email' => 'mhs_inactive@test.com',
        'student_number' => 'NIM-INACTIVE',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('login'));

    expect(User::where('email', 'mhs_inactive@test.com')->exists())->toBeFalse();
});

test('7. data valid berhasil membuat akun anggota', function () {
    $this->actingAs($this->admin);

    $response = $this->post(route('admin.anggota.store'), [
        'name' => 'Budi Pratama',
        'email' => 'budi_pratama@kampus.ac.id',
        'student_number' => '20260001',
        'study_program' => 'Teknik Informatika',
        'phone_number' => '081234567890',
        'address' => 'Jl. Ringroad Utara',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'is_active' => 1,
    ]);

    $response->assertRedirect(route('admin.anggota.index'));
    $response->assertSessionHas('success', 'Anggota berhasil ditambahkan.');

    $user = User::where('email', 'budi_pratama@kampus.ac.id')->first();
    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Budi Pratama')
        ->and($user->role)->toBe('member')
        ->and($user->is_active)->toBeTrue();

    $member = Member::where('student_number', '20260001')->first();
    expect($member)->not->toBeNull()
        ->and($member->user_id)->toBe($user->id)
        ->and($member->membership_number)->toBe('20260001')
        ->and($member->study_program)->toBe('Teknik Informatika');
});

test('8. payload role admin tidak menghasilkan akun admin', function () {
    $this->actingAs($this->admin);

    $response = $this->post(route('admin.anggota.store'), [
        'name' => 'Attacker Member',
        'email' => 'attacker@test.com',
        'student_number' => 'NIM-ATTACKER',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'role' => 'admin',
    ]);

    $response->assertRedirect(route('admin.anggota.index'));

    $user = User::where('email', 'attacker@test.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('member')
        ->and($user->isAdmin())->toBeFalse();
});

test('9. password tersimpan sebagai hash', function () {
    $this->actingAs($this->admin);

    $this->post(route('admin.anggota.store'), [
        'name' => 'Hash Test',
        'email' => 'hash_test@test.com',
        'student_number' => 'NIM-HASH',
        'password' => 'SuperSecret123!',
        'password_confirmation' => 'SuperSecret123!',
    ]);

    $user = User::where('email', 'hash_test@test.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->password)->not->toBe('SuperSecret123!')
        ->and(Hash::check('SuperSecret123!', $user->password))->toBeTrue();
});

test('10. konfirmasi password salah ditolak', function () {
    $this->actingAs($this->admin);

    $response = $this->post(route('admin.anggota.store'), [
        'name' => 'Mismatch Pass',
        'email' => 'mismatch@test.com',
        'student_number' => 'NIM-MISMATCH',
        'password' => 'Password123!',
        'password_confirmation' => 'Different123!',
    ]);

    $response->assertSessionHasErrors(['password']);
    expect(User::where('email', 'mismatch@test.com')->exists())->toBeFalse();
});

test('11. NIM duplikat ditolak', function () {
    $this->actingAs($this->admin);

    $response = $this->post(route('admin.anggota.store'), [
        'name' => 'Duplicate NIM',
        'email' => 'diff_email@test.com',
        'student_number' => $this->member->student_number,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertSessionHasErrors(['student_number']);
    expect(User::where('email', 'diff_email@test.com')->exists())->toBeFalse();
});

test('12. email duplikat ditolak', function () {
    $this->actingAs($this->admin);

    $response = $this->post(route('admin.anggota.store'), [
        'name' => 'Duplicate Email',
        'email' => $this->memberUser->email,
        'student_number' => 'NIM-NEW-UNIQUE',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertSessionHasErrors(['email']);
    expect(Member::where('student_number', 'NIM-NEW-UNIQUE')->exists())->toBeFalse();
});

test('13. status aktif dan nonaktif tersimpan sesuai pilihan', function () {
    $this->actingAs($this->admin);

    $this->post(route('admin.anggota.store'), [
        'name' => 'Active Member',
        'email' => 'active_member@test.com',
        'student_number' => 'NIM-ACTIVE-01',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'is_active' => 1,
    ]);
    expect(User::where('email', 'active_member@test.com')->first()->is_active)->toBeTrue();

    $this->post(route('admin.anggota.store'), [
        'name' => 'Inactive Member',
        'email' => 'inactive_member@test.com',
        'student_number' => 'NIM-INACTIVE-01',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'is_active' => 0,
    ]);
    expect(User::where('email', 'inactive_member@test.com')->first()->is_active)->toBeFalse();
});

test('14. tanpa foto tetap berhasil', function () {
    $this->actingAs($this->admin);

    $response = $this->post(route('admin.anggota.store'), [
        'name' => 'No Photo Member',
        'email' => 'no_photo@test.com',
        'student_number' => 'NIM-NO-PHOTO',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertRedirect(route('admin.anggota.index'));
    $user = User::where('email', 'no_photo@test.com')->first();
    expect($user->profile_photo_path)->toBeNull();
});

test('15. foto valid tersimpan jika fitur tersedia', function () {
    $this->actingAs($this->admin);

    $photo = makeMemberTestJpeg('profile.jpg');

    $response = $this->post(route('admin.anggota.store'), [
        'name' => 'Photo Member',
        'email' => 'with_photo@test.com',
        'student_number' => 'NIM-WITH-PHOTO',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'profile_photo' => $photo,
    ]);

    $response->assertRedirect(route('admin.anggota.index'));
    $user = User::where('email', 'with_photo@test.com')->first();
    expect($user->profile_photo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($user->profile_photo_path);
});

test('16. foto tidak valid ditolak', function () {
    $this->actingAs($this->admin);

    $fakeFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

    $response = $this->post(route('admin.anggota.store'), [
        'name' => 'Invalid Photo Member',
        'email' => 'invalid_photo@test.com',
        'student_number' => 'NIM-INVALID-PHOTO',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'profile_photo' => $fakeFile,
    ]);

    $response->assertSessionHasErrors(['profile_photo']);
    expect(User::where('email', 'invalid_photo@test.com')->exists())->toBeFalse();
});

test('17. kegagalan penyimpanan tidak meninggalkan akun atau profil parsial', function () {
    $this->withoutExceptionHandling();
    $this->actingAs($this->admin);

    $photo = makeMemberTestJpeg('failed_test.jpg');

    Member::creating(function () {
        throw new RuntimeException('Simulated database error');
    });

    try {
        $this->post(route('admin.anggota.store'), [
            'name' => 'Failed Member',
            'email' => 'failed_member@test.com',
            'student_number' => 'NIM-FAILED',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'profile_photo' => $photo,
        ]);
    } catch (RuntimeException $e) {
        expect($e->getMessage())->toBe('Simulated database error');
    }

    expect(User::where('email', 'failed_member@test.com')->exists())->toBeFalse();
    expect(Member::where('student_number', 'NIM-FAILED')->exists())->toBeFalse();

    $storedFiles = Storage::disk('public')->allFiles('profile-photos');
    expect($storedFiles)->toBeEmpty();
});

test('18. sesi pelaksana tetap menjadi admin', function () {
    $this->actingAs($this->admin);

    $this->post(route('admin.anggota.store'), [
        'name' => 'Session Check Member',
        'email' => 'session_check@test.com',
        'student_number' => 'NIM-SESSION',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    expect(Auth::check())->toBeTrue()
        ->and(Auth::id())->toBe($this->admin->id)
        ->and(Auth::user()->role)->toBe('admin');
});

test('19. anggota baru tampil dalam daftar yang sesuai', function () {
    $this->actingAs($this->admin);

    $this->post(route('admin.anggota.store'), [
        'name' => 'Mahasiswa Baru Listed',
        'email' => 'listed@test.com',
        'student_number' => 'NIM-LISTED-99',
        'study_program' => 'S1 Teknik Komputer',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response = $this->get(route('admin.anggota.index'));
    $response->assertOk();
    $response->assertSee('Mahasiswa Baru Listed');
    $response->assertSee('NIM-LISTED-99');
});

test('20. fitur arsip dan route statis lain tidak tertangkap sebagai ID', function () {
    $this->actingAs($this->admin);

    $archiveIndexResponse = $this->get(route('admin.anggota.archive-index'));
    $archiveIndexResponse->assertOk();
    $archiveIndexResponse->assertSee('Arsip Anggota');

    $createResponse = $this->get(route('admin.anggota.create'));
    $createResponse->assertOk();
    $createResponse->assertSee('Formulir Pendaftaran Anggota Mahasiswa');

    $nonNumericResponse = $this->get('/admin/anggota/some-non-numeric-slug');
    $nonNumericResponse->assertNotFound();
});
