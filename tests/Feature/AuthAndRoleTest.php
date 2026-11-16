<?php

use App\Models\Member;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('register publik selalu menghasilkan akun dengan role member', function () {
    $response = $this->post('/daftar', [
        'name' => 'Budi Santoso',
        'email' => 'budi@test.com',
        'student_number' => '12345678',
        'study_program' => 'Sistem Informasi',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertRedirect(route('login'));

    $user = User::where('email', 'budi@test.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('member')
        ->and($user->is_active)->toBeTrue();

    $member = Member::where('user_id', $user->id)->first();
    expect($member)->not->toBeNull()
        ->and($member->student_number)->toBe('12345678');
});

test('manipulasi role pada form register tidak menghasilkan akun admin', function () {
    $this->post('/daftar', [
        'name' => 'Hacker Admin',
        'email' => 'hacker@test.com',
        'student_number' => '99999999',
        'role' => 'admin', // Injected malicious role
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $user = User::where('email', 'hacker@test.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('member');
});

test('login mengarahkan user sesuai role', function () {
    $admin = User::create([
        'name' => 'Hasna Admin',
        'email' => 'admin@test.com',
        'password' => Hash::make('Admin123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $memberUser = User::create([
        'name' => 'Member User',
        'email' => 'member@test.com',
        'password' => Hash::make('Member123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    Member::create([
        'user_id' => $memberUser->id,
        'membership_number' => 'MEM001',
        'student_number' => 'MEM001',
        'joined_on' => now()->toDateString(),
    ]);

    $adminResponse = $this->post('/login', [
        'email' => 'admin@test.com',
        'password' => 'Admin123!',
    ]);
    $adminResponse->assertRedirect(route('admin.dashboard'));

    $this->post('/logout');

    $memberResponse = $this->post('/login', [
        'email' => 'member@test.com',
        'password' => 'Member123!',
    ]);
    $memberResponse->assertRedirect(route('member.dashboard'));
});

test('tamu yang belum login tidak dapat mengakses halaman internal', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->get(route('admin.buku.index'))->assertRedirect(route('login'));
    $this->get(route('member.dashboard'))->assertRedirect(route('login'));
    $this->get(route('member.buku.index'))->assertRedirect(route('login'));
});

test('anggota tidak dapat mengakses route CRUD admin dan ekspor laporan', function () {
    $memberUser = User::create([
        'name' => 'Member User',
        'email' => 'member@test.com',
        'password' => Hash::make('Member123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    Member::create([
        'user_id' => $memberUser->id,
        'membership_number' => 'MEM001',
        'student_number' => 'MEM001',
        'joined_on' => now()->toDateString(),
    ]);

    $this->actingAs($memberUser);

    $this->get(route('admin.dashboard'))->assertRedirect(route('member.dashboard'));
    $this->get(route('admin.buku.index'))->assertRedirect(route('member.dashboard'));
    $this->get(route('admin.anggota.index'))->assertRedirect(route('member.dashboard'));
    $this->get(route('admin.laporan.index'))->assertRedirect(route('member.dashboard'));
    $this->get(route('admin.laporan.pdf'))->assertRedirect(route('member.dashboard'));
});

test('anggota tidak dapat melihat atau memodifikasi notifikasi milik anggota lain', function () {
    $user1 = User::create([
        'name' => 'User One',
        'email' => 'user1@test.com',
        'password' => Hash::make('Secret123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $user2 = User::create([
        'name' => 'User Two',
        'email' => 'user2@test.com',
        'password' => Hash::make('Secret123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $notif1 = Notification::create([
        'user_id' => $user1->id,
        'type' => 'overdue',
        'title' => 'Peringatan User 1',
        'message' => 'Pesan untuk user 1',
    ]);

    $this->actingAs($user2);
    $response = $this->post(route('member.notifikasi.read', $notif1->id));
    $response->assertNotFound();

    expect($notif1->fresh()->read_at)->toBeNull();
});
