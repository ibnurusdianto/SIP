<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\BookController as AdminBookController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LoanController as AdminLoanController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ReturnController as AdminReturnController;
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
Route::post('/login', [AuthController::class, 'login']);

Route::get('/daftar', [AuthController::class, 'showDaftarForm'])->name('daftar');
Route::post('/daftar', [AuthController::class, 'daftar']);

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

    Route::post('/kategori', [AdminCategoryController::class, 'store'])->name('kategori.store');

    Route::resource('buku', AdminBookController::class)->parameters(['buku' => 'buku']);

    Route::get('/anggota/arsip', [AdminMemberController::class, 'archiveIndex'])->name('anggota.archive-index');
    Route::post('/anggota/{id}/pulihkan', [AdminMemberController::class, 'restore'])->name('anggota.restore')->whereNumber('id');
    Route::resource('anggota', AdminMemberController::class)->parameters(['anggota' => 'anggota'])->except(['show'])->whereNumber('anggota');
    Route::get('/anggota/{anggota}', [AdminMemberController::class, 'show'])->name('anggota.show')->withTrashed()->whereNumber('anggota');
    Route::post('/anggota/{anggota}/arsip', [AdminMemberController::class, 'archive'])->name('anggota.archive')->withTrashed()->whereNumber('anggota');
    Route::patch('/anggota/{anggota}/nonaktifkan', [AdminMemberController::class, 'deactivate'])->name('anggota.deactivate')->whereNumber('anggota');
    Route::patch('/anggota/{anggota}/aktifkan', [AdminMemberController::class, 'activate'])->name('anggota.activate')->whereNumber('anggota');
    Route::patch('/anggota/{anggota}/toggle-status', [AdminMemberController::class, 'toggleStatus'])->name('anggota.toggle-status')->whereNumber('anggota');

    Route::resource('admins', AdminUserController::class)->parameters(['admins' => 'admin']);
    Route::patch('/admins/{admin}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('admins.toggle-status');

    Route::get('/peminjaman', [AdminLoanController::class, 'index'])->name('peminjaman.index');
    Route::get('/peminjaman/create', [AdminLoanController::class, 'create'])->name('peminjaman.create');
    Route::post('/peminjaman', [AdminLoanController::class, 'store'])->name('peminjaman.store');
    Route::get('/peminjaman/{id}', [AdminLoanController::class, 'show'])->name('peminjaman.show');

    Route::get('/pengembalian', [AdminReturnController::class, 'index'])->name('pengembalian.index');
    Route::get('/pengembalian/{id}/create', [AdminReturnController::class, 'create'])->name('pengembalian.create');
    Route::post('/pengembalian/{id}', [AdminReturnController::class, 'store'])->name('pengembalian.store');

    Route::get('/laporan', [AdminReportController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/pdf', [AdminReportController::class, 'exportPdf'])->name('laporan.pdf');

    Route::get('/profil', [AdminProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [AdminProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');
});

Route::middleware(['auth', 'role:member'])->prefix('member')->as('member.')->group(function (): void {
    Route::get('/dashboard', [MemberDashboardController::class, 'index'])->name('dashboard');

    Route::get('/buku', [MemberBookController::class, 'index'])->name('buku.index');
    Route::get('/buku/{id}', [MemberBookController::class, 'show'])->name('buku.show');

    Route::get('/peminjaman', [MemberLoanController::class, 'index'])->name('peminjaman.index');
    Route::post('/peminjaman', [MemberLoanController::class, 'store'])->name('peminjaman.store');
    Route::get('/peminjaman/{id}', [MemberLoanController::class, 'show'])->name('peminjaman.show');

    Route::get('/notifikasi', [MemberNotificationController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/{id}/read', [MemberNotificationController::class, 'markAsRead'])->name('notifikasi.read');
    Route::post('/notifikasi/read-all', [MemberNotificationController::class, 'markAllAsRead'])->name('notifikasi.mark-all-read');

    Route::get('/profil', [MemberProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [MemberProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [MemberProfileController::class, 'updatePassword'])->name('profile.password');
});
