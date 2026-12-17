<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaptchaController;

// Healthcheck ringan tanpa memuat asset CDN eksternal
Route::get('/up', fn () => response()->json(['status' => 'ok']))->name('health');

// robots.txt dilayani lewat Laravel agar selalu membawa seluruh Security Headers (HSTS, nosniff, CSP)
Route::get('/robots.txt', function () {
    return response("User-agent: *\nDisallow: /admin\n", 200, [
        'Content-Type'  => 'text/plain; charset=utf-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
    ]);
})->name('robots');

// Halaman Publik (dengan Rate Limiting - OWASP A04)
Route::middleware(['throttle:600,1'])->group(function () {
    Route::get('/', [AnnouncementController::class, 'index'])->name('user.index');
    Route::get('/pengumuman/{id}', [AnnouncementController::class, 'show'])
        ->whereNumber('id')
        ->name('user.show');
    Route::get('/pengumuman/{id}/dokumen', [AnnouncementController::class, 'document'])
        ->whereNumber('id')
        ->name('user.document');
});

// Generator Gambar CAPTCHA Server-Side (SVG)
Route::get('/captcha/image', [CaptchaController::class, 'image'])
    ->middleware('throttle:30,1')
    ->name('captcha.image');

// Rute Autentikasi Admin (Login Terpadu + Verifikasi 2FA OTP Khusus Super Admin + Logout)
Route::get('/admin/login', [AuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login'])
    ->middleware('throttle:300,1')
    ->name('admin.login.submit');

Route::get('/admin/verify-otp', [AuthController::class, 'showOtpForm'])->name('admin.otp.form');
Route::post('/admin/verify-otp', [AuthController::class, 'verifyOtp'])
    ->middleware('throttle:15,1')
    ->name('admin.otp.verify');
Route::post('/admin/verify-otp/resend', [AuthController::class, 'resendOtp'])
    ->middleware('throttle:5,1')
    ->name('admin.otp.resend');
Route::post('/admin/verify-otp/cancel', [AuthController::class, 'cancelOtp'])->name('admin.otp.cancel');

Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');
Route::post('/admin/session-timeout', [AuthController::class, 'timeoutLogout'])->name('admin.session.timeout');

// Rute Terproteksi Admin (Super Admin wajib 2FA OTP; Single Active Session & Idle Timeout 15 Menit)
Route::middleware(['admin.auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/session-ping', [AuthController::class, 'sessionPing'])->name('session.ping');

    Route::get('/pengumuman', [AnnouncementController::class, 'adminIndex'])->name('index');
    Route::post('/pengumuman', [AnnouncementController::class, 'store'])->name('store');
    Route::get('/pengumuman/{id}/edit', [AnnouncementController::class, 'edit'])
        ->whereNumber('id')
        ->name('edit');
    Route::put('/pengumuman/{id}', [AnnouncementController::class, 'update'])
        ->whereNumber('id')
        ->name('update');
    Route::delete('/pengumuman/{id}', [AnnouncementController::class, 'destroy'])
        ->whereNumber('id')
        ->name('destroy');

    // Monitoring Log Aktivitas & Ubah Sandi Akun Kategori — KHUSUS SUPER ADMIN (OWASP A01 & A09)
    Route::middleware(['super.admin'])->group(function () {
        Route::get('/logs', [ActivityLogController::class, 'index'])->name('logs.index');
        Route::get('/logs/export', [ActivityLogController::class, 'export'])->name('logs.export');
        Route::put('/accounts/{userId}/password', [ActivityLogController::class, 'updateCategoryPassword'])
            ->whereNumber('userId')
            ->name('accounts.password.update');
    });
});
