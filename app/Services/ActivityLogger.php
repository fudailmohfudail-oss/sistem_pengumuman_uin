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
        $sanitizeLog = static function (string $val): string {
            return trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $val));
        };

        $resolvedUserId = $userId ?? (session('admin_user_id') ? (int) session('admin_user_id') : null);
        $rawEmail       = $email ?? (session('admin_email') ?: null);
        $resolvedEmail  = $rawEmail !== null ? mb_substr($sanitizeLog((string) $rawEmail), 0, 150) : null;
        $rawRole        = $role ?? (session('admin_role') ?: null);
        $resolvedRole   = $rawRole !== null ? mb_substr($sanitizeLog((string) $rawRole), 0, 50) : null;

        $ip         = $sanitizeLog((string) ($request->ip() ?? '0.0.0.0'));
        $userAgent  = mb_substr($sanitizeLog((string) ($request->userAgent() ?? 'Unknown')), 0, 255);
        $cleanAct   = mb_substr(strtoupper($sanitizeLog($action)), 0, 80);
        $cleanDesc  = mb_substr($sanitizeLog($description), 0, 1000);
        $normStatus = in_array(strtoupper($status), ['SUCCESS', 'FAILED', 'WARNING'], true)
            ? strtoupper($status)
            : 'SUCCESS';

        try {
            ActivityLog::create([
                'user_id'     => $resolvedUserId,
                'email'       => $resolvedEmail,
                'role'        => $resolvedRole,
                'action'      => $cleanAct,
                'status'      => $normStatus,
                'description' => $cleanDesc,
                'ip_address'  => $ip,
                'user_agent'  => $userAgent,
                'created_at'  => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('ActivityLogger DB write failed: ' . $sanitizeLog($e->getMessage()));
        }

        $context = [
            'user_id' => $resolvedUserId,
            'email'   => $resolvedEmail,
            'role'    => $resolvedRole,
            'action'  => $cleanAct,
            'status'  => $normStatus,
            'ip'      => $ip,
        ];

        if ($normStatus === 'WARNING') {
            Log::warning("[SECURITY] {$cleanAct}: {$cleanDesc}", $context);
        } elseif ($normStatus === 'FAILED') {
            Log::notice("[SECURITY] {$cleanAct}: {$cleanDesc}", $context);
        } else {
            Log::info("[AUDIT] {$cleanAct}: {$cleanDesc}", $context);
        }
    }
}
