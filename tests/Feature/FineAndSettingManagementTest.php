<?php

use App\Models\Book;
use App\Models\Fine;
use App\Models\LendingSetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\Notification;
use App\Models\User;
use App\Services\LendingService;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->setting = LendingSetting::create([
        'loan_duration_days' => 7,
        'max_active_loans' => 3,
        'daily_fine_rate' => 1000,
        'timezone' => 'Asia/Jakarta',
    ]);

    $this->admin = User::create([
        'name' => 'Admin Keuangan',
        'email' => 'admin_denda@test.com',
        'password' => Hash::make('Admin123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->memberUser = User::create([
        'name' => 'Mahasiswa Denda',
        'email' => 'mhs_denda@test.com',
        'password' => Hash::make('Member123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->member = Member::create([
        'user_id' => $this->memberUser->id,
        'membership_number' => 'NIM-DENDA-01',
        'student_number' => 'NIM-DENDA-01',
        'joined_on' => now()->toDateString(),
    ]);

    $this->book = Book::create([
        'book_code' => 'BK-DENDA-01',
        'title' => 'Sistem Operasi Modern',
        'author_name' => 'Penulis SO',
        'total_stock' => 3,
        'is_active' => true,
    ]);
});

test('tamu dan anggota tidak dapat mengakses manajemen denda dan pengaturan', function (): void {
    $loan = Loan::create([
        'loan_code' => 'PJ-FINE-SEC-1',
        'member_id' => $this->member->id,
        'requested_at' => now()->subDays(10),
    ]);
    $item = LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $this->book->id,
        'status' => 'returned',
        'borrowed_at' => now()->subDays(10),
        'due_on' => now()->subDays(3)->toDateString(),
        'returned_at' => now(),
        'daily_fine_rate' => 1000,
    ]);
    $fine = Fine::create([
        'loan_item_id' => $item->id,
        'final_amount' => 3000,
        'payment_status' => 'unpaid',
    ]);

    $this->get(route('admin.denda.index'))->assertRedirect(route('login'));
    $this->patch(route('admin.denda.pay', $fine->id))->assertRedirect(route('login'));
    $this->get(route('admin.pengaturan.edit'))->assertRedirect(route('login'));
    $this->put(route('admin.pengaturan.update'), [])->assertRedirect(route('login'));

    $this->actingAs($this->memberUser);
    $this->get(route('admin.denda.index'))->assertRedirect(route('member.dashboard'));
    $this->patch(route('admin.denda.pay', $fine->id))->assertRedirect(route('member.dashboard'));
    $this->get(route('admin.pengaturan.edit'))->assertRedirect(route('member.dashboard'));
    $this->put(route('admin.pengaturan.update'), [])->assertRedirect(route('member.dashboard'));
});

test('admin dapat melunasi denda dan mengirim notifikasi pelunasan kepada anggota', function (): void {
    $loan = Loan::create([
        'loan_code' => 'PJ-FINE-001',
        'member_id' => $this->member->id,
        'requested_at' => now()->subDays(10),
    ]);
    $item = LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $this->book->id,
        'status' => 'returned',
        'borrowed_at' => now()->subDays(10),
        'due_on' => now()->subDays(3)->toDateString(),
        'returned_at' => now(),
        'daily_fine_rate' => 1000,
    ]);
    $fine = Fine::create([
        'loan_item_id' => $item->id,
        'final_amount' => 3000,
        'payment_status' => 'unpaid',
    ]);

    $this->actingAs($this->memberUser);
    $this->get(route('member.dashboard'))
        ->assertOk()
        ->assertSee('Tagihan Denda Belum Lunas')
        ->assertSee('Rp 3.000');

    $this->actingAs($this->admin);
    $this->get(route('admin.denda.index', ['status' => 'unpaid']))
        ->assertOk()
        ->assertSee('PJ-FINE-001')
        ->assertSee('Belum Lunas');

    $payResponse = $this->patch(route('admin.denda.pay', $fine->id));
    $payResponse->assertSessionHas('success');

    $fine->refresh();
    expect($fine->payment_status)->toBe('paid')
        ->and($fine->paid_at)->not->toBeNull();

    $notification = Notification::where('user_id', $this->memberUser->id)
        ->where('loan_item_id', $item->id)
        ->where('type', 'fine')
        ->first();
    expect($notification)->not->toBeNull()
        ->and($notification->message)->toContain('Rp 3.000');

    $repeatPay = $this->patch(route('admin.denda.pay', $fine->id));
    $repeatPay->assertSessionHas('error', 'Denda untuk transaksi ini sudah berstatus lunas.');

    $this->actingAs($this->memberUser);
    $this->get(route('member.peminjaman.show', $item->id))
        ->assertOk()
        ->assertSee('Lunas');
});

test('admin dapat memperbarui pengaturan peminjaman dan aturan baru langsung berlaku', function (): void {
    $this->actingAs($this->admin);

    $this->get(route('admin.pengaturan.edit'))
        ->assertOk()
        ->assertSee('Parameter Operasional Sirkulasi');

    $invalidResponse = $this->from(route('admin.pengaturan.edit'))
        ->put(route('admin.pengaturan.update'), [
            'loan_duration_days' => 0,
            'max_active_loans' => 100,
            'daily_fine_rate' => -500,
            'timezone' => 'Invalid/Timezone',
        ]);
    $invalidResponse->assertSessionHasErrors([
        'loan_duration_days',
        'max_active_loans',
        'daily_fine_rate',
        'timezone',
    ]);

    $validResponse = $this->put(route('admin.pengaturan.update'), [
        'loan_duration_days' => 14,
        'max_active_loans' => 5,
        'daily_fine_rate' => 2500,
        'timezone' => 'Asia/Makassar',
    ]);
    $validResponse->assertRedirect(route('admin.pengaturan.edit'));
    $validResponse->assertSessionHas('success');

    $service = app(LendingService::class);
    $freshSettings = $service->getSettings();
    expect($freshSettings->loan_duration_days)->toBe(14)
        ->and($freshSettings->max_active_loans)->toBe(5)
        ->and((int) $freshSettings->daily_fine_rate)->toBe(2500)
        ->and($freshSettings->timezone)->toBe('Asia/Makassar');

    $loanItem = $service->borrowBook($this->memberUser, $this->book->id);
    expect($loanItem->daily_fine_rate)->toBe(2500);
});
