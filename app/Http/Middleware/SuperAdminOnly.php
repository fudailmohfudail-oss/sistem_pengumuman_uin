<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SuperAdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (session('admin_role') !== 'super' || ! session('admin_otp_verified')) {
            ActivityLogger::record(
                $request,
                'UNAUTHORIZED_ACCESS',
                'WARNING',
                'Percobaan akses fitur khusus Super Admin (' . $request->path() . ') oleh akun non-Super Admin.'
            );

            abort(403, 'Akses ditolak. Halaman ini dikhususkan hanya untuk Super Admin.');
        }

        return $next($request);
    }
}
