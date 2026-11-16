<?php

use App\Models\Book;
use App\Models\LendingSetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Hasna Admin',
        'email' => 'admin@test.com',
        'password' => Hash::make('Admin123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    LendingSetting::create([
        'loan_duration_days' => 7,
        'max_active_loans' => 3,
        'daily_fine_rate' => 1000,
        'timezone' => 'Asia/Jakarta',
    ]);

    $this->memberUser = User::create([
        'name' => 'Mahasiswa Test',
        'email' => 'mhs@test.com',
        'password' => Hash::make('password'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->member = Member::create([
        'user_id' => $this->memberUser->id,
        'membership_number' => 'NIM-REP',
        'student_number' => 'NIM-REP',
        'joined_on' => now()->toDateString(),
    ]);

    $this->book = Book::create([
        'book_code' => 'BK-REP',
        'title' => 'Buku Laporan',
        'author_name' => 'Penulis Laporan',
        'total_stock' => 5,
        'is_active' => true,
    ]);
});

test('laporan admin memfilter data dengan benar dan dapat mengekspor PDF', function () {
    $this->actingAs($this->admin);

    $loan = Loan::create([
        'loan_code' => 'PJ-REP-001',
        'member_id' => $this->member->id,
        'requested_at' => Carbon::parse('2026-11-01 10:00:00'),
    ]);

    LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $this->book->id,
        'status' => 'borrowed',
        'borrowed_at' => Carbon::parse('2026-11-01 10:00:00'),
        'due_on' => '2026-11-08',
        'daily_fine_rate' => 1000,
    ]);

    $previewResponse = $this->get(route('admin.laporan.index', [
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-05',
        'status' => 'borrowed',
    ]));

    $previewResponse->assertOk();
    $previewResponse->assertSee('PJ-REP-001');
    $previewResponse->assertSee('Buku Laporan');

    $pdfResponse = $this->get(route('admin.laporan.pdf', [
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-05',
        'status' => 'borrowed',
    ]));

    $pdfResponse->assertOk();
    expect($pdfResponse->headers->get('content-type'))->toBe('application/pdf');
    expect($pdfResponse->headers->get('content-disposition'))->toContain('attachment');
});

test('command pengecekan keterlambatan tidak menduplikasi notifikasi saat dijalankan berulang', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-15 10:00:00'));

    $loan = Loan::create([
        'loan_code' => 'PJ-OVERDUE-1',
        'member_id' => $this->member->id,
        'requested_at' => Carbon::parse('2026-11-01 10:00:00'),
    ]);

    $item = LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $this->book->id,
        'status' => 'borrowed',
        'borrowed_at' => Carbon::parse('2026-11-01 10:00:00'),
        'due_on' => '2026-11-08',
        'daily_fine_rate' => 1000,
    ]);

    Artisan::call('library:check-overdue');

    expect(Notification::where('user_id', $this->memberUser->id)->count())->toBe(1);
    $notif = Notification::where('user_id', $this->memberUser->id)->first();
    expect($notif->type)->toBe('overdue')
        ->and($notif->loan_item_id)->toBe($item->id);

    Artisan::call('library:check-overdue');

    expect(Notification::where('user_id', $this->memberUser->id)->count())->toBe(1);

    Carbon::setTestNow();
});
