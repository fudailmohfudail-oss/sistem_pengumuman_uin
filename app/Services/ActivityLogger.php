<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ActivityLogger
{
    /**
     * Mencatat aktivitas keamanan dan audit trail ke database (activity_logs)
     * sekaligus ke file log Laravel (OWASP A09: Security Logging & Monitoring).
     */
    public static function record(
        Request $request,
        string $action,
        string $status = 'SUCCESS',
        string $description = '',
        ?int $userId = null,
        ?string $email = null,
        ?string $role = null
    ): void {
        $resolvedUserId = $userId ?? (session('admin_user_id') ? (int) session('admin_user_id') : null);
        $resolvedEmail  = $email ?? (session('admin_email') ?: null);
        $resolvedRole   = $role ?? (session('admin_role') ?: null);

        $ip         = (string) ($request->ip() ?? '0.0.0.0');
        $userAgent  = mb_substr((string) ($request->userAgent() ?? 'Unknown'), 0, 255);
        $cleanDesc  = mb_substr(trim($description), 0, 1000);
        $normStatus = in_array(strtoupper($status), ['SUCCESS', 'FAILED', 'WARNING'], true)
            ? strtoupper($status)
            : 'SUCCESS';

        try {
            ActivityLog::create([
                'user_id'     => $resolvedUserId,
                'email'       => $resolvedEmail,
                'role'        => $resolvedRole,
                'action'      => mb_substr(strtoupper($action), 0, 80),
                'status'      => $normStatus,
                'description' => $cleanDesc,
                'ip_address'  => $ip,
                'user_agent'  => $userAgent,
                'created_at'  => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('ActivityLogger DB write failed: ' . $e->getMessage());
        }

        $context = [
            'user_id' => $resolvedUserId,
            'email'   => $resolvedEmail,
            'role'    => $resolvedRole,
            'action'  => $action,
            'status'  => $normStatus,
            'ip'      => $ip,
        ];

        if ($normStatus === 'WARNING') {
            Log::warning("[SECURITY] {$action}: {$cleanDesc}", $context);
        } elseif ($normStatus === 'FAILED') {
            Log::notice("[SECURITY] {$action}: {$cleanDesc}", $context);
        } else {
            Log::info("[AUDIT] {$action}: {$cleanDesc}", $context);
        }
    }
}
