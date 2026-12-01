<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

class UsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminEmail = (string) config('auth.admin.email', '');
        $adminPassword = (string) config('auth.admin.password', '');
        $adminName = (string) config('auth.admin.name', 'Administrator');

        if ($adminEmail === '' || $adminPassword === '') {
            throw new InvalidArgumentException('ADMIN_EMAIL dan ADMIN_PASSWORD harus diisi sebelum menjalankan UsersSeeder.');
        }

        $existingUser = User::query()->where('email', $adminEmail)->first();
        $hashedPassword = Hash::make($adminPassword);

        User::query()->updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => $existingUser?->name ?: $adminName,
                'password' => $hashedPassword,
                'password_hash' => $hashedPassword,
                'role' => 'admin',
                'is_active' => true,
            ]
        );
    }
}
