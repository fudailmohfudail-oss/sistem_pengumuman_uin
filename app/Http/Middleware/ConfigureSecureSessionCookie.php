<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ConfigureSecureSessionCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        $isHttps = $request->isSecure()
            || strtolower((string) $request->header('X-Forwarded-Proto', '')) === 'https'
            || str_contains(strtolower((string) $request->header('CF-Visitor', '')), '"https"')
            || str_starts_with(strtolower((string) config('app.url', '')), 'https://');

        if ($isHttps) {
            config(['session.secure' => true]);
        }

        return $next($request);
    }
}
