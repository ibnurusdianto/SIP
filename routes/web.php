<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\BookController as AdminBookController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FineController as AdminFineController;
use App\Http\Controllers\Admin\LoanController as AdminLoanController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ReturnController as AdminReturnController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Member\BookController as MemberBookController;
use App\Http\Controllers\Member\DashboardController as MemberDashboardController;
use App\Http\Controllers\Member\LoanController as MemberLoanController;
use App\Http\Controllers\Member\NotificationController as MemberNotificationController;
use App\Http\Controllers\Member\ProfileController as MemberProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
});

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::get('/daftar', [AuthController::class, 'showDaftarForm'])->name('daftar');
Route::post('/daftar', [AuthController::class, 'daftar'])->middleware('throttle:register');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->get('/dashboard', function () {
    $user = auth()->user();

    if ($user && $user->role === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('member.dashboard');
})->name('dashboard');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->as('admin.')->group(function (): void {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/kategori', [AdminCategoryController::class, 'index'])->name('kategori.index');
    Route::post('/kategori', [AdminCategoryController::class, 'store'])->name('kategori.store');
    Route::put('/kategori/{category}', [AdminCategoryController::class, 'update'])->name('kategori.update')->whereNumber('category');
    Route::delete('/kategori/{category}', [AdminCategoryController::class, 'destroy'])->name('kategori.destroy')->whereNumber('category');

    Route::get('/buku/arsip', [AdminBookController::class, 'archiveIndex'])->name('buku.archive-index');
    Route::post('/buku/{id}/pulihkan', [AdminBookController::class, 'restore'])->name('buku.restore')->whereNumber('id');
    Route::patch('/buku/{buku}/eksemplar/{copy}', [AdminBookController::class, 'updateCopyStatus'])->name('buku.copy-status')->whereNumber(['buku', 'copy']);
    Route::resource('buku', AdminBookController::class)->parameters(['buku' => 'buku'])->whereNumber('buku');

    Route::get('/anggota/arsip', [AdminMemberController::class, 'archiveIndex'])->name('anggota.archive-index');
    Route::post('/anggota/{id}/pulihkan', [AdminMemberController::class, 'restore'])->name('anggota.restore')->whereNumber('id');
    Route::resource('anggota', AdminMemberController::class)->parameters(['anggota' => 'anggota'])->except(['show'])->whereNumber('anggota');
    Route::get('/anggota/{anggota}', [AdminMemberController::class, 'show'])->name('anggota.show')->withTrashed()->whereNumber('anggota');
    Route::post('/anggota/{anggota}/arsip', [AdminMemberController::class, 'archive'])->name('anggota.archive')->withTrashed()->whereNumber('anggota');
    Route::patch('/anggota/{anggota}/nonaktifkan', [AdminMemberController::class, 'deactivate'])->name('anggota.deactivate')->whereNumber('anggota');
    Route::patch('/anggota/{anggota}/aktifkan', [AdminMemberController::class, 'activate'])->name('anggota.activate')->whereNumber('anggota');
    Route::patch('/anggota/{anggota}/toggle-status', [AdminMemberController::class, 'toggleStatus'])->name('anggota.toggle-status')->whereNumber('anggota');

    Route::resource('admins', AdminUserController::class)->parameters(['admins' => 'admin'])->whereNumber('admin');
    Route::patch('/admins/{admin}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('admins.toggle-status')->whereNumber('admin');

    Route::get('/peminjaman', [AdminLoanController::class, 'index'])->name('peminjaman.index');
    Route::get('/peminjaman/create', [AdminLoanController::class, 'create'])->name('peminjaman.create');
    Route::post('/peminjaman', [AdminLoanController::class, 'store'])->name('peminjaman.store');
    Route::post('/peminjaman/kirim-pengingat', [AdminLoanController::class, 'sendOverdueReminders'])->name('peminjaman.reminders');
    Route::get('/peminjaman/{id}', [AdminLoanController::class, 'show'])->name('peminjaman.show')->whereNumber('id');

    Route::get('/pengembalian', [AdminReturnController::class, 'index'])->name('pengembalian.index');
    Route::get('/pengembalian/{id}/create', [AdminReturnController::class, 'create'])->name('pengembalian.create')->whereNumber('id');
    Route::post('/pengembalian/{id}', [AdminReturnController::class, 'store'])->name('pengembalian.store')->whereNumber('id');

    Route::get('/denda', [AdminFineController::class, 'index'])->name('denda.index');
    Route::patch('/denda/{fine}/bayar', [AdminFineController::class, 'markAsPaid'])->name('denda.pay')->whereNumber('fine');

    Route::get('/laporan', [AdminReportController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/pdf', [AdminReportController::class, 'exportPdf'])->name('laporan.pdf');
    Route::get('/laporan/csv', [AdminReportController::class, 'exportCsv'])->name('laporan.csv');

    Route::get('/pengaturan', [AdminSettingController::class, 'edit'])->name('pengaturan.edit');
    Route::put('/pengaturan', [AdminSettingController::class, 'update'])->name('pengaturan.update');

    Route::get('/profil', [AdminProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [AdminProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');
});

Route::middleware(['auth', 'role:member'])->prefix('member')->as('member.')->group(function (): void {
    Route::get('/dashboard', [MemberDashboardController::class, 'index'])->name('dashboard');

    Route::get('/buku', [MemberBookController::class, 'index'])->name('buku.index');
    Route::get('/buku/{id}', [MemberBookController::class, 'show'])->name('buku.show')->whereNumber('id');

    Route::get('/peminjaman', [MemberLoanController::class, 'index'])->name('peminjaman.index');
    Route::post('/peminjaman', [MemberLoanController::class, 'store'])->name('peminjaman.store');
    Route::get('/peminjaman/{id}', [MemberLoanController::class, 'show'])->name('peminjaman.show')->whereNumber('id');

    Route::get('/notifikasi', [MemberNotificationController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/{id}/read', [MemberNotificationController::class, 'markAsRead'])->name('notifikasi.read')->whereNumber('id');
    Route::post('/notifikasi/read-all', [MemberNotificationController::class, 'markAllAsRead'])->name('notifikasi.mark-all-read');

    Route::get('/profil', [MemberProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [MemberProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [MemberProfileController::class, 'updatePassword'])->name('profile.password');
});
