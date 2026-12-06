<?php

use App\Http\Controllers\AccountRoleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CitizenReportController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportAttachmentController;
use App\Http\Controllers\ResidencyController;
use App\Http\Controllers\SiteAppearanceController;
use App\Http\Controllers\StaffReportController;
use App\Models\Report;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $counts = Report::query()->selectRaw('status, COUNT(*) AS total')
        ->groupBy('status')->pluck('total', 'status');

    return view('home', ['stats' => [
        'total' => $counts->sum(),
        'selesai' => (int) $counts->get('selesai', 0),
        'proses' => $counts->only(['ditugaskan', 'sedang_ditangani', 'menunggu_pemeriksaan'])->sum(),
    ]]);
})->name('home');

Route::get('/lacak', [CitizenReportController::class, 'track'])
    ->middleware('throttle:60,1,lacak')->name('reports.track');

Route::get('/tampilan/media/{type}', [SiteAppearanceController::class, 'media'])
    ->whereIn('type', ['logo'])->name('appearance.media');

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])
        ->middleware('throttle:15,1,masuk');
    Route::get('/daftar', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])
        ->middleware('throttle:10,1,daftar');
    Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:5,1,permintaan-reset')->name('password.email');
    Route::get('/atur-ulang-kata-sandi/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/atur-ulang-kata-sandi', [PasswordResetController::class, 'update'])
        ->middleware('throttle:10,1,reset-kata-sandi')->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:warga')->group(function (): void {
        Route::get('/verifikasi-domisili', [ResidencyController::class, 'show'])->name('residency.show');
        Route::patch('/verifikasi-domisili', [ResidencyController::class, 'resubmit'])->name('residency.resubmit');
        Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
        Route::patch('/profil/kata-sandi', [ProfileController::class, 'updatePassword'])->name('profile.password');
    });

    Route::middleware('role:super_admin')->group(function (): void {
        Route::get('/tampilan', [SiteAppearanceController::class, 'edit'])->name('appearance.edit');
        Route::patch('/tampilan', [SiteAppearanceController::class, 'update'])->name('appearance.update');
        Route::get('/akun/{account}/hapus', [AccountRoleController::class, 'confirmDeletion'])
            ->whereNumber('account')->name('accounts.confirm-delete');
        Route::delete('/akun/{account}', [AccountRoleController::class, 'destroy'])
            ->whereNumber('account')->name('accounts.destroy');
    });

    Route::middleware('role:admin,super_admin')->prefix('akun')->name('accounts.')
        ->group(function (): void {
            Route::get('/', [AccountRoleController::class, 'index'])->name('index');
            Route::get('/baru', [AccountRoleController::class, 'create'])->name('create');
            Route::post('/', [AccountRoleController::class, 'store'])->name('store');
            Route::get('/{account}/peran', [AccountRoleController::class, 'edit'])
                ->whereNumber('account')->name('edit');
            Route::patch('/{account}', [AccountRoleController::class, 'update'])
                ->whereNumber('account')->name('update');
        });

    Route::middleware('role:admin,super_admin')->prefix('akun')->group(function (): void {
        Route::get('/verifikasi-domisili', [ResidencyController::class, 'index'])->name('residency.index');
        Route::patch('/verifikasi-domisili/{account}', [ResidencyController::class, 'review'])
            ->whereNumber('account')->name('residency.review');
    });

    Route::prefix('pengaduan')->name('reports.')->group(function (): void {
        Route::middleware(['role:warga', 'residency.verified'])->group(function (): void {
            Route::get('/', [CitizenReportController::class, 'index'])->name('index');
            Route::get('/baru', [CitizenReportController::class, 'create'])->name('create');
            Route::post('/', [CitizenReportController::class, 'store'])->name('store');
            Route::get('/{report}', [CitizenReportController::class, 'show'])
                ->whereNumber('report')->name('show');
            Route::post('/{report}/perbaikan', [CitizenReportController::class, 'supplement'])
                ->whereNumber('report')->name('supplement');
        });

        Route::get('/{report}/bukti', [ReportAttachmentController::class, 'show'])
            ->whereNumber('report')->name('attachment');
        Route::get('/{report}/riwayat/{update}/bukti', [ReportAttachmentController::class, 'updatePhoto'])
            ->whereNumber(['report', 'update'])->name('updates.attachment');
    });

    Route::middleware('role:admin,petugas,kades')->prefix('panel')->name('staff.')
        ->group(function (): void {
            Route::get('/', [StaffReportController::class, 'index'])->name('index');
            Route::get('/{report}', [StaffReportController::class, 'show'])
                ->whereNumber('report')->name('show');
            Route::post('/{report}', [StaffReportController::class, 'update'])
                ->whereNumber('report')->name('update');
        });
});
