<?php

namespace App\Http\Middleware;

use App\Services\AdminSessionValidator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $check = AdminSessionValidator::validate($request, true);

        if (! $check['valid']) {
            if ($check['reason'] === 'otp_required') {
                if ($request->expectsJson()) {
                    return response()->json([
                        'authenticated' => false,
                        'reason'        => 'otp_required',
                        'redirect'      => $check['redirect'],
                    ], 401);
                }

                return redirect()->to((string) $check['redirect'])
                    ->with('error', (string) $check['message']);
            }

            return $this->unauthenticatedResponse(
                $request,
                (string) $check['message'],
                (string) $check['reason'],
                (string) $check['redirect']
            );
        }

        // Perbarui timestamp aktivitas terakhir (kecuali saat background heartbeat ping)
        if (! $request->routeIs('admin.session.ping')) {
            session(['session_last_activity' => time()]);
        }

        return $next($request);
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
