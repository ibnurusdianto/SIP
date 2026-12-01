<?php

use App\Models\Book;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\UsersSeeder;
use Illuminate\Support\Facades\Hash;

test('UsersSeeder hanya membuat akun admin sesuai konfigurasi admin', function () {
    config([
        'auth.admin.name' => 'Administrator Perpustakaan',
        'auth.admin.email' => 'admin@perpustakaan.test',
        'auth.admin.password' => 'KataSandiAdminKuat!123',
    ]);

    $this->seed(UsersSeeder::class);

    $admin = User::query()->where('email', 'admin@perpustakaan.test')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->name)->toBe('Administrator Perpustakaan')
        ->and($admin->role)->toBe('admin')
        ->and($admin->is_active)->toBeTrue()
        ->and(Hash::check('KataSandiAdminKuat!123', $admin->password))->toBeTrue()
        ->and(Hash::check('KataSandiAdminKuat!123', $admin->password_hash))->toBeTrue()
        ->and(User::query()->count())->toBe(1)
        ->and(Book::query()->count())->toBe(0)
        ->and(Member::query()->count())->toBe(0);

    $loginResponse = $this->post('/login', [
        'email' => 'admin@perpustakaan.test',
        'password' => 'KataSandiAdminKuat!123',
    ]);

    $loginResponse->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($admin);
});

test('UsersSeeder memperbarui kredensial dan status admin yang sudah ada tanpa duplikasi', function () {
    $oldHash = Hash::make('SandiLama!123');
    User::query()->create([
        'name' => 'Admin Utama',
        'email' => 'admin@perpustakaan.test',
        'password' => $oldHash,
        'password_hash' => $oldHash,
        'role' => 'member',
        'is_active' => false,
    ]);

    config([
        'auth.admin.name' => 'Administrator',
        'auth.admin.email' => 'admin@perpustakaan.test',
        'auth.admin.password' => 'KataSandiAdminKuat!123',
    ]);

    $this->seed(UsersSeeder::class);

    $admin = User::query()->where('email', 'admin@perpustakaan.test')->first();

    expect(User::query()->where('email', 'admin@perpustakaan.test')->count())->toBe(1)
        ->and($admin->name)->toBe('Admin Utama')
        ->and($admin->role)->toBe('admin')
        ->and($admin->is_active)->toBeTrue()
        ->and(Hash::check('KataSandiAdminKuat!123', $admin->password_hash))->toBeTrue();
});

test('UsersSeeder gagal jika ADMIN_EMAIL atau ADMIN_PASSWORD kosong', function () {
    config([
        'auth.admin.email' => '',
        'auth.admin.password' => '',
    ]);

    expect(fn () => $this->seed(UsersSeeder::class))
        ->toThrow(InvalidArgumentException::class);
});
