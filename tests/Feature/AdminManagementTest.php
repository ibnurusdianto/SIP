<?php

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\LendingSetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->admin = User::create([
        'name' => 'Hasna Admin',
        'email' => 'hasna.admin@sip.test',
        'phone_number' => '08123456789',
        'address' => 'Jl. Perpustakaan No. 1',
        'password' => Hash::make('AdminHasna123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->secondAdmin = User::create([
        'name' => 'Budi Admin',
        'email' => 'budi.admin@sip.test',
        'phone_number' => '08129876543',
        'address' => 'Jl. Perpustakaan No. 2',
        'password' => Hash::make('AdminBudi123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->memberUser = User::create([
        'name' => 'Ahmad Mahasiswa',
        'email' => 'ahmad@mahasiswa.test',
        'phone_number' => '08555666777',
        'address' => 'Jl. Mahasiswa No. 3',
        'password' => Hash::make('Member123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    Member::create([
        'user_id' => $this->memberUser->id,
        'membership_number' => 'NIM-2026-001',
        'student_number' => 'NIM-2026-001',
        'study_program' => 'Informatika',
        'joined_on' => now()->toDateString(),
    ]);
});

test('tamu tidak dapat mengakses rute CRUD admin', function (): void {
    $this->get(route('admin.admins.index'))->assertRedirect(route('login'));
    $this->get(route('admin.admins.create'))->assertRedirect(route('login'));
    $this->post(route('admin.admins.store'), [])->assertRedirect(route('login'));
    $this->get(route('admin.admins.show', $this->secondAdmin->id))->assertRedirect(route('login'));
    $this->get(route('admin.admins.edit', $this->secondAdmin->id))->assertRedirect(route('login'));
    $this->put(route('admin.admins.update', $this->secondAdmin->id), [])->assertRedirect(route('login'));
    $this->patch(route('admin.admins.toggle-status', $this->secondAdmin->id))->assertRedirect(route('login'));
    $this->delete(route('admin.admins.destroy', $this->secondAdmin->id))->assertRedirect(route('login'));
});

test('anggota tidak dapat mengakses seluruh endpoint CRUD admin', function (): void {
    $this->actingAs($this->memberUser);

    $this->get(route('admin.admins.index'))->assertRedirect(route('member.dashboard'));
    $this->get(route('admin.admins.create'))->assertRedirect(route('member.dashboard'));
    $this->post(route('admin.admins.store'), [
        'name' => 'Injected Admin',
        'email' => 'injected@sip.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('member.dashboard'));
    $this->get(route('admin.admins.show', $this->admin->id))->assertRedirect(route('member.dashboard'));
    $this->get(route('admin.admins.edit', $this->admin->id))->assertRedirect(route('member.dashboard'));
    $this->put(route('admin.admins.update', $this->admin->id), [
        'name' => 'Hacked Admin',
        'email' => 'hacked@sip.test',
    ])->assertRedirect(route('member.dashboard'));
    $this->patch(route('admin.admins.toggle-status', $this->admin->id))->assertRedirect(route('member.dashboard'));
    $this->delete(route('admin.admins.destroy', $this->admin->id))->assertRedirect(route('member.dashboard'));
});

test('admin nonaktif ditolak dan sesinya di-logout oleh middleware', function (): void {
    $this->secondAdmin->update(['is_active' => false]);
    $this->actingAs($this->secondAdmin);

    $response = $this->get(route('admin.admins.index'));

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('error', 'Akun Anda dinonaktifkan. Silakan hubungi admin.');
    $this->assertGuest();
});

test('admin berwenang dapat melihat daftar admin', function (): void {
    $this->actingAs($this->admin);

    $response = $this->get(route('admin.admins.index'));

    $response->assertOk();
    $response->assertViewIs('admin.admins.index');
    $response->assertSee('Hasna Admin');
    $response->assertSee('Budi Admin');
    $response->assertSee('Akun Anda');
});

test('daftar admin tidak menampilkan akun anggota perpustakaan', function (): void {
    $this->actingAs($this->admin);

    $response = $this->get(route('admin.admins.index'));

    $response->assertOk();
    $response->assertDontSee($this->memberUser->email);
    $response->assertDontSee('Ahmad Mahasiswa');
});

test('admin dapat menambahkan admin baru dengan data valid', function (): void {
    $this->actingAs($this->admin);

    $response = $this->post(route('admin.admins.store'), [
        'name' => 'Citra Administrator',
        'email' => 'citra@sip.test',
        'phone_number' => '08778899001',
        'address' => 'Jl. Pustaka Indah No. 5',
        'password' => 'CitraSecure123!',
        'password_confirmation' => 'CitraSecure123!',
        'is_active' => 1,
    ]);

    $response->assertRedirect(route('admin.admins.index'));
    $response->assertSessionHas('success', 'Admin berhasil ditambahkan.');

    $user = User::where('email', 'citra@sip.test')->first();
    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Citra Administrator')
        ->and($user->role)->toBe('admin')
        ->and($user->phone_number)->toBe('08778899001')
        ->and($user->address)->toBe('Jl. Pustaka Indah No. 5')
        ->and($user->is_active)->toBeTrue();

    expect(auth()->id())->toBe($this->admin->id);
});

test('role akun baru selalu admin walaupun payload dimanipulasi', function (): void {
    $this->actingAs($this->admin);

    $this->post(route('admin.admins.store'), [
        'name' => 'Manipulated Role User',
        'email' => 'manipulated@sip.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'role' => 'member',
    ]);

    $user = User::where('email', 'manipulated@sip.test')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('admin');
});

test('pendaftaran admin dengan email yang sudah digunakan ditolak', function (): void {
    $this->actingAs($this->admin);

    $responseMemberEmail = $this->post(route('admin.admins.store'), [
        'name' => 'Duplicate Member Email',
        'email' => $this->memberUser->email,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);
    $responseMemberEmail->assertSessionHasErrors(['email']);

    $responseAdminEmail = $this->post(route('admin.admins.store'), [
        'name' => 'Duplicate Admin Email',
        'email' => $this->secondAdmin->email,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);
    $responseAdminEmail->assertSessionHasErrors(['email']);
});

test('password admin disimpan sebagai hash bukan plaintext', function (): void {
    $this->actingAs($this->admin);

    $plaintext = 'SecretPassword999!';

    $this->post(route('admin.admins.store'), [
        'name' => 'Hash Check Admin',
        'email' => 'hashcheck@sip.test',
        'password' => $plaintext,
        'password_confirmation' => $plaintext,
    ]);

    $user = User::where('email', 'hashcheck@sip.test')->first();
    expect($user)->not->toBeNull()
        ->and($user->password)->not->toBe($plaintext)
        ->and(Hash::check($plaintext, $user->password))->toBeTrue();
});

test('password dan konfirmasi yang tidak cocok ditolak', function (): void {
    $this->actingAs($this->admin);

    $response = $this->post(route('admin.admins.store'), [
        'name' => 'Mismatch Password',
        'email' => 'mismatch@sip.test',
        'password' => 'ValidPassword123!',
        'password_confirmation' => 'DifferentPassword123!',
    ]);

    $response->assertSessionHasErrors(['password']);
    expect(User::where('email', 'mismatch@sip.test')->exists())->toBeFalse();
});

function makeTestJpeg(string $name = 'avatar.jpg'): UploadedFile
{
    $content = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');

    return UploadedFile::fake()->createWithContent($name, $content);
}

function makeTestPng(string $name = 'avatar.png'): UploadedFile
{
    $content = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent($name, $content);
}

test('upload foto opsional saat tambah admin berjalan dengan benar', function (): void {
    Storage::fake('public');
    $this->actingAs($this->admin);

    $file = makeTestJpeg('admin_photo.jpg');

    $response = $this->post(route('admin.admins.store'), [
        'name' => 'Admin With Photo',
        'email' => 'withphoto@sip.test',
        'password' => 'PhotoPassword123!',
        'password_confirmation' => 'PhotoPassword123!',
        'profile_photo' => $file,
    ]);

    $response->assertRedirect(route('admin.admins.index'));

    $user = User::where('email', 'withphoto@sip.test')->first();
    expect($user)->not->toBeNull()
        ->and($user->profile_photo_path)->not->toBeNull();

    Storage::disk('public')->assertExists($user->profile_photo_path);
});

test('edit profil admin tanpa upload foto mempertahankan foto lama', function (): void {
    Storage::fake('public');
    $this->actingAs($this->admin);

    $oldFile = makeTestJpeg('existing_photo.jpg');
    $path = $oldFile->store('profile-photos', 'public');
    $this->secondAdmin->update(['profile_photo_path' => $path]);

    $response = $this->put(route('admin.admins.update', $this->secondAdmin->id), [
        'name' => 'Budi Admin Renamed',
        'email' => 'budi.admin@sip.test',
        'is_active' => 1,
    ]);

    $response->assertRedirect(route('admin.admins.index'));

    $fresh = $this->secondAdmin->fresh();
    expect($fresh->name)->toBe('Budi Admin Renamed')
        ->and($fresh->profile_photo_path)->toBe($path);
    Storage::disk('public')->assertExists($path);
});

test('edit email target dengan email yang sama tidak dianggap duplikat', function (): void {
    $this->actingAs($this->admin);

    $response = $this->put(route('admin.admins.update', $this->secondAdmin->id), [
        'name' => 'Budi Admin Same Email',
        'email' => $this->secondAdmin->email,
        'phone_number' => '0899999999',
        'is_active' => 1,
    ]);

    $response->assertRedirect(route('admin.admins.index'));
    $response->assertSessionHasNoErrors();
    expect($this->secondAdmin->fresh()->phone_number)->toBe('0899999999');
});

test('perubahan status aktif dan nonaktif tersimpan dengan benar', function (): void {
    $this->actingAs($this->admin);

    $this->patch(route('admin.admins.toggle-status', $this->secondAdmin->id));
    expect($this->secondAdmin->fresh()->is_active)->toBeFalse();

    $this->patch(route('admin.admins.toggle-status', $this->secondAdmin->id));
    expect($this->secondAdmin->fresh()->is_active)->toBeTrue();

    $this->put(route('admin.admins.update', $this->secondAdmin->id), [
        'name' => $this->secondAdmin->name,
        'email' => $this->secondAdmin->email,
        'is_active' => 0,
    ]);
    expect($this->secondAdmin->fresh()->is_active)->toBeFalse();
});

test('admin tidak dapat menonaktifkan akun sendiri melalui toggle-status maupun form edit', function (): void {
    $this->actingAs($this->admin);

    $responseToggle = $this->patch(route('admin.admins.toggle-status', $this->admin->id));
    $responseToggle->assertSessionHas('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
    expect($this->admin->fresh()->is_active)->toBeTrue();

    $responseUpdate = $this->put(route('admin.admins.update', $this->admin->id), [
        'name' => $this->admin->name,
        'email' => $this->admin->email,
        'is_active' => 0,
    ]);
    $responseUpdate->assertSessionHas('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
    expect($this->admin->fresh()->is_active)->toBeTrue();
});

test('admin tidak dapat menghapus atau mengarsipkan akun sendiri', function (): void {
    $this->actingAs($this->admin);

    $response = $this->delete(route('admin.admins.destroy', $this->admin->id));

    $response->assertSessionHas('error', 'Anda tidak dapat menghapus atau mengarsipkan akun Anda sendiri.');
    expect(User::where('id', $this->admin->id)->exists())->toBeTrue();
});

test('admin aktif terakhir tidak dapat dinonaktifkan atau dihapus', function (): void {
    $this->secondAdmin->update(['is_active' => false]);
    $this->actingAs($this->admin);

    $anotherAdmin = User::create([
        'name' => 'Third Admin',
        'email' => 'third@sip.test',
        'password' => Hash::make('Password123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);
    $this->admin->update(['is_active' => false]);
    $anotherAdmin->update(['is_active' => true]);

    $this->actingAs($anotherAdmin);

    $toggleResponse = $this->patch(route('admin.admins.toggle-status', $anotherAdmin->id));
    $toggleResponse->assertSessionHas('error');
    expect($anotherAdmin->fresh()->is_active)->toBeTrue();

    $destroyResponse = $this->delete(route('admin.admins.destroy', $anotherAdmin->id));
    $destroyResponse->assertSessionHas('error');
    expect(User::where('id', $anotherAdmin->id)->exists())->toBeTrue();
});

test('target akun anggota tidak dapat diproses melalui CRUD admin', function (): void {
    $this->actingAs($this->admin);

    $this->get(route('admin.admins.show', $this->memberUser->id))->assertNotFound();
    $this->get(route('admin.admins.edit', $this->memberUser->id))->assertNotFound();
    $this->put(route('admin.admins.update', $this->memberUser->id), [
        'name' => 'Illegal Member Modification',
        'email' => 'illegal@test.com',
    ])->assertNotFound();
    $this->patch(route('admin.admins.toggle-status', $this->memberUser->id))->assertNotFound();
    $this->delete(route('admin.admins.destroy', $this->memberUser->id))->assertNotFound();
});

test('update data admin biasa tidak mengubah password akun target', function (): void {
    $this->actingAs($this->admin);

    $oldPasswordHash = $this->secondAdmin->password;

    $this->put(route('admin.admins.update', $this->secondAdmin->id), [
        'name' => 'Budi Updated',
        'email' => 'budi.admin@sip.test',
        'phone_number' => '08111222333',
        'password' => 'HackedPassword123!',
        'is_active' => 1,
    ]);

    $fresh = $this->secondAdmin->fresh();
    expect($fresh->name)->toBe('Budi Updated')
        ->and($fresh->password)->toBe($oldPasswordHash);
});

test('penghapusan admin dengan riwayat transaksi sirkulasi beralih ke arsip/nonaktif', function (): void {
    $this->actingAs($this->admin);

    LendingSetting::firstOrCreate(
        ['id' => 1],
        [
            'loan_duration_days' => 7,
            'max_active_loans' => 3,
            'daily_fine_rate' => 1000,
            'timezone' => 'Asia/Jakarta',
        ]
    );

    $category = Category::create(['name' => 'Kategori Sirkulasi']);
    $book = Book::create([
        'category_id' => $category->id,
        'book_code' => 'BK-SIRKULASI-01',
        'isbn' => '978-0000000101',
        'title' => 'Buku Sirkulasi Admin',
        'author_name' => 'Penulis Buku',
        'total_stock' => 5,
        'is_active' => true,
    ]);

    $bookCopy = BookCopy::create([
        'book_id' => $book->id,
        'inventory_code' => 'INV-001-TEST',
        'inventory_status' => 'circulating',
    ]);

    $loan = Loan::create([
        'loan_code' => 'LOAN-TEST-001',
        'member_id' => $this->memberUser->member->id,
        'requested_at' => now(),
    ]);

    LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $book->id,
        'book_copy_id' => $bookCopy->id,
        'status' => 'borrowed',
        'processed_by' => $this->secondAdmin->id,
        'processed_at' => now(),
        'borrowed_at' => now(),
        'due_on' => now()->addDays(7)->toDateString(),
        'daily_fine_rate' => 1000,
        'active_book_copy_id' => $bookCopy->id,
    ]);

    $response = $this->delete(route('admin.admins.destroy', $this->secondAdmin->id));

    $response->assertRedirect(route('admin.admins.index'));
    $response->assertSessionHas('success', 'Admin memiliki riwayat transaksi peminjaman, sehingga akun telah dinonaktifkan secara aman.');

    expect(User::where('id', $this->secondAdmin->id)->exists())->toBeTrue()
        ->and($this->secondAdmin->fresh()->is_active)->toBeFalse();
});

test('admin tanpa riwayat sirkulasi dihapus permanen', function (): void {
    $this->actingAs($this->admin);

    $cleanAdmin = User::create([
        'name' => 'Clean Admin',
        'email' => 'clean@sip.test',
        'password' => Hash::make('Password123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $response = $this->delete(route('admin.admins.destroy', $cleanAdmin->id));

    $response->assertRedirect(route('admin.admins.index'));
    $response->assertSessionHas('success', 'Data admin berhasil dihapus.');

    expect(User::where('id', $cleanAdmin->id)->exists())->toBeFalse();
});

test('pencarian nama atau email, filter status, dan pagination berfungsi', function (): void {
    $this->actingAs($this->admin);

    $inactiveAdmin = User::create([
        'name' => 'Doni Admin Inactive',
        'email' => 'doni.inactive@sip.test',
        'password' => Hash::make('Password123!'),
        'role' => 'admin',
        'is_active' => false,
    ]);

    $activeAdmin = User::create([
        'name' => 'Eka Admin Active',
        'email' => 'eka.active@sip.test',
        'password' => Hash::make('Password123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $responseSearch = $this->get(route('admin.admins.index', ['search' => 'Doni']));
    $responseSearch->assertOk();
    $responseSearch->assertSee('Doni Admin Inactive');
    $responseSearch->assertDontSee('Eka Admin Active');

    $responseFilterActive = $this->get(route('admin.admins.index', ['status' => 'active']));
    $responseFilterActive->assertOk();
    $responseFilterActive->assertSee('Eka Admin Active');
    $responseFilterActive->assertDontSee('Doni Admin Inactive');

    $responseFilterInactive = $this->get(route('admin.admins.index', ['status' => 'inactive']));
    $responseFilterInactive->assertOk();
    $responseFilterInactive->assertSee('Doni Admin Inactive');
    $responseFilterInactive->assertDontSee('Eka Admin Active');
});

test('pendaftaran publik tetap menghasilkan akun anggota', function (): void {
    $response = $this->post(route('daftar'), [
        'name' => 'Pendaftar Baru',
        'email' => 'baru@mahasiswa.test',
        'student_number' => 'NIM-BARU-99',
        'study_program' => 'Informatika',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertRedirect(route('login'));

    $user = User::where('email', 'baru@mahasiswa.test')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('member');
});

test('penggantian dan penghapusan foto profil pada update admin berjalan aman', function (): void {
    Storage::fake('public');
    $this->actingAs($this->admin);

    $file1 = makeTestJpeg('photo1.jpg');
    $path1 = $file1->store('profile-photos', 'public');
    $this->secondAdmin->update(['profile_photo_path' => $path1]);

    $file2 = makeTestPng('photo2.png');
    $this->put(route('admin.admins.update', $this->secondAdmin->id), [
        'name' => $this->secondAdmin->name,
        'email' => $this->secondAdmin->email,
        'profile_photo' => $file2,
        'is_active' => 1,
    ]);

    $fresh = $this->secondAdmin->fresh();
    expect($fresh->profile_photo_path)->not->toBe($path1);
    Storage::disk('public')->assertExists($fresh->profile_photo_path);
    Storage::disk('public')->assertMissing($path1);

    $this->put(route('admin.admins.update', $this->secondAdmin->id), [
        'name' => $this->secondAdmin->name,
        'email' => $this->secondAdmin->email,
        'remove_profile_photo' => 1,
        'is_active' => 1,
    ]);

    $freshAfterRemove = $this->secondAdmin->fresh();
    expect($freshAfterRemove->profile_photo_path)->toBeNull();
    Storage::disk('public')->assertMissing($fresh->profile_photo_path);
});

test('input file foto baru dan centang hapus foto sekaligus ditolak', function (): void {
    Storage::fake('public');
    $this->actingAs($this->admin);

    $file = makeTestJpeg('conflict.jpg');

    $response = $this->put(route('admin.admins.update', $this->secondAdmin->id), [
        'name' => $this->secondAdmin->name,
        'email' => $this->secondAdmin->email,
        'profile_photo' => $file,
        'remove_profile_photo' => 1,
        'is_active' => 1,
    ]);

    $response->assertSessionHasErrors(['profile_photo']);
});
