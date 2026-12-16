<?php

namespace App\Http\Controllers;

use App\Models\OtpCode;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS       = 5;
    private const LOGIN_DECAY_SECONDS      = 900; // 15 menit lockout
    private const IDLE_TIMEOUT_SECONDS     = 900; // 15 menit idle timeout
    private const ABSOLUTE_TIMEOUT_SECONDS = 7200; // 2 jam batas maksimal sesi
    private const OTP_TTL_MINUTES          = 5;
    private const OTP_MAX_ATTEMPTS         = 5;
    private const OTP_RESEND_COOLDOWN      = 60;  // 60 detik
    private const PENDING_TTL_SECONDS      = 600; // 10 menit batas halaman OTP

    /** Dummy bcrypt hash untuk mencegah timing attack (User Enumeration - OWASP A07) */
    private const DUMMY_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    private function isAuthenticatedAdmin(Request $request): bool
    {
        if (! session('admin_logged_in') || ! session('admin_user_id')) {
            return false;
        }

        $now        = time();
        $lastActive = (int) session('session_last_activity', 0);
        $createdAt  = (int) session('session_created_at', 0);

        if (($lastActive > 0 && ($now - $lastActive) > self::IDLE_TIMEOUT_SECONDS) ||
            ($createdAt > 0 && ($now - $createdAt) > self::ABSOLUTE_TIMEOUT_SECONDS)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return false;
        }

        $expectedUaHash = (string) session('session_ua_hash', '');
        $currentUaHash  = hash('sha256', (string) ($request->userAgent() ?? ''));
        if ($expectedUaHash === '' || ! hash_equals($expectedUaHash, $currentUaHash)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return false;
        }

        $userId       = (int) session('admin_user_id');
        $sessionToken = (string) session('active_session_token', '');
        $latestToken  = (string) Cache::get("active_session_user_{$userId}", '');

        if ($sessionToken === '' || $latestToken === '' || ! hash_equals($latestToken, $sessionToken)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return false;
        }

        if (session('admin_role') === 'super') {
            return (bool) session('admin_otp_verified');
        }

        return session('admin_role') === 'category';
    }

    // Tampilkan Halaman Login Admin
    public function showLoginForm(Request $request)
    {
        if ($this->isAuthenticatedAdmin($request)) {
            return redirect()->route('admin.index');
        }

        return view('auth.login');
    }

    // Tahap 1: Validasi CAPTCHA, Rate Limiting, Email & Password
    // - super_admin    -> Wajib lanjut ke verifikasi 2FA OTP (Risk-Based Authentication)
    // - category_admin -> Langsung masuk ke dashboard kategorinya (tanpa OTP)
    public function login(Request $request)
    {
        $request->validate([
            'email'    => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:128'],
            'captcha'  => ['required', 'string', 'max:10'],
        ], [
            'captcha.required' => 'Kode keamanan (CAPTCHA) wajib diisi.',
        ]);

        $email       = strtolower(trim((string) $request->input('email')));
        $throttleKey = 'admin-login:' . sha1($email . '|' . $request->ip());

        // 1. Cek Brute Force / Account Lockout (OWASP A04 & A07)
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $minutes = (int) ceil($seconds / 60);

            ActivityLogger::record(
                $request,
                'LOGIN_LOCKED',
                'WARNING',
                "Percobaan login diblokir sementara ({$seconds} detik tersisa) karena terlalu banyak gagal login.",
                null,
                $email
            );

            return back()
                ->withInput($request->only('email'))
                ->with('error', "Terlalu banyak percobaan login gagal. Coba lagi dalam {$minutes} menit ({$seconds} detik).");
        }

        // 2. Verifikasi CAPTCHA sekali pakai
        if (! CaptchaController::verify($request, $request->input('captcha'))) {
            ActivityLogger::record(
                $request,
                'CAPTCHA_FAILED',
                'FAILED',
                'Kode CAPTCHA tidak valid atau sudah kedaluwarsa.',
                null,
                $email
            );

            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Kode keamanan (CAPTCHA) salah atau sudah kedaluwarsa. Silakan coba lagi.');
        }

        // 3. Cek kredensial user (dengan proteksi timing attack)
        $user       = User::where('email', $email)->first();
        $passwordOk = $user
            ? Hash::check((string) $request->input('password'), $user->password)
            : Hash::check((string) $request->input('password'), self::DUMMY_HASH) && false;

        $roleValid = $user && (
            $user->role === 'super_admin' ||
            ($user->role === 'category_admin' && ! empty($user->category))
        );

        if (! $passwordOk || ! $roleValid) {
            RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);
            $remaining = max(0, self::MAX_LOGIN_ATTEMPTS - RateLimiter::attempts($throttleKey));

            ActivityLogger::record(
                $request,
                'LOGIN_FAILED',
                'FAILED',
                "Kredensial salah atau role tidak valid. Sisa percobaan sebelum kunci: {$remaining}.",
                $user?->id,
                $email,
                $user?->role
            );

            // Pesan error generik (anti User Enumeration - OWASP A07)
            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Email atau Kata Sandi salah! Sisa percobaan: ' . $remaining . '.');
        }

        // 4. Kredensial valid -> Bersihkan counter gagal & regenerasi ID sesi (Anti Session Fixation)
        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        session()->forget([
            'admin_logged_in',
            'admin_otp_verified',
            'admin_role',
            'admin_category',
            'admin_user_id',
            'admin_email',
            'admin_name',
            'active_session_token',
            'otp_pending_user_id',
            'otp_pending_email',
            'otp_pending_ua_hash',
            'otp_pending_started_at',
            'otp_demo_code',
        ]);

        // 5A. Jalur SUPER ADMIN -> Wajib verifikasi 2FA OTP
        if ($user->role === 'super_admin') {
            session([
                'otp_pending_user_id'    => $user->id,
                'otp_pending_email'      => $user->email,
                'otp_pending_ua_hash'    => hash('sha256', (string) ($request->userAgent() ?? '')),
                'otp_pending_started_at' => time(),
            ]);

            ActivityLogger::record(
                $request,
                'LOGIN_STEP1_SUCCESS',
                'SUCCESS',
                'Password & CAPTCHA valid (Super Admin). Melanjutkan ke tahap verifikasi 2FA OTP.',
                $user->id,
                $user->email,
                'super'
            );

            $this->issueOtp($request, $user, false);

            return redirect()->route('admin.otp.form')
                ->with('info', 'Kode OTP 6 digit telah dibuat dan dikirim ke email Super Admin. Berlaku 5 menit.');
        }

        // 5B. Jalur ADMIN KATEGORI -> Langsung masuk ke dashboard kategorinya (dengan Single Active Session)
        $request->session()->regenerateToken();
        $now          = time();
        $sessionToken = $this->issueSingleSessionToken($user->id);

        session([
            'admin_logged_in'       => true,
            'admin_otp_verified'    => false,
            'admin_role'            => 'category',
            'admin_category'        => $user->category,
            'admin_user_id'         => $user->id,
            'admin_email'           => $user->email,
            'admin_name'            => $user->name,
            'active_session_token'  => $sessionToken,
            'session_ua_hash'       => hash('sha256', (string) ($request->userAgent() ?? '')),
            'session_pw_hash'       => hash('sha256', (string) $user->password),
            'session_ip'            => $request->ip(),
            'session_created_at'    => $now,
            'session_last_activity' => $now,
        ]);

        ActivityLogger::record(
            $request,
            'LOGIN_SUCCESS',
            'SUCCESS',
            'Login Admin Kategori (' . $user->category . ') berhasil melalui Email, Password & CAPTCHA.',
            $user->id,
            $user->email,
            'category'
        );

        return redirect()->route('admin.index')
            ->with('success', 'Berhasil masuk sebagai perwakilan ' . $user->category . '!');
    }

    // Tahap 2 (Khusus Super Admin): Tampilkan Halaman Verifikasi OTP
    public function showOtpForm(Request $request)
    {
        if ($this->isAuthenticatedAdmin($request)) {
            return redirect()->route('admin.index');
        }

        $user = $this->resolvePendingSuperAdmin($request);
        if (! $user) {
            return redirect()->route('admin.login')
                ->with('error', 'Sesi verifikasi OTP Super Admin tidak ditemukan atau telah kedaluwarsa. Silakan login ulang.');
        }

        $maskedEmail = $this->maskEmail($user->email);
        $demoOtp     = $this->isOtpDemoMode() ? session('otp_demo_code') : null;

        return view('auth.verify-otp', compact('maskedEmail', 'demoOtp'));
    }

    // Tahap 2 (Khusus Super Admin): Proses Verifikasi Kode OTP
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits'   => 'Kode OTP harus terdiri dari tepat 6 angka.',
        ]);

        $user = $this->resolvePendingSuperAdmin($request);
        if (! $user) {
            return redirect()->route('admin.login')
                ->with('error', 'Sesi verifikasi OTP telah berakhir. Silakan login kembali.');
        }

        $otpRecord = OtpCode::where('user_id', $user->id)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $otpRecord) {
            ActivityLogger::record($request, 'OTP_VERIFY_FAILED', 'FAILED', 'Tidak ditemukan OTP aktif untuk Super Admin.', $user->id, $user->email, 'super');
            return back()->with('error', 'Kode OTP tidak ditemukan. Silakan klik Kirim Ulang OTP.');
        }

        if ($otpRecord->expires_at->isPast()) {
            ActivityLogger::record($request, 'OTP_VERIFY_FAILED', 'FAILED', 'Kode OTP sudah kedaluwarsa (> 5 menit).', $user->id, $user->email, 'super');
            return back()->with('error', 'Kode OTP sudah kedaluwarsa. Silakan minta kode OTP baru.');
        }

        if ($otpRecord->attempts >= self::OTP_MAX_ATTEMPTS) {
            ActivityLogger::record($request, 'OTP_MAX_ATTEMPTS', 'WARNING', 'Percobaan verifikasi OTP melebihi batas maksimal (5x).', $user->id, $user->email, 'super');
            return back()->with('error', 'Batas percobaan OTP (5x) tercapai. Silakan kirim ulang kode OTP baru.');
        }

        $otpRecord->increment('attempts');

        if (! Hash::check(trim((string) $request->input('otp')), $otpRecord->otp_hash)) {
            $sisa = max(0, self::OTP_MAX_ATTEMPTS - $otpRecord->attempts);
            ActivityLogger::record($request, 'OTP_VERIFY_FAILED', 'FAILED', "Kode OTP salah. Sisa percobaan: {$sisa}.", $user->id, $user->email, 'super');

            return back()->with('error', "Kode OTP tidak cocok. Sisa percobaan: {$sisa}.");
        }

        // OTP Valid! Tandai sudah terpakai (sekali pakai)
        $otpRecord->update(['used_at' => now()]);

        // Promosi sesi penuh + Regenerasi Session ID & CSRF Token tahap 2 (Anti Session Fixation)
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        session()->forget([
            'otp_pending_user_id',
            'otp_pending_email',
            'otp_pending_ua_hash',
            'otp_pending_started_at',
            'otp_demo_code',
        ]);

        $now          = time();
        $sessionToken = $this->issueSingleSessionToken($user->id);

        session([
            'admin_logged_in'       => true,
            'admin_otp_verified'    => true,
            'admin_role'            => 'super',
            'admin_category'        => null,
            'admin_user_id'         => $user->id,
            'admin_email'           => $user->email,
            'admin_name'            => $user->name,
            'active_session_token'  => $sessionToken,
            'session_ua_hash'       => hash('sha256', (string) ($request->userAgent() ?? '')),
            'session_pw_hash'       => hash('sha256', (string) $user->password),
            'session_ip'            => $request->ip(),
            'session_created_at'    => $now,
            'session_last_activity' => $now,
        ]);

        ActivityLogger::record(
            $request,
            'LOGIN_SUCCESS',
            'SUCCESS',
            'Verifikasi 2FA OTP Super Admin berhasil. Masuk ke Dashboard penuh (Single Active Session).',
            $user->id,
            $user->email,
            'super'
        );

        return redirect()->route('admin.index')
            ->with('success', 'Verifikasi OTP berhasil! Selamat datang di Dashboard Super Admin.');
    }

    // Kirim Ulang Kode OTP (Khusus Super Admin, Cooldown 60 detik)
    public function resendOtp(Request $request)
    {
        $user = $this->resolvePendingSuperAdmin($request);
        if (! $user) {
            return redirect()->route('admin.login')
                ->with('error', 'Sesi verifikasi OTP telah berakhir. Silakan login kembali.');
        }

        $latest = OtpCode::where('user_id', $user->id)->latest('id')->first();
        if ($latest && $latest->created_at && $latest->created_at->gt(now()->subSeconds(self::OTP_RESEND_COOLDOWN))) {
            $wait = self::OTP_RESEND_COOLDOWN - (int) $latest->created_at->diffInSeconds(now());
            return back()->with('error', "Mohon tunggu {$wait} detik sebelum meminta kode OTP baru.");
        }

        $this->issueOtp($request, $user, true);

        return back()->with('info', 'Kode OTP baru telah dikirim. Kode lama otomatis dinonaktifkan.');
    }

    // Batalkan verifikasi OTP dan kembali ke login
    public function cancelOtp(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('error', 'Proses verifikasi OTP dibatalkan.');
    }

    // Heartbeat ringan untuk memeriksa apakah sesi masih aktif (tidak di-logout / tidak ditimpa login baru)
    public function sessionPing(): JsonResponse
    {
        return response()->json([
            'authenticated' => true,
            'server_time'   => time(),
        ]);
    }

    // Logout Otomatis saat Display Diam (Idle Timeout 15 Menit) -> Kembali ke Landing Page
    public function timeoutLogout(Request $request)
    {
        if (session('admin_logged_in') && session('admin_user_id')) {
            $userId       = (int) session('admin_user_id');
            $sessionToken = (string) session('active_session_token', '');

            ActivityLogger::record(
                $request,
                'SESSION_TIMEOUT',
                'WARNING',
                'Sesi admin berakhir otomatis karena display diam (idle) selama 15 menit.'
            );

            $this->clearSingleSessionToken($userId, $sessionToken);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('user.index', ['session_notice' => 'timeout'])
            ->with('error', 'Sesi admin berakhir otomatis karena layar diam (tidak ada aktivitas) selama 15 menit.');
    }

    // Logout Admin (Full Session Invalidation + Token Regeneration) -> Kembali ke Landing Page
    public function logout(Request $request)
    {
        if (session('admin_logged_in') && session('admin_user_id')) {
            $userId       = (int) session('admin_user_id');
            $sessionToken = (string) session('active_session_token', '');

            ActivityLogger::record(
                $request,
                'LOGOUT',
                'SUCCESS',
                'Admin keluar dari sistem dan sesi diinvalidasi penuh.'
            );

            $this->clearSingleSessionToken($userId, $sessionToken);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('user.index')
            ->with('success', 'Berhasil keluar dari akun admin dengan aman. Seluruh sesi telah dihentikan.');
    }

    /**
     * Menerbitkan token sesi tunggal terbaru (otomatis menggugurkan sesi lama di browser lain).
     */
    private function issueSingleSessionToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        Cache::put("active_session_user_{$userId}", $token, now()->addHours(3));

        return $token;
    }

    private function clearSingleSessionToken(int $userId, string $sessionToken): void
    {
        $cached = (string) Cache::get("active_session_user_{$userId}", '');
        if ($cached !== '' && $sessionToken !== '' && hash_equals($cached, $sessionToken)) {
            Cache::forget("active_session_user_{$userId}");
        }
    }

    private function issueOtp(Request $request, User $user, bool $isResend): void
    {
        OtpCode::where('user_id', $user->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $plainOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        OtpCode::create([
            'user_id'    => $user->id,
            'otp_hash'   => Hash::make($plainOtp),
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
            'attempts'   => 0,
            'ip_address' => $request->ip(),
        ]);

        try {
            Mail::raw(
                "Kode OTP Login Super Admin UIN Datokarama Palu Anda adalah: {$plainOtp}\n" .
                "Kode ini berlaku selama 5 menit dan bersifat rahasia. Jangan bagikan kepada siapa pun.",
                function ($message) use ($user) {
                    $message->to($user->email)
                        ->subject('Kode Verifikasi OTP Super Admin - Sistem Pengumuman UIN Datokarama Palu');
                }
            );
        } catch (Throwable $e) {
            Log::warning('Pengiriman email OTP gagal: ' . $e->getMessage());
        }

        if ($this->isOtpDemoMode()) {
            session(['otp_demo_code' => $plainOtp]);
        }

        ActivityLogger::record(
            $request,
            $isResend ? 'OTP_RESENT' : 'OTP_GENERATED',
            'SUCCESS',
            'Kode OTP 6 digit dibuat untuk Super Admin (tersimpan sebagai hash di database): ' . $user->email,
            $user->id,
            $user->email,
            'super'
        );
    }

    private function resolvePendingSuperAdmin(Request $request): ?User
    {
        $pendingId = session('otp_pending_user_id');
        $startedAt = (int) session('otp_pending_started_at', 0);
        $uaHash    = (string) session('otp_pending_ua_hash', '');

        if (! $pendingId || $startedAt === 0 || (time() - $startedAt) > self::PENDING_TTL_SECONDS) {
            session()->forget(['otp_pending_user_id', 'otp_pending_email', 'otp_pending_ua_hash', 'otp_pending_started_at', 'otp_demo_code']);
            return null;
        }

        $currentUa = hash('sha256', (string) ($request->userAgent() ?? ''));
        if ($uaHash === '' || ! hash_equals($uaHash, $currentUa)) {
            ActivityLogger::record($request, 'OTP_SESSION_MISMATCH', 'WARNING', 'User-Agent berubah pada sesi pending OTP.');
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return null;
        }

        $user = User::find((int) $pendingId);
        if (! $user || $user->role !== 'super_admin') {
            return null;
        }

        return $user;
    }

    private function isOtpDemoMode(): bool
    {
        return config('app.env') === 'local' && (bool) config('auth.otp_demo_mode', true);
    }

    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '***';
        }
        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible . str_repeat('*', max(3, mb_strlen($local) - 2)) . '@' . $domain;
    }
}
