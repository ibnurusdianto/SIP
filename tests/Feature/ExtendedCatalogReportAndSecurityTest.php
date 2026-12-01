<?php

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\LendingSetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    LendingSetting::create([
        'loan_duration_days' => 7,
        'max_active_loans' => 3,
        'daily_fine_rate' => 1000,
        'timezone' => 'Asia/Jakarta',
    ]);

    $this->admin = User::create([
        'name' => 'Admin Sistem',
        'email' => 'admin_ext@test.com',
        'password' => Hash::make('Admin123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->memberUser = User::create([
        'name' => '=FormulaUser',
        'email' => 'member_ext@test.com',
        'password' => Hash::make('Member123!'),
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->member = Member::create([
        'user_id' => $this->memberUser->id,
        'membership_number' => 'NIM-EXT-01',
        'student_number' => 'NIM-EXT-01',
        'joined_on' => now()->toDateString(),
    ]);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

test('respons web menyertakan header keamanan standar', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('admin dapat melihat arsip buku dan memulihkan buku yang diarsipkan', function (): void {
    $this->actingAs($this->admin);

    $book = Book::create([
        'book_code' => 'BK-EXT-ARSIP',
        'title' => 'Buku Arsip Katalog',
        'author_name' => 'Penulis Arsip',
        'total_stock' => 2,
        'is_active' => false,
    ]);
    $book->delete();

    $this->get(route('admin.buku.archive-index'))
        ->assertOk()
        ->assertSee('Buku Arsip Katalog');

    $restoreResponse = $this->post(route('admin.buku.restore', $book->id));
    $restoreResponse->assertRedirect(route('admin.buku.index'));
    $restoreResponse->assertSessionHas('success');

    $restored = Book::find($book->id);
    expect($restored)->not->toBeNull()
        ->and($restored->is_active)->toBeTrue();
});

test('admin dapat menghapus sampul buku dan memperbarui status eksemplar fisik dengan aman', function (): void {
    Storage::fake('public');
    $this->actingAs($this->admin);

    $cover = UploadedFile::fake()->create('sampul.jpg', 100, 'image/jpeg');
    $coverPath = $cover->store('covers', 'public');

    $book = Book::create([
        'book_code' => 'BK-EXT-COPY',
        'title' => 'Buku Uji Eksemplar',
        'author_name' => 'Penulis Uji',
        'total_stock' => 2,
        'cover_image' => $coverPath,
        'is_active' => true,
    ]);

    $copy1 = BookCopy::create([
        'book_id' => $book->id,
        'inventory_code' => 'BK-EXT-COPY-001',
        'inventory_status' => 'circulating',
    ]);
    $copy2 = BookCopy::create([
        'book_id' => $book->id,
        'inventory_code' => 'BK-EXT-COPY-002',
        'inventory_status' => 'circulating',
    ]);

    $this->put(route('admin.buku.update', $book->id), [
        'title' => 'Buku Uji Eksemplar',
        'author_name' => 'Penulis Uji',
        'total_stock' => 2,
        'remove_cover_image' => '1',
    ])->assertRedirect(route('admin.buku.index'));

    expect($book->fresh()->cover_image)->toBeNull();
    Storage::disk('public')->assertMissing($coverPath);

    $this->patch(route('admin.buku.copy-status', [$book->id, $copy2->id]), [
        'inventory_status' => 'damaged',
    ])->assertSessionHas('success');
    expect($copy2->fresh()->inventory_status)->toBe('damaged');

    $loan = Loan::create([
        'loan_code' => 'PJ-COPY-LOCK',
        'member_id' => $this->member->id,
        'requested_at' => now(),
    ]);
    LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $book->id,
        'book_copy_id' => $copy1->id,
        'status' => 'borrowed',
        'borrowed_at' => now(),
        'due_on' => now()->addDays(7)->toDateString(),
    ]);

    $this->patch(route('admin.buku.copy-status', [$book->id, $copy1->id]), [
        'inventory_status' => 'lost',
    ])->assertSessionHas('error');
    expect($copy1->fresh()->inventory_status)->toBe('circulating');
});

test('admin dapat mengelola kategori dan kategori yang masih digunakan buku tidak dapat dihapus', function (): void {
    $this->actingAs($this->admin);

    $usedCategory = Category::create(['name' => 'Kategori Dipakai']);
    $unusedCategory = Category::create(['name' => 'Kategori Kosong']);

    Book::create([
        'category_id' => $usedCategory->id,
        'book_code' => 'BK-CAT-USE',
        'title' => 'Buku Terkait Kategori',
        'author_name' => 'Penulis',
        'total_stock' => 1,
        'is_active' => true,
    ]);

    $this->get(route('admin.kategori.index'))
        ->assertOk()
        ->assertSee('Kategori Dipakai')
        ->assertSee('Kategori Kosong');

    $this->put(route('admin.kategori.update', $unusedCategory->id), [
        'name' => 'Kategori Baru Renamed',
    ])->assertRedirect(route('admin.kategori.index'));
    expect($unusedCategory->fresh()->name)->toBe('Kategori Baru Renamed');

    $this->delete(route('admin.kategori.destroy', $usedCategory->id))
        ->assertSessionHas('error');
    expect(Category::find($usedCategory->id))->not->toBeNull();

    $this->delete(route('admin.kategori.destroy', $unusedCategory->id))
        ->assertRedirect(route('admin.kategori.index'));
    expect(Category::find($unusedCategory->id))->toBeNull();
});

test('ekspor csv laporan menerapkan filter, menyertakan BOM UTF-8, dan menetralkan formula injection', function (): void {
    $this->actingAs($this->admin);

    $book = Book::create([
        'book_code' => 'BK-CSV-01',
        'title' => '+SUM(1,2) Buku Uji',
        'author_name' => 'Penulis CSV',
        'total_stock' => 2,
        'is_active' => true,
    ]);

    $loan = Loan::create([
        'loan_code' => 'PJ-CSV-001',
        'member_id' => $this->member->id,
        'requested_at' => Carbon::parse('2026-11-05 10:00:00'),
    ]);

    LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $book->id,
        'status' => 'borrowed',
        'borrowed_at' => Carbon::parse('2026-11-05 10:00:00'),
        'due_on' => '2026-11-12',
        'daily_fine_rate' => 1000,
    ]);

    $response = $this->get(route('admin.laporan.csv', [
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-10',
    ]));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');

    $csvContent = $response->streamedContent();
    expect(str_starts_with($csvContent, "\xEF\xBB\xBF"))->toBeTrue()
        ->and($csvContent)->toContain('PJ-CSV-001')
        ->and($csvContent)->toContain("'=FormulaUser")
        ->and($csvContent)->toContain("'+SUM(1,2) Buku Uji");
});

test('admin dapat memicu pengingat keterlambatan secara manual tanpa duplikasi notifikasi', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));

    $book = Book::create([
        'book_code' => 'BK-REM-01',
        'title' => 'Buku Pengingat',
        'author_name' => 'Penulis',
        'total_stock' => 2,
        'is_active' => true,
    ]);

    $loan = Loan::create([
        'loan_code' => 'PJ-REM-001',
        'member_id' => $this->member->id,
        'requested_at' => Carbon::parse('2026-11-01 10:00:00'),
    ]);

    LoanItem::create([
        'loan_id' => $loan->id,
        'book_id' => $book->id,
        'status' => 'borrowed',
        'borrowed_at' => Carbon::parse('2026-11-01 10:00:00'),
        'due_on' => '2026-11-08',
        'daily_fine_rate' => 1000,
    ]);

    $this->actingAs($this->admin);

    $first = $this->post(route('admin.peminjaman.reminders'));
    $first->assertSessionHas('success');
    expect(Notification::where('user_id', $this->memberUser->id)->where('type', 'overdue')->count())->toBe(1);

    $second = $this->post(route('admin.peminjaman.reminders'));
    $second->assertSessionHas('info');
    expect(Notification::where('user_id', $this->memberUser->id)->where('type', 'overdue')->count())->toBe(1);
});

test('halaman buat peminjaman admin tidak mengalami query N+1 terhadap jumlah anggota maupun buku', function (): void {
    for ($i = 1; $i <= 5; $i++) {
        $u = User::create([
            'name' => "Member {$i}",
            'email' => "m{$i}_nplus1@test.com",
            'password' => Hash::make('password'),
            'role' => 'member',
            'is_active' => true,
        ]);
        Member::create([
            'user_id' => $u->id,
            'membership_number' => "NIM-NP1-{$i}",
            'student_number' => "NIM-NP1-{$i}",
            'joined_on' => now()->toDateString(),
        ]);
        Book::create([
            'book_code' => "BK-NP1-{$i}",
            'title' => "Buku NP1 {$i}",
            'author_name' => 'Penulis',
            'total_stock' => 3,
            'is_active' => true,
        ]);
    }

    $this->actingAs($this->admin);

    DB::enableQueryLog();
    $response = $this->get(route('admin.peminjaman.create'));
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk();
    expect(count($queries))->toBeLessThan(12);
});
