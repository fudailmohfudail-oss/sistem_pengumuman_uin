<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AdminSessionValidator
{
    /** Batas waktu idle: 15 menit (900 detik) */
    public const IDLE_TIMEOUT_SECONDS = 900;

    /** Batas usia sesi maksimal: 2 jam sejak login (7200 detik) */
    public const ABSOLUTE_TIMEOUT_SECONDS = 7200;

    /**
     * Memvalidasi sesi admin secara penuh (2FA OTP, Single Active Session,
     * Idle/Absolute Timeout, User-Agent fingerprint, hash sandi, dan role DB).
     *
     * @return array{valid: bool, reason: ?string, message: ?string, redirect: ?string, user: ?User}
     */
    public static function validate(Request $request, bool $logEvents = true): array
    {
        if (! session('admin_logged_in') || ! session('admin_user_id')) {
            return self::fail(
                'logged_out',
                'Sesi berakhir atau Anda belum login. Silakan login terlebih dahulu.',
                route('admin.login', ['session_notice' => 'logged_out'])
            );
        }

        $now        = time();
        $lastActive = (int) session('session_last_activity', 0);
        $createdAt  = (int) session('session_created_at', 0);
        $userId     = (int) session('admin_user_id');
        $email      = (string) session('admin_email', '');
        $role       = (string) session('admin_role', '');

        // Khusus Super Admin wajib sudah lolos verifikasi 2FA OTP
        if ($role === 'super' && ! session('admin_otp_verified')) {
            return self::fail(
                'otp_required',
                'Akun Super Admin wajib menyelesaikan verifikasi 2FA OTP terlebih dahulu.',
                route('admin.otp.form')
            );
        }

        // Single Active Session
        $sessionToken = (string) session('active_session_token', '');
        $latestToken  = (string) Cache::get("active_session_user_{$userId}", '');
        if ($sessionToken === '' || $latestToken === '' || ! hash_equals($latestToken, $sessionToken)) {
            if ($logEvents) {
                ActivityLogger::record(
                    $request,
                    'CONCURRENT_SESSION_TERMINATED',
                    'WARNING',
                    'Sesi lama dihentikan otomatis karena akun login di browser/perangkat lain (Single Active Session).',
                    $userId,
                    $email,
                    $role
                );
            }
            self::terminateSession($request);

            return self::fail(
                'concurrent',
                'Sesi Anda dihentikan otomatis karena akun ini baru saja login di browser atau perangkat lain (Single Active Session).',
                route('admin.login', ['session_notice' => 'concurrent'])
            );
        }

        // Idle Timeout (15 menit)
        if ($lastActive === 0 || ($now - $lastActive) > self::IDLE_TIMEOUT_SECONDS) {
            if ($logEvents) {
                ActivityLogger::record(
                    $request,
                    'SESSION_TIMEOUT',
                    'WARNING',
                    'Sesi admin berakhir otomatis karena display diam (idle) melebihi 15 menit.',
                    $userId,
                    $email,
                    $role
                );
            }
            self::releaseCacheToken($userId, $sessionToken);
            self::terminateSession($request);

            return self::fail(
                'timeout',
                'Sesi admin berakhir otomatis karena tidak ada aktivitas selama 15 menit.',
                route('user.index', ['session_notice' => 'timeout'])
            );
        }

        // Absolute Session Lifetime (2 jam)
        if ($createdAt === 0 || ($now - $createdAt) > self::ABSOLUTE_TIMEOUT_SECONDS) {
            if ($logEvents) {
                ActivityLogger::record(
                    $request,
                    'SESSION_EXPIRED',
                    'WARNING',
                    'Sesi admin melewati batas durasi maksimal (2 jam).',
                    $userId,
                    $email,
                    $role
                );
            }
            self::releaseCacheToken($userId, $sessionToken);
            self::terminateSession($request);

            return self::fail(
                'expired',
                'Masa berlaku sesi maksimal telah habis. Silakan login kembali demi keamanan.',
                route('admin.login', ['session_notice' => 'expired'])
            );
        }

        // Deteksi Session Hijacking via User-Agent Fingerprint
        $expectedUaHash = (string) session('session_ua_hash', '');
        $currentUaHash  = hash('sha256', (string) ($request->userAgent() ?? ''));
        if ($expectedUaHash === '' || ! hash_equals($expectedUaHash, $currentUaHash)) {
            if ($logEvents) {
                ActivityLogger::record(
                    $request,
                    'SESSION_HIJACK_DETECTED',
                    'WARNING',
                    'Perubahan User-Agent terdeteksi pada sesi aktif. Sesi diputus paksa.',
                    $userId,
                    $email,
                    $role
                );
            }
            self::releaseCacheToken($userId, $sessionToken);
            self::terminateSession($request);

            return self::fail(
                'hijack',
                'Aktivitas sesi mencurigakan terdeteksi. Sesi Anda dihentikan demi keamanan.',
                route('admin.login', ['session_notice' => 'hijack'])
            );
        }

        // Verifikasi akun, hash sandi, dan hak akses di database
        $user           = User::find($userId);
        $expectedPwHash = (string) session('session_pw_hash', '');
        $currentPwHash  = $user ? hash('sha256', (string) $user->password) : '';

        if ($user && ($expectedPwHash === '' || $currentPwHash === '' || ! hash_equals($expectedPwHash, $currentPwHash))) {
            if ($logEvents) {
                ActivityLogger::record(
                    $request,
                    'SESSION_INVALIDATED',
                    'WARNING',
                    'Sesi dihentikan otomatis karena kata sandi akun telah diperbarui.',
                    $userId,
                    $email,
                    $role
                );
            }
            self::releaseCacheToken($userId, $sessionToken);
            self::terminateSession($request);

            return self::fail(
                'password_changed',
                'Kata sandi akun Anda telah diperbarui oleh Super Admin. Silakan login kembali menggunakan kata sandi baru.',
                route('admin.login', ['session_notice' => 'password_changed'])
            );
        }

        $validRole = $user && (
            ($user->role === 'super_admin' && $role === 'super' && (bool) session('admin_otp_verified')) ||
            ($user->role === 'category_admin' && $role === 'category' && ! empty($user->category) && $user->category === session('admin_category'))
        );

        if (! $validRole) {
            if ($logEvents) {
                ActivityLogger::record(
                    $request,
                    'SESSION_INVALIDATED',
                    'WARNING',
                    'Akun tidak ditemukan atau hak akses berubah di database.',
                    $userId,
                    $email,
                    $role
                );
            }
            self::releaseCacheToken($userId, $sessionToken);
            self::terminateSession($request);

            return self::fail(
                'invalid_role',
                'Hak akses akun Anda telah berubah atau tidak valid. Silakan login ulang.',
                route('admin.login', ['session_notice' => 'logged_out'])
            );
        }

        return [
            'valid'    => true,
            'reason'   => null,
            'message'  => null,
            'redirect' => null,
            'user'     => $user,
        ];
    }

    public static function releaseCacheToken(int $userId, string $sessionToken): void
    {
        $cached = (string) Cache::get("active_session_user_{$userId}", '');
        if ($cached !== '' && $sessionToken !== '' && hash_equals($cached, $sessionToken)) {
            Cache::forget("active_session_user_{$userId}");
        }
    }

    public static function terminateSession(Request $request): void
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * @return array{valid: false, reason: string, message: string, redirect: string, user: null}
     */
    private static function fail(string $reason, string $message, string $redirect): array
    {
        return [
            'valid'    => false,
            'reason'   => $reason,
            'message'  => $message,
            'redirect' => $redirect,
            'user'     => null,
        ];
    }
}
