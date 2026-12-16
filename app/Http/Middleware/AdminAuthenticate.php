<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthenticate
{
    /** Batas waktu idle: 15 menit (900 detik) */
    private const IDLE_TIMEOUT_SECONDS = 900;

    /** Batas usia sesi maksimal: 2 jam sejak login (7200 detik) */
    private const ABSOLUTE_TIMEOUT_SECONDS = 7200;

    public function handle(Request $request, Closure $next): Response
    {
        // 1. Pastikan sesi login admin aktif
        if (! session('admin_logged_in') || ! session('admin_user_id')) {
            return $this->unauthenticatedResponse(
                $request,
                'Sesi berakhir atau Anda belum login. Silakan login terlebih dahulu.',
                'logged_out',
                route('admin.login', ['session_notice' => 'logged_out'])
            );
        }

        $now        = time();
        $lastActive = (int) session('session_last_activity', 0);
        $createdAt  = (int) session('session_created_at', 0);
        $userId     = (int) session('admin_user_id');
        $email      = (string) session('admin_email', '');
        $role       = (string) session('admin_role', '');

        // 2. Khusus Super Admin wajib sudah lolos verifikasi 2FA OTP
        if ($role === 'super' && ! session('admin_otp_verified')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'authenticated' => false,
                    'reason'        => 'otp_required',
                    'redirect'      => route('admin.otp.form'),
                ], 401);
            }

            return redirect()->route('admin.otp.form')
                ->with('error', 'Akun Super Admin wajib menyelesaikan verifikasi 2FA OTP terlebih dahulu.');
        }

        // 3. Single Active Session: Tidak boleh berjalan dua sesi bersamaan untuk akun yang sama
        $sessionToken = (string) session('active_session_token', '');
        $latestToken  = (string) Cache::get("active_session_user_{$userId}", '');
        if ($sessionToken === '' || $latestToken === '' || ! hash_equals($latestToken, $sessionToken)) {
            ActivityLogger::record(
                $request,
                'CONCURRENT_SESSION_TERMINATED',
                'WARNING',
                'Sesi lama dihentikan otomatis karena akun login di browser/perangkat lain (Single Active Session).',
                $userId,
                $email,
                $role
            );
            $this->terminateSession($request);

            return $this->unauthenticatedResponse(
                $request,
                'Sesi Anda dihentikan otomatis karena akun ini baru saja login di browser atau perangkat lain (Single Active Session).',
                'concurrent',
                route('admin.login', ['session_notice' => 'concurrent'])
            );
        }

        // 4. Cek Idle Timeout (15 menit tidak ada aktivitas -> kembali ke Landing Page)
        if ($lastActive > 0 && ($now - $lastActive) > self::IDLE_TIMEOUT_SECONDS) {
            ActivityLogger::record(
                $request,
                'SESSION_TIMEOUT',
                'WARNING',
                'Sesi admin berakhir otomatis karena display diam (idle) melebihi 15 menit.',
                $userId,
                $email,
                $role
            );
            $this->releaseCacheToken($userId, $sessionToken);
            $this->terminateSession($request);

            return $this->unauthenticatedResponse(
                $request,
                'Sesi admin berakhir otomatis karena tidak ada aktivitas selama 15 menit.',
                'timeout',
                route('user.index', ['session_notice' => 'timeout'])
            );
        }

        // 5. Cek Absolute Session Lifetime (maksimal 2 jam)
        if ($createdAt > 0 && ($now - $createdAt) > self::ABSOLUTE_TIMEOUT_SECONDS) {
            ActivityLogger::record(
                $request,
                'SESSION_EXPIRED',
                'WARNING',
                'Sesi admin melewati batas durasi maksimal (2 jam).',
                $userId,
                $email,
                $role
            );
            $this->releaseCacheToken($userId, $sessionToken);
            $this->terminateSession($request);

            return $this->unauthenticatedResponse(
                $request,
                'Masa berlaku sesi maksimal telah habis. Silakan login kembali demi keamanan.',
                'expired',
                route('admin.login', ['session_notice' => 'expired'])
            );
        }

        // 6. Deteksi Session Hijacking via User-Agent Fingerprint
        $expectedUaHash = (string) session('session_ua_hash', '');
        $currentUaHash  = hash('sha256', (string) ($request->userAgent() ?? ''));
        if ($expectedUaHash === '' || ! hash_equals($expectedUaHash, $currentUaHash)) {
            ActivityLogger::record(
                $request,
                'SESSION_HIJACK_DETECTED',
                'WARNING',
                'Perubahan User-Agent terdeteksi pada sesi aktif. Sesi diputus paksa.',
                $userId,
                $email,
                $role
            );
            $this->releaseCacheToken($userId, $sessionToken);
            $this->terminateSession($request);

            return $this->unauthenticatedResponse(
                $request,
                'Aktivitas sesi mencurigakan terdeteksi. Sesi Anda dihentikan demi keamanan.',
                'hijack',
                route('admin.login', ['session_notice' => 'hijack'])
            );
        }

        // 7. Verifikasi akun, hak akses, dan kesesuaian hash sandi di database (OWASP A01 & A07)
        $user = User::find($userId);

        $expectedPwHash = (string) session('session_pw_hash', '');
        $currentPwHash  = $user ? hash('sha256', (string) $user->password) : '';
        if ($expectedPwHash !== '' && $currentPwHash !== '' && ! hash_equals($expectedPwHash, $currentPwHash)) {
            ActivityLogger::record(
                $request,
                'SESSION_INVALIDATED',
                'WARNING',
                'Sesi dihentikan otomatis karena kata sandi akun telah diperbarui.',
                $userId,
                $email,
                $role
            );
            $this->releaseCacheToken($userId, $sessionToken);
            $this->terminateSession($request);

            return $this->unauthenticatedResponse(
                $request,
                'Kata sandi akun Anda telah diperbarui oleh Super Admin. Silakan login kembali menggunakan kata sandi baru.',
                'password_changed',
                route('admin.login', ['session_notice' => 'password_changed'])
            );
        }

        $validRole = $user && (
            ($user->role === 'super_admin' && $role === 'super' && (bool) session('admin_otp_verified')) ||
            ($user->role === 'category_admin' && $role === 'category' && ! empty($user->category) && $user->category === session('admin_category'))
        );

        if (! $validRole) {
            ActivityLogger::record(
                $request,
                'SESSION_INVALIDATED',
                'WARNING',
                'Akun tidak ditemukan atau hak akses berubah di database.',
                $userId,
                $email,
                $role
            );
            $this->releaseCacheToken($userId, $sessionToken);
            $this->terminateSession($request);

            return $this->unauthenticatedResponse(
                $request,
                'Hak akses akun Anda telah berubah atau tidak valid. Silakan login ulang.',
                'invalid_role',
                route('admin.login', ['session_notice' => 'logged_out'])
            );
        }

        // 8. Perbarui timestamp aktivitas terakhir (kecuali saat background heartbeat ping)
        if (! $request->routeIs('admin.session.ping')) {
            session(['session_last_activity' => $now]);
        }

        return $next($request);
    }

    private function releaseCacheToken(int $userId, string $sessionToken): void
    {
        $cached = (string) Cache::get("active_session_user_{$userId}", '');
        if ($cached !== '' && $sessionToken !== '' && hash_equals($cached, $sessionToken)) {
            Cache::forget("active_session_user_{$userId}");
        }
    }

    private function terminateSession(Request $request): void
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function unauthenticatedResponse(Request $request, string $message, string $reason, string $redirectUrl): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'authenticated' => false,
                'reason'        => $reason,
                'message'       => $message,
                'redirect'      => $redirectUrl,
            ], 401);
        }

        return redirect()->to($redirectUrl)->with('error', $message);
    }
}
